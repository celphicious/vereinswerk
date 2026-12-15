<?php

namespace App\Http\Controllers;

use App\MailLog;
use App\Member;
use App\MemberAuditLog;
use App\MemberChangeRequest;
use App\MemberTask;
use App\Person;
use App\Services\MemberDataQualityService;
use App\Services\MemberLifecycleService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'open');
        $query = MemberTask::query()->with('member')->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->orderByDesc('id');

        if (in_array($status, ['open', 'done', 'dismissed'], true)) {
            $query->where('status', $status);
        }

        $financeApprovals = collect();
        if (auth()->user()?->isFinanzwart()) {
            $financeApprovals = MailLog::query()
                ->with('authorUser')
                ->withCount('recPersons')
                ->where('status', MailLog::STATUS_AWAITING_FINANCE_APPROVAL)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get();
        }

        return view('pages.tasks', [
            'tasks' => $query->paginate(40)->withQueryString(),
            'status' => $status,
            'openCount' => MemberTask::query()->where('status', MemberTask::STATUS_OPEN)->count(),
            'members' => Member::query()->with('persons')->orderBy('kurzname')->get(),
            'financeApprovals' => $financeApprovals,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'due_on' => ['nullable', 'date'],
        ]);

        $task = MemberTask::create([
            'member_id' => $data['member_id'] ?? null,
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'type' => 'manual',
            'status' => MemberTask::STATUS_OPEN,
            'due_on' => $data['due_on'] ?? null,
            'created_by' => auth()->id(),
        ]);

        if ($task->member_id) {
            MemberAuditLog::record($task->member_id, 'task_created', [
                'task_id' => $task->id,
                'title' => $task->title,
            ]);
        }

        return redirect()->back()->with('success', 'Aufgabe angelegt.');
    }

    public function resolve(Request $request, int $id)
    {
        $task = MemberTask::findOrFail($id);
        $status = $request->input('status', MemberTask::STATUS_DONE);
        if (!in_array($status, [MemberTask::STATUS_DONE, MemberTask::STATUS_DISMISSED], true)) {
            $status = MemberTask::STATUS_DONE;
        }
        $task->resolve($status);

        if ($task->member_id) {
            MemberAuditLog::record($task->member_id, 'task_resolved', [
                'task_id' => $task->id,
                'status' => $status,
            ]);
        }

        return redirect()->back()->with('success', $status === MemberTask::STATUS_DISMISSED
            ? 'Aufgabe verworfen.'
            : 'Aufgabe erledigt.');
    }

    public function reopen(int $id)
    {
        $task = MemberTask::findOrFail($id);
        $task->status = MemberTask::STATUS_OPEN;
        $task->resolved_at = null;
        $task->resolved_by = null;
        $task->save();

        return redirect()->back()->with('success', 'Aufgabe wieder geöffnet.');
    }

    public function runDataQuality(MemberDataQualityService $service)
    {
        $result = $service->run();

        return redirect()->route('tasks')->with(
            'success',
            'Datenqualität geprüft. Neue Aufgaben: '.$result['created'].' · Offen: '.$result['open']
        );
    }

    public function confirmCancellation(int $id, MemberLifecycleService $lifecycle)
    {
        $task = MemberTask::findOrFail($id);
        abort_unless($task->member_id, 404);
        $member = Member::findOrFail($task->member_id);
        $lifecycle->confirmCancellation($member);

        return redirect()->back()->with(
            'success',
            'Kündigung für „'.($member->display_name ?: $member->kurzname).'“ bestätigt – Status ausgeschieden, Austrittsmail versendet.'
        );
    }

    public function reviewChangeRequest(Request $request, int $id)
    {
        $change = MemberChangeRequest::with(['member', 'task'])->findOrFail($id);
        $decision = $request->input('decision');
        abort_unless(in_array($decision, ['approve', 'reject'], true), 422);

        if ($change->status !== MemberChangeRequest::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Antrag wurde bereits bearbeitet.');
        }

        if ($decision === 'approve') {
            $this->applyChangePayload($change);
            $change->status = MemberChangeRequest::STATUS_APPROVED;
            MemberAuditLog::record($change->member_id, 'self_service_approved', [
                'change_request_id' => $change->id,
            ]);
        } else {
            $change->status = MemberChangeRequest::STATUS_REJECTED;
            MemberAuditLog::record($change->member_id, 'self_service_rejected', [
                'change_request_id' => $change->id,
            ]);
        }

        $change->reviewed_by = auth()->id();
        $change->reviewed_at = now();
        $change->review_note = $request->input('review_note');
        $change->save();

        if ($change->task && $change->task->isOpen()) {
            $change->task->resolve(MemberTask::STATUS_DONE);
        }

        return redirect()->back()->with('success', $decision === 'approve'
            ? 'Stammdatenänderung übernommen.'
            : 'Stammdatenänderung abgelehnt.');
    }

    private function applyChangePayload(MemberChangeRequest $change): void
    {
        $member = $change->member;
        $payload = $change->payload ?? [];
        $memberFields = $payload['member'] ?? [];
        $personFields = $payload['person'] ?? [];
        $contacts = $payload['contacts'] ?? [];

        $allowedMember = [
            'firma', 'strasse', 'plz', 'ort', 'webseite', 'hrnummer', 'ustidnr',
            'bank', 'iban', 'bic', 'newsletter_opt_out',
        ];
        foreach ($allowedMember as $field) {
            if (array_key_exists($field, $memberFields)) {
                $member->{$field} = $memberFields[$field];
            }
        }
        $member->save();

        // Legacy: einzelner Kontakt (Token-Person)
        if ($change->person_id && $personFields !== []) {
            $person = $change->person;
            if ($person) {
                $this->applyPersonFields($person, $personFields);
            }
        }

        foreach (['f', 'b', 'c'] as $type) {
            if (empty($contacts[$type]) || !is_array($contacts[$type])) {
                continue;
            }
            $row = $contacts[$type];
            $person = null;
            if (!empty($row['id'])) {
                $person = Person::query()
                    ->where('memberID', $member->id)
                    ->where('id', (int) $row['id'])
                    ->first();
            }
            if (!$person) {
                $person = Person::query()
                    ->where('memberID', $member->id)
                    ->where('type', $type)
                    ->first();
            }
            if (!$person && $this->contactRowHasIdentity($row)) {
                $person = new Person;
                $person->memberID = $member->id;
                $person->type = $type;
            }
            if ($person) {
                $this->applyPersonFields($person, $row);
            }
        }

        foreach (($contacts['a'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $person = null;
            if (!empty($row['id'])) {
                $person = Person::query()
                    ->where('memberID', $member->id)
                    ->where('type', 'a')
                    ->where('id', (int) $row['id'])
                    ->first();
            }
            if (!$person && $this->contactRowHasIdentity($row)) {
                $person = new Person;
                $person->memberID = $member->id;
                $person->type = 'a';
            }
            if ($person) {
                $this->applyPersonFields($person, $row);
            }
        }
    }

    private function contactRowHasIdentity(array $row): bool
    {
        return !empty($row['email']) || !empty($row['vorname']) || !empty($row['nachname']);
    }

    private function applyPersonFields(Person $person, array $fields): void
    {
        $allowedPerson = [
            'anrede', 'titel', 'vorname', 'nachname', 'email', 'tel', 'mobil',
            'strasse', 'plz', 'ort', 'funktion',
        ];
        foreach ($allowedPerson as $field) {
            if (array_key_exists($field, $fields)) {
                $person->{$field} = $fields[$field];
            }
        }
        $person->save();
    }
}