<?php

namespace App\Http\Controllers;

use App\Bill;
use App\ClubDocument;
use App\MailLog;
use App\MailTemplate;
use App\Services\MailMjmlService;
use App\Services\MailTemplateLibrary;
use App\Services\MailLayoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MailTemplateController extends Controller
{
    public function __construct(
        private MailMjmlService $mjmlService,
        private MailLayoutService $layoutService
    ) {
        $this->middleware('auth');
    }

    public function index()
    {
        $this->ensureExampleTemplates();

        return view('pages.mailTemplates', [
            'templates' => MailTemplate::orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('pages.mailTemplatesCreate', [
            'clubDocuments' => $this->clubDocuments(),
        ]);
    }

    public function edit($id)
    {
        $template = MailTemplate::with('clubDocuments')->findOrFail($id);

        return view('pages.mailTemplatesEdit', [
            'template' => $template,
            'initialDesign' => $template->resolvedDesign(),
            'clubDocuments' => $this->clubDocuments(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedTemplateData($request);
        $template = MailTemplate::create($data);
        $this->syncClubDocuments($template, $request);

        return redirect()->route('mailTemplates')->with('success', 'Vorlage gespeichert.');
    }

    public function update(Request $request, $id)
    {
        $template = MailTemplate::findOrFail($id);
        $template->update($this->validatedTemplateData($request));
        $this->syncClubDocuments($template, $request);

        return redirect()->route('mailTemplates')->with('success', 'Vorlage aktualisiert.');
    }

    public function destroy($id)
    {
        MailTemplate::findOrFail($id)->delete();

        return redirect()->route('mailTemplates')->with('success', 'Vorlage gelöscht.');
    }

    public function preview(Request $request)
    {
        $html = (string) $request->input('body', '');

        return response()->json([
            'html' => $this->layoutService->compose($html),
        ]);
    }

    public function cockpit(Request $request)
    {
        $year = (int) ($request->input('year') ?: Carbon::now()->year);

        $bills = Bill::with(['payMember', 'mails'])
            ->whereIn('rechnungstyp', ['a', 'b', 'c'])
            ->where('beitragsjahr', $year)
            ->whereNull('storniert_by')
            ->orderBy('rechnungszeichen')
            ->get();

        $notFinal = $bills->filter(fn ($b) => (int) $b->final !== 1);
        $notSent = $bills->filter(fn ($b) => $b->mails->count() === 0);
        $sentUnpaid = $bills->filter(fn ($b) => $b->mails->count() > 0 && !$b->bezahlt);
        $paid = $bills->filter(fn ($b) => (bool) $b->bezahlt);

        $recentMails = MailLog::withCount(['bills', 'recPersons'])
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $pendingFinanceApprovals = MailLog::with(['authorUser'])
            ->withCount('recPersons')
            ->where('status', MailLog::STATUS_AWAITING_FINANCE_APPROVAL)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return view('pages.dispatchCockpit', [
            'year' => $year,
            'bills' => $bills,
            'notFinal' => $notFinal,
            'notSent' => $notSent,
            'sentUnpaid' => $sentUnpaid,
            'paid' => $paid,
            'recentMails' => $recentMails,
            'pendingFinanceApprovals' => $pendingFinanceApprovals,
            'years' => range(Carbon::now()->year + 1, Carbon::now()->year - 4),
        ]);
    }

    /**
     * @return array{name:string,category:string,subject:string,design:array<string,mixed>|null,blocks:null,body:string}
     */
    private function validatedTemplateData(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:255'],
            'design' => ['required', 'string'],
            'body' => ['required', 'string'],
            'club_document_ids' => ['nullable', 'array'],
            'club_document_ids.*' => ['integer', 'exists:club_documents,id'],
        ]);

        $design = json_decode($validated['design'], true);
        if (!is_array($design)) {
            abort(422, 'Ungültige Design-Daten.');
        }

        return [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'design' => $design,
            'blocks' => null,
            // Nur Content-Fragment – Header/Footer kommen beim Versand aus den Einstellungen
            'body' => $this->layoutService->toContentFragment($validated['body']),
        ];
    }

    private function syncClubDocuments(MailTemplate $template, Request $request): void
    {
        $ids = array_map('intval', $request->input('club_document_ids', []));
        $template->clubDocuments()->sync($ids);
    }

    private function clubDocuments()
    {
        return ClubDocument::query()->orderBy('category')->orderBy('title')->get();
    }

    private function ensureExampleTemplates(): void
    {
        if (MailTemplate::count() > 0) {
            return;
        }

        foreach (MailTemplateLibrary::templates() as $template) {
            MailTemplate::create([
                'name' => $template['name'],
                'category' => $template['category'],
                'subject' => $template['subject'],
                'design' => $template['design'],
                'blocks' => null,
                'body' => $template['body'],
            ]);
        }
    }
}
