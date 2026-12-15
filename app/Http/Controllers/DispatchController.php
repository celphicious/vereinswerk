<?php

namespace App\Http\Controllers;

use App\Mail\Newsletter;
use App\Mail\InvoiceDispatchReport;
use App\Mail\FinanceApprovalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\MailNotify;
use App\Member;
use App\File;
use App\MailLog;
use App\MailTemplate;
use App\Bill;
use App\BillAuditLog;
use App\ClubDocument;
use App\User;
use Carbon\Carbon;
use Storage;
use PDF;
use Session;
use App\Events\MailUpdated;
use App\Jobs\SendBulkMailJob;
use App\Services\AiTextService;
use App\Services\MailLayoutService;
use App\Support\MailDispatchSettings;
use App\Support\MailPlaceholders;
use App\Support\MemberRecipientQuery;
use Illuminate\Support\Facades\Log;

class DispatchController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }
    //
    public function resend($id){
	    	$mail = MailLog::find($id);
		$inhalt = $mail->inhalt;
		$betreff = $mail->betreff;
		return redirect('dispatch')->with( ['preText' => $inhalt, 'preSub' => $betreff] );
	} 
    
    	public function index(){
		//$array = array();
		/*foreach(Member::all() as $member){
			foreach($member->persons()->get() as $person){
					array_push($array, $person);
			}
		}*/
		$year = Carbon::now()->year;
		$bills = Bill::all();
		$future = 0;
		$present = 0;
		$past1 = 0;
		$past2 = 0;
		$past3 = 0;
		$past4 = 0;
		$count = 0;

		$preText = '';
		$preSub = '';

		if(Session::get('preText')){
			$preText = Session::get('preText');
			Session::forget('preText');
		}
		if(Session::get('preSub')){
			$preSub = Session::get('preSub');
			Session::forget('preSub');
		}

		
		foreach($bills as $bill){
			if($bill->beitragsjahr == $year+1){
				$future++;
			}
			if($bill->beitragsjahr == $year){
				$present++;
			}
			if($bill->beitragsjahr == $year-1){
				$past1++;
			}
			if($bill->beitragsjahr == $year-2){
				$past2++;
			}
			if($bill->beitragsjahr == $year-3){
				$past3++;
			}
			if($bill->beitragsjahr == $year-4){
				$past4++;
			}
		}	
		
		$data = null;
		for($ycnt = $year-4; $ycnt<=$year+1; $ycnt++){
	        //invoices for all active members and the ones who quit in this billperiod
			$allQuits = Member::select('id')->whereDate('kuendigung', '>=', Carbon::createFromDate($ycnt, 1, 1))->pluck('id')->toArray();
			$allActive = Member::select('id')->where('status', 'd')->pluck('id')->toArray();
			$data[$count] = count(array_merge($allQuits,$allActive));
			$count++;
		}
        
		return view('pages.writeMail',[
			'members'=>Member::with('persons')->get(),
			'bills'=>$data,
			'mails'=>MailLog::orderBy('created_at', 'desc')->paginate(10),
			'preText'=>$preText,
			'preSub'=>$preSub,
			'templates'=>MailTemplate::orderBy('category')->orderBy('name')->get(),
			'aiEnabled'=>app(AiTextService::class)->isConfigured(),
			'mailHeaderHtml'=>app(MailLayoutService::class)->headerHtml(),
			'mailFooterHtml'=>app(MailLayoutService::class)->footerHtml(),
			'mailLayoutPreview'=>app(MailLayoutService::class)->compose(
				'<p style="margin:0 0 12px 0;">Beispieltext für die Vorschau – hier erscheint später der Inhalt aus dem Editor bzw. der Vorlage.</p>'
			),
			'documentCategories'=>ClubDocument::CATEGORIES,
			'latestDocuments'=>ClubDocument::latestActiveByCategory(),
		]);
	}

	public function updateMailLayout(Request $request, MailLayoutService $layout)
	{
		$request->validate([
			'mail_header_html' => ['nullable', 'string', 'max:50000'],
			'mail_footer_html' => ['nullable', 'string', 'max:50000'],
			'reset_defaults' => ['nullable', 'boolean'],
		]);

		if ($request->boolean('reset_defaults')) {
			$layout->resetDefaults();
			return redirect()->route('dispatch', ['tab' => 'settings'])
				->with('success', 'Header und Footer auf den Standard zurückgesetzt.');
		}

		$layout->saveHeader((string) $request->input('mail_header_html', ''));
		$layout->saveFooter((string) $request->input('mail_footer_html', ''));

		return redirect()->route('dispatch', ['tab' => 'settings'])
			->with('success', 'Mailversand-Einstellungen gespeichert.');
	}

	public function draftAiMail(Request $request, AiTextService $ai)
	{
		$request->validate([
			'prompt' => ['required', 'string', 'min:5', 'max:2000'],
			'tone' => ['nullable', 'string', 'in:freundlich,formell,knapp'],
			'context' => ['nullable', 'string', 'max:2000'],
		]);

		try {
			$draft = $ai->draftMail(
				$request->input('prompt'),
				$request->input('tone', 'freundlich'),
				$request->input('context')
			);
			return response()->json(['success' => true] + $draft);
		} catch (\Throwable $e) {
			Log::warning('AI draft mail failed: '.$e->getMessage());
			return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
		}
	}
	
	public function showMail($id){
		$mail = MailLog::with(['recPersons.member', 'attachments', 'bills', 'authorUser', 'approvedByUser'])->findOrFail($id);
		
		$billcount = 0;
		$maincount = 0;
		$mailcount = 0;
		$personalcount = 0;
		$receivers = $mail->recPersons;
		$billsByMemberId = [];
		
		foreach($receivers as $person){
			if($person->type == 'f'){
				$maincount ++;
			}
			if($person->type == 'b'){
				$billcount ++;
			}
			if($person->type == 'a'){
				$mailcount ++;
			}
			if($person->type == 'e'){
				$personalcount ++;
			}
			if ($mail->with_bills && $person->member) {
				$memberId = (int) $person->member->id;
				if (!isset($billsByMemberId[$memberId])) {
					$billsByMemberId[$memberId] = $mail->billForMember($memberId);
				}
			}
		}
		
		$testMail = new Newsletter($mail->inhalt,$mail->betreff, "");
		$mailpreview = $testMail->render();

		$user = auth()->user();
		
		return view('pages.showMail',[
			'mailpreview'=>$mailpreview,
			'mail'=>$mail,
			'billcount'=>$billcount,
			'maincount'=>$maincount,
			'mailcount'=>$mailcount,
			'personalcount'=>$personalcount,
			'receivers' => $receivers,
			'billsByMemberId' => $billsByMemberId,
			'canApprove' => $mail->canBeApprovedBy($user),
			'canCancel' => $mail->canBeCancelledBy($user),
		]);
	}
	
	public function sendTestMail(Request $request){
	    if ($request->ajax()) {

			//prepare receipt
			$mail = new MailLog;
			$mail->author = auth()->user()->id;
			$mail->inhalt = $request->get('rawText');
			$mail->betreff = $request->get('subject');
			$mail->hasStamm = false;
	    }
	}

	public function sendMail(Request $request){
	    if (!$request->ajax()) {
			return response()->json(['success' => false, 'error' => 'Ungültige Anfrage.'], 400);
		}

		try {
			// Es darf immer nur ein Mailversand gleichzeitig laufen (UI-Sperre für alle Nutzer).
			if (MailLog::whereIn('status', [MailLog::STATUS_QUEUED, MailLog::STATUS_RUNNING])->exists()) {
				return response()->json([
					'success' => false,
					'error' => 'Es läuft bereits ein Mailversand. Bitte warten, bis dieser abgeschlossen ist.',
				], 409);
			}

			//prepare receipt – Vorlage speichern (Jahr global, personenbezogen bleibt bis zum Versand)
			$mailSubjectTemplate = MailPlaceholders::applyDispatch((string) $request->get('subject'));
			$mailBodyTemplate = MailPlaceholders::applyDispatch(html_entity_decode((string) $request->get('rawText')));

			$recipients = Session::get('receivers') ?: [];
			$selectedMembers = Session::get('selectedMembers') ?: [];
			$withBills = (bool) Session::get('bills');
			$withSelfServiceLink = (bool) Session::get('selfServiceLink');
			$billperiod = $request->get('billperiod');
			$needsFinanceApproval = $withBills && !auth()->user()->isFinanzwart();

			if ($needsFinanceApproval && !User::finanzwart()) {
				return response()->json([
					'success' => false,
					'error' => 'Kein Finanzwart festgelegt. Bitte unter Admins einen Finanzwart bestimmen, bevor Rechnungsversände eingereicht werden.',
				], 422);
			}

			if (empty($recipients)) {
				return response()->json([
					'success' => false,
					'error' => 'Keine Empfänger in der Session – bitte Preview erneut öffnen.',
				], 422);
			}

			Session::forget('receivers');
			Session::forget('selectedMembers');
			Session::forget('bills');
			Session::forget('selfServiceLink');
			Session::forget('stammdaten');

			$mail = new MailLog;
			$mail->author = auth()->user()->id;
			$mail->inhalt = $mailBodyTemplate;
			$mail->betreff = $mailSubjectTemplate;
			$mail->hasStamm = false;
			$mail->total_count = count($recipients);
			$mail->sent_count = 0;
			$mail->billperiod = $billperiod;
			$mail->with_bills = $withBills;
			$mail->with_self_service_link = $withSelfServiceLink;

			if ($needsFinanceApproval) {
				$mail->status = MailLog::STATUS_AWAITING_FINANCE_APPROVAL;
				$mail->submitted_at = now();
			} else {
				$mail->status = MailLog::STATUS_QUEUED;
				if ($withBills && auth()->user()->isFinanzwart()) {
					$mail->approved_by = auth()->user()->id;
					$mail->approved_at = now();
				}
			}
			$mail->save();

			//get the temporarily stored attachments
			$files = Storage::disk('local')->files("attachments/user".auth()->user()->id."/all");

			foreach($files as $file){
				$storeFile = new File;
				$storeFile->type = 'a';
				$storeFile->filename = $file;
				$storeFile->save();

				$mail->attachments()->attach($storeFile->id);
			}

			foreach($selectedMembers as $selMember){
				$mail->recMembers()->attach($selMember->id);
			}

			foreach($recipients as $receiver){
				$mail->recPersons()->attach($receiver->id);
			}

			if ($needsFinanceApproval) {
				$mailAttachDir = 'attachments/mail'.$mail->id.'/all';
				Storage::disk('local')->makeDirectory($mailAttachDir);
				foreach (Storage::disk('local')->files('attachments/user'.auth()->user()->id.'/all') as $file) {
					Storage::disk('local')->copy($file, $mailAttachDir.'/'.basename($file));
				}

				$finanzwart = User::finanzwart();
				try {
					Mail::to($finanzwart->email)->send(new FinanceApprovalRequest(
						$mail,
						auth()->user(),
						count($recipients)
					));
				} catch (\Throwable $e) {
					Log::warning('Finanzwart-Benachrichtigung fehlgeschlagen: '.$e->getMessage());
				}

				return response()->json([
					'success' => 'awaiting_approval',
					'mailLogId' => $mail->id,
					'redirect' => route('showMail', $mail->id),
				]);
			}

			// Sofortversand (ohne Freigabe): Anhänge ggf. auch mail-spezifisch sichern
			if ($withBills) {
				$mailAttachDir = 'attachments/mail'.$mail->id.'/all';
				Storage::disk('local')->makeDirectory($mailAttachDir);
				foreach (Storage::disk('local')->files('attachments/user'.auth()->user()->id.'/all') as $file) {
					Storage::disk('local')->copy($file, $mailAttachDir.'/'.basename($file));
				}
			}

			SendBulkMailJob::dispatch(
				$mail->id,
				collect($recipients)->pluck('id')->all(),
				collect($selectedMembers)->pluck('id')->all(),
				$mailSubjectTemplate,
				$mailBodyTemplate,
				$billperiod,
				$withBills,
				$withSelfServiceLink,
				auth()->user()->id
			);

			return response()->json(['success' => 'queued', 'mailLogId' => $mail->id]);
		} catch (\Throwable $e) {
			Log::error('sendMail fehlgeschlagen: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
			return response()->json([
				'success' => false,
				'error' => 'Einreichen/Versand fehlgeschlagen: '.$e->getMessage(),
			], 500);
		}
	}

	public function approveMail($id)
	{
		$mail = MailLog::findOrFail($id);
		$user = auth()->user();

		if (!$mail->canBeApprovedBy($user)) {
			return redirect()->route('showMail', $mail->id)
				->with('error', 'Nur der Finanzwart kann diesen Versand freigeben.');
		}

		if (MailLog::whereIn('status', [MailLog::STATUS_QUEUED, MailLog::STATUS_RUNNING])->exists()) {
			return redirect()->route('showMail', $mail->id)
				->with('error', 'Es läuft bereits ein Mailversand. Bitte warten, bis dieser abgeschlossen ist.');
		}

		$personIds = $mail->recPersons()->allRelatedIds()->map(fn ($id) => (int) $id)->all();
		$memberIds = $mail->recMembers()->allRelatedIds()->map(fn ($id) => (int) $id)->all();

		$mail->status = MailLog::STATUS_QUEUED;
		$mail->approved_by = $user->id;
		$mail->approved_at = now();
		$mail->save();

		SendBulkMailJob::dispatch(
			$mail->id,
			$personIds,
			$memberIds,
			$mail->betreff,
			$mail->inhalt,
			$mail->billperiod,
			(bool) $mail->with_bills,
			(bool) $mail->with_self_service_link,
			(int) $mail->author
		);

		return redirect()->route('showMail', $mail->id)
			->with('success', 'Versand freigegeben – die Mails werden jetzt versendet.');
	}

	public function cancelMailApproval($id)
	{
		$mail = MailLog::findOrFail($id);
		$user = auth()->user();

		if (!$mail->canBeCancelledBy($user)) {
			return redirect()->route('showMail', $mail->id)
				->with('error', 'Dieser Versand kann nicht zurückgezogen werden.');
		}

		$mail->status = MailLog::STATUS_CANCELLED;
		$mail->save();

		return redirect()->route('dispatchCockpit')
			->with('success', 'Freigabeanfrage zurückgezogen.');
	}

	/**
	 * Aktueller Fortschritt des Mailversands – für Progressbar & UI-Sperre,
	 * funktioniert auch nach einem Reload, da der Stand aus der DB kommt.
	 */
	public function mailStatus(){
		$active = MailLog::whereIn('status', [MailLog::STATUS_QUEUED, MailLog::STATUS_RUNNING])->orderByDesc('id')->first();

		if (!$active) {
			$last = MailLog::whereIn('status', [MailLog::STATUS_COMPLETED, MailLog::STATUS_FAILED])->orderByDesc('id')->first();
			return response()->json([
				'active' => false,
				'last' => $last ? [
					'id' => $last->id,
					'status' => $last->status,
					'total' => (int) $last->total_count,
					'sent' => (int) $last->sent_count,
					'failed' => (int) $last->fail_count,
					'completed_at' => optional($last->completed_at)->toIso8601String(),
				] : null,
			]);
		}

		return response()->json([
			'active' => true,
			'id' => $active->id,
			'status' => $active->status,
			'total' => (int) $active->total_count,
			'sent' => (int) $active->sent_count,
			'failed' => (int) $active->fail_count,
		]);
	}
	
	/**
	 * Prüft Syntax und DNS (MX oder A).
	 *
	 * @return string|null Fehlergrund oder null wenn gültig
	 */
	private function emailValidationIssue($email): ?string
	{
		$email = trim((string) $email);
		if ($email === '') {
			return 'Leere Adresse';
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return 'Syntax (ungültiges Adressformat)';
		}

		$atIndex = strrpos($email, '@');
		if ($atIndex === false) {
			return 'Syntax (kein @)';
		}

		$domain = substr($email, $atIndex + 1);
		if ($domain === '' || !preg_match('/^[A-Za-z0-9.-]+$/', $domain) || str_contains($domain, '..')) {
			return 'Syntax (ungültige Domain)';
		}

		if (!(checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A'))) {
			return 'DNS-Check (kein MX-/A-Eintrag für „'.$domain.'“)';
		}

		return null;
	}

	private function validEmail($email): bool
	{
		return $this->emailValidationIssue($email) === null;
	}
	

    public function previewMail(Request $request){
		$maincount = 0;
		$billcount = 0;
		$mailcount = 0;
		$personalcount = 0;
		$recipients = array();
		$wrongMails = array();

		$selectedMembers = MemberRecipientQuery::resolveMembers($request);
		Session::put('selectedMembers', $selectedMembers);

		$excludeOptOut = $request->boolean('filter_exclude_newsletter_opt_out') && !$request->has('withBills');

		foreach ($selectedMembers as $member) {
			if ($excludeOptOut && (bool) $member->newsletter_opt_out) {
				continue;
			}
			foreach ($member->persons()->get() as $person) {
				if (($person->type == 'f') && $member->approved == true) {
					$billcontact = null;
					foreach ($member->persons()->get() as $personb) {
						if ($personb->type == 'b') {
							$billcontact = $personb;
						}
					}

					if ($billcontact == null || !$request->has('withBills')) {
						array_push($recipients, $person);
						$maincount++;
					} else {
						array_push($recipients, $billcontact);
						$billcount++;
					}
				}
				if (($person->type == 'a') && $member->approved == true) {
					if ($request->has('withMailcontacts')) {
						array_push($recipients, $person);
						$mailcount++;
					}
				}
				if (($person->type == 'e') && $member->approved == true) {
					array_push($recipients, $person);
					$personalcount++;
				}
			}
		}

		foreach ($recipients as $receiver) {
			$reason = $this->emailValidationIssue($receiver->email);
			if ($reason !== null) {
				$wrongMails[] = [
					'person' => $receiver,
					'reason' => $reason,
				];
			}
		}
		Session::put('wrongMails', $wrongMails);
		Session::put('receivers', $recipients);

		$missingBills = array();
		$billsByMemberId = [];
		if (!empty($request->withBills)) {
			Session::put('bills', true);
			$billableCodes = \App\MemberType::billable()->pluck('code')->all();
			foreach ($selectedMembers as $member) {
				if (in_array($member->mitgliedsstatus, $billableCodes, true)) {
					$billtest = Bill::where('beitragsjahr', $request['billperiod'])->where('memberID', $member->id)->whereIn('rechnungstyp', ['a', 'b', 'c'])->first();
					$billsByMemberId[(int) $member->id] = $billtest;
					if (!empty($billtest)) {
						$exist = Storage::disk('local')->exists('invoices/'.$billtest->filePath);
						if (!$exist) {
							array_push($missingBills, $member);
						}
					} else {
						array_push($missingBills, $member);
					}
				}
			}
		} else {
			Session::put('bills', false);
		}

		Session::put('selfServiceLink', $request->boolean('withSelfServiceLink'));
		Session::put('stammdaten', false);
		Session::put('mailcount', $mailcount);

		Storage::deleteDirectory('attachments/user'.auth()->user()->id);
		Storage::makeDirectory('attachments/user'.auth()->user()->id.'/all');

		$filenames = array();
		if (!empty($request->mailattach)) {
			foreach ($request->file('mailattach') as $file) {
				$filename = $file->getClientOriginalName();
				$file->storeAs('attachments/user'.auth()->user()->id.'/all', $filename);
				array_push($filenames, $filename);
			}
		}

		$attachedDocs = [];
		$docCategories = array_values(array_filter((array) $request->input('doc_category', [])));
		$latestDocs = ClubDocument::latestActiveByCategory();
		foreach ($docCategories as $category) {
			$doc = $latestDocs[$category] ?? null;
			if (!$doc || !$doc->existsOnDisk()) {
				continue;
			}
			$attachName = ClubDocument::categoryLabel($category).'_'.($doc->original_name ?: basename($doc->filename));
			$target = 'attachments/user'.auth()->user()->id.'/all/'.$attachName;
			Storage::disk('local')->copy($doc->filename, $target);
			$filenames[] = $attachName;
			$attachedDocs[] = ClubDocument::categoryLabel($category).': '.$doc->title;
		}

		$previewSubject = MailPlaceholders::applyDispatch((string) $request->get('mailsubject'));
		$previewBody = MailPlaceholders::applyDispatch((string) $request->get('mailtexteditor'));
		$sampleRecipient = $recipients[0] ?? null;
		if ($sampleRecipient) {
			$sampleMember = $sampleRecipient->member()->first();
			$previewSubject = MailPlaceholders::applyDispatchForRecipient($previewSubject, $sampleRecipient, $sampleMember);
			$previewBody = MailPlaceholders::applyDispatchForRecipient($previewBody, $sampleRecipient, $sampleMember);
			if ($request->boolean('withSelfServiceLink')) {
				$previewBody = str_ireplace(
					'{{selbstauskunft_url}}',
					url('/selbstauskunft/BEISPIEL-TOKEN'),
					$previewBody
				);
			}
		}
		$testMail = new Newsletter($previewBody, $previewSubject, '');
		$mailpreview = $testMail->render();

		$requiresFinanceApproval = $request->has('withBills') && !auth()->user()->isFinanzwart();

		return view('pages.previewMail', [
			'maincount' => $maincount,
			'mailcount' => $mailcount,
			'personalcount' => $personalcount,
			'mailpreview' => $mailpreview,
			'files' => $filenames,
			'attachedDocs' => $attachedDocs,
			'billcount' => $billcount,
			'receivers' => $recipients,
			'request' => $request,
			'missingBills' => $missingBills,
			'billsByMemberId' => $billsByMemberId,
			'wrongMails' => $wrongMails,
			'requiresFinanceApproval' => $requiresFinanceApproval,
			'previewSubject' => $previewSubject,
			'previewBody' => $previewBody,
			'rawSubjectTemplate' => MailPlaceholders::applyDispatch((string) $request->get('mailsubject')),
			'rawBodyTemplate' => MailPlaceholders::applyDispatch((string) $request->get('mailtexteditor')),
		]);
    }
	
	

}
