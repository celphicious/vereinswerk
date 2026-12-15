<?php

namespace App\Http\Controllers;

use App\ContributionChange;
use App\Member;
use App\MemberAuditLog;
use App\Services\ContributionChangeService;
use Illuminate\Http\Request;

class ContributionChangeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $changes = ContributionChange::query()
            ->with('member')
            ->orderByDesc('effective_on')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('pages.contributionChanges', [
            'changes' => $changes,
        ]);
    }

    public function store(Request $request, $memberId)
    {
        $member = Member::findOrFail($memberId);

        $data = $request->validate([
            'effective_on' => ['required', 'date'],
            'to_mitgliedsstatus' => ['required', 'string', 'max:10', 'exists:member_types,code'],
            'custom_beitrag' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],
            'apply_now' => ['nullable', 'boolean'],
        ]);

        $change = ContributionChange::create([
            'member_id' => $member->id,
            'effective_on' => $data['effective_on'],
            'from_mitgliedsstatus' => $member->mitgliedsstatus,
            'to_mitgliedsstatus' => $data['to_mitgliedsstatus'],
            'custom_beitrag' => $data['custom_beitrag'] ?? null,
            'status' => ContributionChange::STATUS_SCHEDULED,
            'note' => $data['note'] ?? null,
            'created_by' => auth()->id(),
        ]);

        MemberAuditLog::record($member->id, 'contribution_change_scheduled', [
            'change_id' => $change->id,
            'effective_on' => $change->effective_on->format('Y-m-d'),
            'to' => $change->to_mitgliedsstatus,
            'custom_beitrag' => $change->custom_beitrag,
        ]);

        if ($request->boolean('apply_now') || $change->effective_on->lte(now()->startOfDay())) {
            app(ContributionChangeService::class)->applyDue();
        }

        return redirect()->to(url('editMember/'.$member->id).'#beitrag')->with('success', 'Beitragsänderung geplant.');
    }

    public function cancel($id)
    {
        $change = ContributionChange::findOrFail($id);
        if ($change->status !== ContributionChange::STATUS_SCHEDULED) {
            return redirect()->back()->with('error', 'Nur geplante Änderungen können storniert werden.');
        }

        $change->status = ContributionChange::STATUS_CANCELLED;
        $change->save();

        MemberAuditLog::record($change->member_id, 'contribution_change_cancelled', [
            'change_id' => $change->id,
        ]);

        return redirect()->to(url('editMember/'.$change->member_id).'#beitrag')->with('success', 'Beitragsänderung storniert.');
    }

    public function applyDue(ContributionChangeService $service)
    {
        $count = $service->applyDue();

        return redirect()->back()->with('success', "$count fällige Beitragsänderung(en) angewendet.");
    }
}
