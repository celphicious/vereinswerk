<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Excel;
use App\Member;
use App\Bill;
use App\Person;
use App\MemberType;
use App\Setting;
use App\MemberAuditLog;
use App\MemberTask;
use App\MemberChangeRequest;
use App\SepaMandate;
use App\ContributionChange;
use App\Services\MemberLifecycleService;
use App\Services\ContributionChangeService;
use App\Support\OnboardingChecklist;
use App\Support\SepaIbanSettings;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\Registrierung;
use PDF;
use DataTables;
use App\Support\ActionButtons;


class MemberController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth',['except' => ['create','doCreate','reloadCaptcha']]);
    }

    //
	public function index(Request $request){
		return view('pages.members', [
			'types' => MemberType::query()->membership()->ordered()->get(),
		]);
	}
	
	public function debkreds(Request $request){
		return view('pages.debkreds');
	}

	/**
	 * Gemeinsame DataTables-Spalten für Mitgliederlisten (Anzeigename, Aktionen).
	 */
	protected function memberDatatable($data, string $editLabel, bool $withPdf = true, bool $withContact = true)
	{
		return Datatables::of($data)
			->addIndexColumn()
			->addColumn('firmaRender', function($row){
				$name = $row->display_name;
				if($row->isPerson()){
					$person = $row->mainPerson();
					if($person && $person->funktion){
						$name .= " (" . $person->funktion . ")";
					}
				}
				return $name;
			})
			->addColumn('isPerson', fn($row) => $row->isPerson())
			->addColumn('action', function($row) use ($editLabel, $withPdf, $withContact){
				$links = [
					ActionButtons::link(url('editMember/'.$row->id), $editLabel, 'fas fa-edit'),
				];
				if($withPdf){
					$links[] = ActionButtons::link(url('pdfview/'.$row->id), 'Stammdatenblatt als PDF', 'far fa-file-alt');
				}
				if($withContact){
					$links[] = ActionButtons::link(url('createPerson/'.$row->id), 'Kontaktperson erstellen', 'fas fa-user-plus');
				}
				return ActionButtons::group($links);
			})
			->rawColumns(['action'])
			->make(true);
	}
	
	public function listNormal(Request $request){
		if ($request->ajax()) {
			$data = Member::where('members.status','<>','f')
				->where('mitgliedsstatus','<>',MemberType::KREDITOR)
				->where('mitgliedsstatus','<>',MemberType::DEBITOR)
				->with(['persons', 'type'])
				->get();

			return $this->memberDatatable($data, 'Mitglied bearbeiten');
		}
	}

	public function listDeb(Request $request){
		if ($request->ajax()) {
			$data = Member::where('mitgliedsstatus','=',MemberType::DEBITOR)
				->with(['persons', 'type'])
				->get();

			return $this->memberDatatable($data, 'Debitor bearbeiten');
		}
	}

	public function listKred(Request $request){
		if ($request->ajax()) {
			$data = Member::where('mitgliedsstatus','=',MemberType::KREDITOR)
				->with(['persons', 'type'])
				->get();

			return $this->memberDatatable($data, 'Kreditor bearbeiten', false, false);
		}
	}

	public function listNew(Request $request){
		if ($request->ajax()) {
			$data = Member::where('members.status','=','f')
				->with(['persons', 'type'])
				->get();

			return $this->memberDatatable($data, 'Neuanmeldung bearbeiten');
		}
	}

	/**
	 * Mitgliedsarten, die im Formular wählbar sind (öffentlich: nur public_signup; Admin: alle aktiven
	 * Mitgliedsarten plus Debitor/Kreditor).
	 */
	protected function creatableTypes(bool $auth)
	{
		if(!$auth){
			return MemberType::query()->publicSignup()->ordered()->get();
		}
		return MemberType::query()
			->where('active', true)
			->whereIn('code', array_merge(
				MemberType::query()->selectable()->pluck('code')->all(),
				[MemberType::DEBITOR, MemberType::KREDITOR]
			))
			->ordered()
			->get();
	}

	public function create($membertype = null){
		$auth = (bool) Auth::user();
		$types = $this->creatableTypes($auth);
		$selected = $types->firstWhere('code', $membertype) ?? $types->first();

		$nextNumber = null;
		if($auth){
			$nextNumber = 'M'.str_pad((string) ((int) Member::max('id') + 1), 6, '0', STR_PAD_LEFT);
		}

		return view('pages.membercreate', [
			'auth' => $auth ? 1 : 0,
			'types' => $types,
			'selectedCode' => $selected?->code,
			'nextNumber' => $nextNumber,
			'sepaChecks' => SepaIbanSettings::checksEnabled(),
		]);
	}
	
	public function reloadCaptcha()
	{
	    return response()->json(['captcha'=> captcha_img()]);
	}

    public function doCreate(Request $request, ContributionChangeService $contributionChanges){
		$auth = (bool) Auth::user();

		//validate captcha for not logged in user
		if(!$auth){
			$request->validate([
				'captcha' => 'required|captcha'
			]);
		}

		// Mitgliedsart wählen (öffentlich nur Arten mit public_signup)
		$type = $this->creatableTypes($auth)->firstWhere('code', $request->input('mitgliedsstatus'));
		if(!$type){
			return redirect()->route('createMember')->withInput()
				->withErrors(['mitgliedsstatus' => 'Bitte eine gültige Mitgliedsart wählen.']);
		}

		// Person oder Organisation: bei Debitor/Kreditor wählbar, sonst durch die Mitgliedsart vorgegeben
		$isSystem = (bool) $type->is_system;
		$isPerson = $isSystem
			? $request->input('kind') === MemberType::KIND_PERSON
			: $type->isPerson();
		$isKreditor = $type->code === MemberType::KREDITOR;
		$contactOptional = $isKreditor;
		$bankRule = SepaIbanSettings::checksEnabled() && !$isSystem ? ['required'] : ['nullable'];

		$rules = [
			'mitgliedsstatus' => ['required', 'exists:member_types,code'],
			'strasse' => ['required', 'string', 'max:255'],
			'plz' => ['required', 'string', 'max:20'],
			'ort' => ['required', 'string', 'max:255'],
			'bank' => array_merge($bankRule, ['string', 'max:255']),
			'iban' => array_merge($bankRule, ['string', 'max:64']),
			'bic' => array_merge($bankRule, ['string', 'max:64']),
			'webseite' => ['nullable', 'string', 'max:255'],
			'hrnummer' => ['nullable', 'string', 'max:255'],
			'ustidnr' => ['nullable', 'string', 'max:255'],
			'mcanrede' => ['nullable', 'string', 'max:20'],
			'mctitel' => ['nullable', 'string', 'max:100'],
			'mcvorname' => [$contactOptional && !$isPerson ? 'nullable' : 'required', 'string', 'max:255'],
			'mcnachname' => [$contactOptional && !$isPerson ? 'nullable' : 'required', 'string', 'max:255'],
			'mcfunktion' => ['nullable', 'string', 'max:255'],
			'mcgeburtsdatum' => ['nullable', 'date', 'before:tomorrow'],
			'mctel' => ['nullable', 'string', 'max:100'],
			'mcmobil' => ['nullable', 'string', 'max:100'],
			'mcemail' => [$isSystem ? 'nullable' : 'required', 'email', 'max:255'],
		];
		if($auth){
			$rules['mitgliedsnummer'] = ['required', 'string', 'max:255', 'unique:App\Member,mitgliedsnummer'];
		}
		if(!$isPerson){
			$rules['firma'] = ['required', 'string', 'max:255', 'unique:App\Member,firma'];
			$rules['kurzname'] = ['required', 'string', 'max:255', 'unique:App\Member,kurzname'];
		}
		if($request->get('extraBillSet') == '1' && !$isKreditor){
			$rules += [
				'bcvorname' => ['required', 'string', 'max:255'],
				'bcnachname' => ['required', 'string', 'max:255'],
				'bcemail' => ['required', 'email', 'max:255'],
				'bcanrede' => ['nullable', 'string', 'max:20'],
				'bctitel' => ['nullable', 'string', 'max:100'],
				'bcfunktion' => ['nullable', 'string', 'max:255'],
				'bcstrasse' => ['nullable', 'string', 'max:255'],
				'bcplz' => ['nullable', 'string', 'max:20'],
				'bcort' => ['nullable', 'string', 'max:255'],
			];
		}
		$validator = Validator::make($request->all(), $rules);
		if ($validator->fails()) {
			return redirect()->route('createMember', ['membertype' => $type->code])->withInput()->withErrors($validator);
		}

		$member = new Member;
		$member->mitgliedsstatus = $type->code;
		$member->strasse = $request->get('strasse');
		$member->ort = $request->get('ort');
		$member->plz = $request->get('plz');
		$member->bank = $request->get('bank');
		$member->iban = $request->get('iban');
		$member->bic = $request->get('bic');
		$member->webseite = $request->get('webseite') ?: null;
		$member->hrnummer = $request->get('hrnummer') ?: null;
		$member->ustidnr = $request->get('ustidnr') ?: null;

		if($isPerson){
			// Anzeigename kommt aus der Hauptperson
			$member->firma = null;
			$member->kurzname = $this->personKurzname($type->code, $request->get('mcvorname'), $request->get('mcnachname'));
		}else{
			$member->firma = $request->get('firma');
			$member->kurzname = $request->get('kurzname');
		}

		if($auth){
			$member->mitgliedsnummer = $request->get('mitgliedsnummer');
			//neue Mitglieder durch Admins sind sofort aktiv (Debitor/Kreditor: passiv) und freigegeben
			$member->status = $isSystem ? 'e' : 'd';
			$member->approved = true;
		}else{
			$member->status = 'f'; //selbst angemeldet: erstmal ohne Status
			$member->approved = false;
		}
		$member->eintritt = Carbon::now();
		$member->save();

		// Kurzname von Personen eindeutig machen
		if($isPerson && Member::where('kurzname', $member->kurzname)->where('id', '<>', $member->id)->exists()){
			$member->kurzname .= '_'.$member->id;
			$member->save();
		}

		$contactAddress = [
			'strasse' => $isPerson ? $member->strasse : ($request->get('mcstrasse') ?: $member->strasse),
			'plz' => $isPerson ? $member->plz : ($request->get('mcplz') ?: $member->plz),
			'ort' => $isPerson ? $member->ort : ($request->get('mcort') ?: $member->ort),
		];

		// Hauptkontakt: Person (e) bzw. Hauptkontakt der Organisation (f)
		if($request->filled('mcvorname') || $request->filled('mcnachname') || !$contactOptional){
			$person = new Person;
			$person->type = $isPerson ? 'e' : 'f';
			$person->memberID = $member->id;
			$person->anrede = $request->get('mcanrede') ?: 'Herr';
			$person->titel = $request->get('mctitel');
			$person->vorname = (string) $request->get('mcvorname');
			$person->nachname = (string) $request->get('mcnachname');
			$person->funktion = $request->get('mcfunktion');
			$person->geburtsdatum = $isPerson && $request->filled('mcgeburtsdatum') ? Carbon::parse($request->get('mcgeburtsdatum')) : null;
			$person->strasse = $contactAddress['strasse'];
			$person->plz = $contactAddress['plz'];
			$person->ort = $contactAddress['ort'];
			$person->tel = $request->get('mctel') ?: null;
			$person->mobil = $request->get('mcmobil') ?: null;
			$person->email = (string) $request->get('mcemail');
			$person->save();
		}

		// Rechnungskontakt separat (optional)
		if($request->get('extraBillSet') == '1' && !$isKreditor){
			$person = new Person;
			$person->type = 'b';
			$person->memberID = $member->id;
			$person->anrede = $request->get('bcanrede') ?: 'Herr';
			$person->titel = $request->get('bctitel');
			$person->vorname = (string) $request->get('bcvorname');
			$person->nachname = (string) $request->get('bcnachname');
			$person->funktion = $request->get('bcfunktion');
			$person->strasse = $request->get('bcstrasse') ?: $member->strasse;
			$person->plz = $request->get('bcplz') ?: $member->plz;
			$person->ort = $request->get('bcort') ?: $member->ort;
			$person->tel = $request->get('bctel') ?: null;
			$person->mobil = $request->get('bcmobil') ?: null;
			$person->email = (string) $request->get('bcemail');
			if($request->filled('bcrechnungskennung')){
				$person->kennungstyp = $request->get('bckennungstyp');
				$person->rechnungskennung = $request->get('bcrechnungskennung');
			}
			if($request->filled('bcextFirma')){
				$person->extFirma = $request->get('bcextFirma');
			}
			if($request->filled('bckostenstelle')){
				$person->kostenstelle = $request->get('bckostenstelle');
			}
			$person->save();
		}

		// Zusätzliche Mailempfänger (nur Organisationen)
		if(!$isPerson){
			for($i = 1; $i <= 5; $i++){
				if($request->filled("mail{$i}mail")){
					$person = new Person;
					$person->type = 'a';
					$person->anrede = $request->get("mail{$i}anrede") ?: 'Herr';
					$person->vorname = (string) $request->get("mail{$i}vorname");
					$person->nachname = (string) $request->get("mail{$i}nachname");
					$person->email = $request->get("mail{$i}mail");
					$person->memberID = $member->id;
					$person->save();
				}
			}
		}

		// Automatischen Artwechsel planen (z. B. Start-up -> ordentliches Mitglied)
		$contributionChanges->ensureConversion($member);

		if($auth){
			if($member->isKreditor() || $member->isDebitor()){
				return redirect('debkreds')->with('success', $member->isKreditor() ? "Neuer Kreditor erfolgreich angelegt!" : "Neuer Debitor erfolgreich angelegt!");
			}
			return redirect('members')->with('success', "Neues Mitglied erfolgreich angelegt!");
		}

		//Mitgliedschaft beantragen: Bestätigungsmail senden
		if($request->filled('mcemail')){
			Mail::to($request->get('mcemail'))->send(new Registrierung());
		}
		return view('pages.membercreatehelper.createdmember');
    }

	/** Kurzname für Personen-Mitglieder: CODE_Vorname_Nachname. */
	protected function personKurzname(string $code, ?string $vorname, ?string $nachname): string
	{
		return $code.'_'.trim((string) $vorname).'_'.trim((string) $nachname);
	}
		
	public function pdfview($id)
	{
		$member = Member::find($id);
		$mailcount = 0;
		foreach($member->persons()->get() as $person){
			if($person->type=='a'){
				$mailcount++;
			}
		}
		$pdf = PDF::loadView('stamm', ['member'=>$member, 'mailcount'=>$mailcount])->setPaper('a4', 'portrait');
		return $pdf->stream('pdfview.pdf');
	}

	public function edit($id){
        $member = Member::with(['persons', 'type'])->findOrFail($id);

        return view('pages.memberedit', [
			'data' => $member,
			'isPerson' => $member->isPerson(),
			'typeOptions' => $this->editableTypes($member),
			'mainPerson' => $member->mainPerson(),
			'tasks' => MemberTask::query()->where('member_id', $member->id)->orderByDesc('id')->limit(20)->get(),
			'auditLogs' => MemberAuditLog::query()->where('member_id', $member->id)->orderByDesc('id')->limit(30)->get(),
			'pendingChange' => MemberChangeRequest::query()
				->where('member_id', $member->id)
				->where('status', MemberChangeRequest::STATUS_PENDING)
				->latest()
				->first(),
			'checklistItems' => OnboardingChecklist::items(),
			'checklist' => OnboardingChecklist::normalize($member->onboarding_checklist),
			'checklistProgress' => OnboardingChecklist::progress($member->onboarding_checklist),
			'sepaMandates' => SepaMandate::query()->where('member_id', $member->id)->orderByDesc('id')->get(),
			'sepaStatuses' => SepaMandate::STATUSES,
			'contributionChanges' => ContributionChange::query()->where('member_id', $member->id)->orderByDesc('effective_on')->orderByDesc('id')->get(),
		]);
    }

	/**
	 * Wählbare Mitgliedsarten beim Bearbeiten: aktive Arten gleicher Art (Person/Organisation) plus die aktuelle.
	 */
	protected function editableTypes(Member $member)
	{
		$kind = $member->isPerson() ? MemberType::KIND_PERSON : MemberType::KIND_ORGANIZATION;
		$current = $member->mitgliedsstatus;
		if($member->type?->is_system && $current !== MemberType::UNASSIGNED){
			// Debitor/Kreditor bleiben, was sie sind
			return MemberType::query()->where('code', $current)->get();
		}

		return MemberType::query()
			->where(function($q) use ($kind, $current){
				$q->where(fn($q2) => $q2->selectable()->where('kind', $kind))->orWhere('code', $current);
			})
			->ordered()
			->get();
	}

    public function doEdit(Request $request, MemberLifecycleService $lifecycle, ContributionChangeService $contributionChanges){
        $request->validate([
			'mitgliedsstatus' => ['required', 'exists:member_types,code'],
			'geburtsdatum' => ['nullable', 'date', 'before:tomorrow'],
		]);

        $member = Member::findOrFail($request->get('user_id'));
		$wasApproved = (bool) $member->approved;
		$previousStatus = $member->status;
		$previousMitgliedsstatus = $member->mitgliedsstatus;
		$before = $member->only([
			'firma', 'kurzname', 'strasse', 'ort', 'plz', 'status', 'mitgliedsstatus',
			'iban', 'bic', 'bank', 'approved', 'newsletter_opt_out', 'kuendigung',
		]);

        $isPerson = $member->isPerson();
        if(!$isPerson && !empty($request->firma)){
			if($request->get('firma') !== $member->firma){
	            $member->firma = $request->get('firma');
				foreach(Bill::where('memberID', $member->id)->get() as $fin_bill){
					$fin_bill->final = 1;
					$fin_bill->save();
				}
			}
        }
        if(!empty($request->kurzname)) {
			if($request->get('kurzname') != $member->kurzname){
	            $member->kurzname = $request->get('kurzname');
				foreach(Bill::where('memberID', $member->id)->get() as $fin_bill){
					$fin_bill->final = 1;
					$fin_bill->save();
				}
			}
        }
        $member->strasse = $request->get('strasse');
        $member->ort = $request->get('ort');
        $member->plz = $request->get('plz');
        $member->webseite = $request->get('webseite');
        $member->hrnummer= $request->get('hrnummer');
        $member->ustidnr = $request->get('ustidnr');
        $member->status = $request->get('status');
        $member->mitgliedsstatus = $request->get('mitgliedsstatus');
        if(!empty($request->bank)){
            $member->bank = $request->get('bank');
        }

        if(!empty($request->iban)){
            $member->iban = $request->get('iban');
        }

        if(!empty($request->bic)){
            $member->bic = $request->get('bic');
        }

		$member->newsletter_opt_out = $request->boolean('newsletter_opt_out');

		$checklistInput = (array) $request->input('checklist', []);
		$normalizedChecklist = [];
		foreach (array_keys(OnboardingChecklist::items()) as $key) {
			$normalizedChecklist[$key] = !empty($checklistInput[$key]);
		}
		// Freigabe-Checkbox folgt dem approved-Status
		if (!empty($request->approve_set) && $request->approve_set == '1') {
			$normalizedChecklist['freigabe'] = true;
		}
		$member->onboarding_checklist = $normalizedChecklist;
		
        if(!empty($request->approve_set)) {
			if($request->approve_set == '1'){
				$member->approved = true;
				if ($member->status === 'f') {
					$member->status = 'd';
				}
			}else{
				$member->approved = false;	
			}
		}		
		if($member->status=='a' or $member->status=='b' or $member->status=='c'){
			if ($request->get('austrittChange') != 'true' && empty($member->kuendigung)) {
				// Default Jahresende bei Kündigung ohne explizites Datum
				$member->kuendigung = $member->status === 'a'
					? Carbon::now()->endOfYear()->startOfDay()
					: Carbon::now();
			}
		}
		
		$member->mitgliedsnummer = $request->get('mitgliedsnummer');
		
        $member->eintritt = $request->get('datepickerEintritt');
		
		if($request->get('austrittChange') == 'true'){
			$member->kuendigung = $request->get('datepickerAustritt');
		}
		
        $member->save();

		// Automatischer Artwechsel (converts_to_code) neu planen bzw. bei Artwechsel stornieren
		if ($previousMitgliedsstatus !== $member->mitgliedsstatus) {
			$contributionChanges->cancelConversion($member);
		}
		$contributionChanges->ensureConversion($member);

		$after = $member->only(array_keys($before));
		$changed = [];
		foreach ($after as $key => $value) {
			if ((string) ($before[$key] ?? '') !== (string) ($value ?? '')) {
				$changed[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
			}
		}
		if ($changed !== []) {
			MemberAuditLog::record($member->id, 'member_updated', ['changes' => $changed]);
		}

		// Lifecycle: Willkommen bei erstmaliger Freigabe
		if (!$wasApproved && $member->approved) {
			try {
				$lifecycle->sendWelcomeMail($member);
			} catch (\Throwable $e) {
				\Log::warning('Willkommensmail fehlgeschlagen: '.$e->getMessage());
			}
		}

		// Lifecycle: Austritt bei Wechsel in gekündigt/ausgeschieden/insolvent
		if (
			!in_array($previousStatus, ['a', 'b', 'c'], true)
			&& in_array($member->status, ['a', 'b', 'c'], true)
		) {
			if ($member->status === 'a') {
				MemberTask::upsertSystem(
					'cancel:review:'.$member->id.':'.optional($member->kuendigung)->format('Y-m-d'),
					'Kündigung bitte prüfen',
					$member->id,
					'Kündigung zum '.optional($member->kuendigung)->format('d.m.Y')
						.' eingetragen. Zum Stichtag Status auf „ausgeschieden“ bestätigen.',
					optional($member->kuendigung)->toDateString(),
					['check' => 'cancellation', 'action' => 'confirm_cancellation'],
					'cancellation'
				);
			}
			if (in_array($member->status, ['b', 'c'], true)) {
				try {
					$lifecycle->sendExitMail($member);
				} catch (\Throwable $e) {
					\Log::warning('Austrittsmail fehlgeschlagen: '.$e->getMessage());
				}
			}
		}
		
		if($isPerson){
			$person = $member->persons()->whereIn('type', ['e', 'f'])->orderByRaw("type = 'e' desc")->first();
			if(!$person){
				$person = new Person;
				$person->type = 'e';
				$person->memberID = $member->id;
				$person->email = '';
			}
	        $person->anrede = $request->get('anrede') ?: ($person->anrede ?: 'Herr');
	        $person->titel = $request->get('titel');
	        $person->vorname = (string) $request->get('vorname');
	        $person->nachname = (string) $request->get('nachname');
	        $person->strasse = $request->get('strasse');
			$person->ort = $request->get('ort');
	        $person->plz = $request->get('plz');
			$person->geburtsdatum = $request->filled('geburtsdatum') ? Carbon::parse($request->get('geburtsdatum')) : null;
			if(!empty($request->tel)){
		        $person->tel = $request->get('tel');
			}
			if(!empty($request->mobil)){
	        	$person->mobil= $request->get('mobil');
			}
			if(!empty($request->email)){			
				$person->email = $request->get('email');
			}
	        $person->funktion = $request->get('funktion');
			$person->save();
		}

		$this->syncMailContacts($member, $request);

		if($member->isKreditor()){
			return redirect('debkreds')->with('success', 'Kreditor erfolgreich aktualisiert');
		}elseif($member->isDebitor()){
			return redirect('debkreds')->with('success', 'Debitor erfolgreich aktualisiert');
		}else{
			return redirect('members')->with('success', 'Mitglied erfolgreich aktualisiert');			
		}

    }

	/**
	 * Zusätzliche Newsletter-/Mailempfänger (type=a) mit Anrede, Vorname, Nachname, E-Mail.
	 */
	protected function syncMailContacts(Member $member, Request $request): void
	{
		$keptIds = [];

		for ($i = 1; $i <= 20; $i++) {
			$email = trim((string) $request->input("mail{$i}mail", ''));
			$id = $request->input("mail{$i}_id");
			$vorname = trim((string) $request->input("mail{$i}vorname", ''));
			$nachname = trim((string) $request->input("mail{$i}nachname", ''));
			$anrede = trim((string) $request->input("mail{$i}anrede", 'Herr'));

			if ($email === '' && empty($id)) {
				continue;
			}

			// Bestehenden Kontakt löschen, wenn E-Mail geleert wurde
			if ($email === '' && !empty($id)) {
				$existing = Person::where('id', $id)->where('memberID', $member->id)->where('type', 'a')->first();
				$existing?->delete();
				continue;
			}

			if ($email === '') {
				continue;
			}

			$person = null;
			if (!empty($id)) {
				$person = Person::where('id', $id)->where('memberID', $member->id)->where('type', 'a')->first();
			}
			if (!$person) {
				$person = new Person;
				$person->type = 'a';
				$person->memberID = $member->id;
			}

			$person->anrede = $anrede !== '' ? $anrede : 'Herr';
			$person->vorname = $vorname;
			$person->nachname = $nachname;
			$person->email = $email;
			$person->save();
		}
	}

    public function delete($id){
		foreach(Member::find($id)->persons()->get() as $person){
			$person->delete();
		}
		
        Member::find($id)->delete();
        return redirect('members')->with('success', "Mitglied erfolgreich gelöscht!");
    }

	public function confirmCancellation(int $id, MemberLifecycleService $lifecycle)
	{
		$member = Member::findOrFail($id);
		$lifecycle->confirmCancellation($member);

		return redirect()
			->to(url('editMember/'.$member->id))
			->with('success', 'Kündigung bestätigt (Status ausgeschieden) und Austrittsmail versendet.');
	}

	public function sendSelfServiceLinks(int $id, MemberLifecycleService $lifecycle)
	{
		$member = Member::findOrFail($id);
		$result = $lifecycle->sendSelfServiceLinks($member);

		return redirect()
			->to(url('editMember/'.$member->id))
			->with(
				'success',
				'Selbstauskunfts-Links versendet: '.$result['sent'].' · übersprungen: '.$result['skipped']
			);
	}

	public function resendWelcomeMail(int $id, MemberLifecycleService $lifecycle)
	{
		$member = Member::findOrFail($id);
		$ok = $lifecycle->sendWelcomeMail($member, true);

		return redirect()
			->to(url('editMember/'.$member->id))
			->with($ok ? 'success' : 'error', $ok
				? 'Willkommensmail erneut versendet.'
				: 'Willkommensmail konnte nicht versendet werden (Vorlage/Empfänger prüfen).');
	}
}
