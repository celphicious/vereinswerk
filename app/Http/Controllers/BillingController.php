<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

use App\Bill;
use App\BillItem;
use App\Member;
use App\Person;

use App\Setting;
use App\MemberType;
use App\Services\MembershipFeeCalculator;
use App\User;
use App\RunningNumber;
use App\Account;
use App\BillAuditLog;
use App\Services\ZugferdService;
use App\Support\ActionButtons;
use App\Support\JobProgress;
use App\Support\MailReportSettings;
use App\Mail\Newsletter;
use App\Services\PreDueReminderService;

use Illuminate\Http\Request;
use Illuminate\Http\Client\Response;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Carbon\Carbon;
use App\Jobs\generateBills;
use LaravelDaily\Invoices\Invoice;
use LaravelDaily\Invoices\Classes\Buyer;
use LaravelDaily\Invoices\Classes\InvoiceItem;
use LaravelDaily\Invoices\Classes\Party;
use ZipArchive;
use PDF;
use Storage;
use Mail;
use DataTables;
use Exception;

class BillingController extends Controller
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
	public function index(){
        $bills = Bill::all();
		$settings = Setting::all();
		$users = User::all();
		$accounts = Account::all();
		return view('pages.createBill',['bills'=>$bills,'members'=>Member::with('persons')->get(),'settings'=>$settings,'users'=>$users,'accounts'=>$accounts,'auth'=>1]);
	}
	
	public function getRN(Request $request){
		if ($request->ajax()) {
			if(empty($request->year)){
				return response()->json(RunningNumber::where('type','=',$request->type)->get());
			}else{
				return response()->json(RunningNumber::where("year",'=',$request->year)->where('type','=',$request->type)->first());
			}
		}
	}
	
	public function listBills(Request $request){
		$start = 0;
		$rowperpage = 2;
		$searchValue = "";
		if ($request->ajax()) {
			if($request->has('draw')){
		        $draw = $request->get('draw');
			}

			if($request->has('start')){
	        	$start = $request->get("start");
			}

			if($request->has('length')){
	        	$rowperpage = $request->get("length"); // Rows display per page
			}

	        $columnIndex_arr = $request->get('order');

	        $columnName_arr = $request->get('columns');

	        $order_arr = $request->get('order');

	        $search_arr = $request->get('search');


	        $columnIndex = $columnIndex_arr[0]['column']; // Column index

	        $columnName = $columnName_arr[$columnIndex]['data']; // Column name

	        $columnSortOrder = $order_arr[0]['dir']; // asc or desc

	        $searchValue = $search_arr['value']; // Search value
			
			$columnSortOrder = $order_arr[0]['dir'];

	        $data = Bill::with('payMember')->with(['payMember.persons' => function ($query) {
   			 	$query->where('type', '=', 'e');
			}])->get();
						
		        return Datatables::of($data)
		            ->addIndexColumn()
		            ->addColumn('action', function($row){
		                return ActionButtons::group([
		                    ActionButtons::link(url('editBill/'.$row->id), 'Rechnung bearbeiten', 'fas fa-edit'),
		                ]);
		            })
		            ->rawColumns(['action'])
		            ->make(true);
        }
	}
	
	public function loadBillArchive($year,$type)
	{
	    // Create a list of files that should be added to the archive.
	    $files = array(); //glob(storage_path("app/invoices/*"));

		if($year == 'all'){
			foreach(Bill::all() as $billinc){
				if($type=="mb" && ($billinc->rechnungstyp == 'a' || $billinc->rechnungstyp == 'b')){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
					
				}
				if($type=="db" && $billinc->rechnungstyp == 'c'){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
				if($type=="all" && ($billinc->rechnungstyp == 'a' || $billinc->rechnungstyp == 'b' || $billinc->rechnungstyp == 'c' || $billinc->rechnungstyp == 's')){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
				if($type=="st" && $billinc->rechnungstyp == 's'){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
			}
		}else{
			foreach(Bill::where('beitragsjahr',$year)->get() as $billinc){
				if($type=="mb" && ($billinc->rechnungstyp == 'a' || $billinc->rechnungstyp == 'b')){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
					
				}
				if($type=="db" && $billinc->rechnungstyp == 'c'){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
				if($type=="st" && $billinc->rechnungstyp == 's'){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
				if($type=="all" && ($billinc->rechnungstyp == 'a' || $billinc->rechnungstyp == 'b' || $billinc->rechnungstyp == 'c' || $billinc->rechnungstyp == 's')){
					array_push($files, storage_path("app/invoices/".$billinc->filePath));
				}
			}
		}
		
		if(!empty($files)){
		    // Define the name of the archive and create a new ZipArchive instance.
		    $archiveFile = storage_path("app/invoices/InvoiceArchive_".$year."_".$type.".zip");
		    $archive = new ZipArchive();

		    // Check if the archive could be created.
		    if (! $archive->open($archiveFile, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
		        throw new Exception("Zip file could not be created: ".$archive->getStatusString());
		    }

		    // Loop through all the files and add them to the archive.
		    foreach ($files as $file) {
		        if (! $archive->addFile($file, basename($file))) {
		            throw new Exception("File [`{$file}`] could not be added to the zip file: ".$archive->getStatusString());
		        }
		    }

		    // Close the archive.
		    if (! $archive->close()) {
		        throw new Exception("Could not close zip file: ".$archive->getStatusString());
		    }
    
		    // Archive is now downloadable ...
			$headers = array(
			                  'Content-Type'=> 'application/zip'
			                );
		    return response()->download($archiveFile, basename($archiveFile),$headers)->deleteFileAfterSend(true);
		}else{
			return "Keine Rechnungen für das gewählte Jahr vorhanden!";
		}

	    
	}
	
	public function calcBill(Request $request){
		$request->validate([
			'billperiod' => ['required'],
			'selOrAll' => ['required', 'in:all,sel'],
			'selmembers' => ['nullable'],
		]);

		$selOrAll = $request->input('selOrAll');
		$selmembers = $request->input('selmembers');
		$billperiod = $request->input('billperiod');

		if ($selOrAll === 'sel' && empty($selmembers)) {
			return response()->json([
				'success' => false,
				'error' => 'Bitte mindestens ein Mitglied auswählen.',
			], 422);
		}

		try {
			$billProgress = Setting::where('attribut', 'billInProgress')->first();
			$progress = JobProgress::getFresh(generateBills::PROGRESS_KEY, []);
			if (in_array($progress['status'] ?? '', ['running', 'queued'], true)) {
				return response()->json([
					'success' => false,
					'error' => 'Rechnungserstellung läuft bereits. Bei hängengebliebener Sperre: „Sperre aufheben“ klicken.',
					'progress' => $progress,
				], 409);
			}
			if ($billProgress && (int) $billProgress->wert === 1) {
				$billProgress->wert = 0;
				$billProgress->save();
			}

			// Logo vorab prüfen – sonst scheitert der Job sofort (häufig bei Sync-Queue)
			$logo = $this->resolveInvoiceLogoPath();
			if ($logo === null) {
				return response()->json([
					'success' => false,
					'error' => 'Rechnungs-Logo fehlt auf dem Server (erwartet: public/images/vereinswerk-mark.png oder das in den Einstellungen hinterlegte Vereinslogo).',
				], 500);
			}

			if ($billProgress) {
				$billProgress->wert = 1;
				$billProgress->save();
			}

			JobProgress::set(generateBills::PROGRESS_KEY, [
				'total' => 0,
				'current' => 0,
				'status' => 'queued',
			]);

			// afterResponse: bei QUEUE_CONNECTION=sync läuft der Job erst NACH der HTTP-Antwort,
			// sonst blockiert/killt ein Fehler im Job den AJAX-Request (HTTP 500).
			if ($selOrAll === 'all') {
				generateBills::dispatch($billperiod, 'allMembers', auth()->user())->afterResponse();
			} else {
				generateBills::dispatch($billperiod, $selmembers, auth()->user())->afterResponse();
			}

			return response()->json(['success' => true, 'mode' => $selOrAll]);
		} catch (\Throwable $e) {
			$billProgress = Setting::where('attribut', 'billInProgress')->first();
			if ($billProgress) {
				$billProgress->wert = 0;
				$billProgress->save();
			}
			try {
				JobProgress::set(generateBills::PROGRESS_KEY, [
					'total' => 0,
					'current' => 0,
					'status' => 'failed',
					'error' => $e->getMessage(),
				]);
			} catch (\Throwable $ignored) {
				//
			}

			\Log::error('calcBill failed: '.$e->getMessage(), ['exception' => $e]);

			return response()->json([
				'success' => false,
				'error' => 'Rechnungserstellung konnte nicht gestartet werden: '.$e->getMessage(),
			], 500);
		}
	}

	/**
	 * Absoluter Pfad zum Rechnungs-Logo oder null.
	 */
	protected function resolveInvoiceLogoPath(): ?string
	{
		$path = \App\Support\Branding::logoPath();

		return is_file($path) ? $path : null;
	}

	/**
	 * Fortschritt der Rechnungserstellung (generateBills-Job) per Polling –
	 * ersetzt den früheren, nie funktionierenden Echo/Websocket-Listener.
	 */
	public function billGenerationStatus(){
		$progress = JobProgress::getFresh(generateBills::PROGRESS_KEY, [
			'total' => 0,
			'current' => 0,
			'status' => 'idle',
		]);

		// billInProgress-Flag freigeben, wenn kein aktiver Job mehr läuft
		if (!in_array($progress['status'] ?? 'idle', ['running', 'queued'], true)) {
			$billProgress = Setting::where('attribut', 'billInProgress')->first();
			if ($billProgress && (int) $billProgress->wert === 1) {
				$billProgress->wert = 0;
				$billProgress->save();
			}
		}

		return response()->json($progress);
	}

	/**
	 * Hängengebliebene Rechnungserstellung manuell freigeben.
	 */
	public function billGenerationReset()
	{
		JobProgress::forget(generateBills::PROGRESS_KEY);
		$billProgress = Setting::where('attribut', 'billInProgress')->first();
		if ($billProgress) {
			$billProgress->wert = 0;
			$billProgress->save();
		}

		return response()->json([
			'success' => true,
			'status' => 'idle',
			'total' => 0,
			'current' => 0,
		]);
	}

	public function doEditBillData(Request $request){
		
		$bill = Bill::find($request->billid);
		
		if($bill->rechnungstyp=='d'){
			$bill->rechnungsdatumintern =  Carbon::parse($request->datepickerNewDate);
			$bill->faelligdatum =  Carbon::parse($request->datepickerNewDateFaellig);
		
			$bill->rechnungszeichen = $request->kassenzeichen;
			$bill->betrag = $request->bruttobetrag;
			$bill->steuersatz = $request->steuer;
			$bill->steuer = $bill->betrag /100 * $bill->steuersatz;
		}
		
		$bill->sollkonto = $request->filled('sollkonto') ? $request->sollkonto : null;
		$bill->habenkonto = $request->filled('habenkonto') ? $request->habenkonto : null;
		$bill->kostenstelle = $request->filled('kostenstelle') ? $request->kostenstelle : null;
		
		$bill->save();
		return redirect('editBill/'.$bill->id)->with('success',"Buchungsdaten für Rechnung ".$bill->rechnungszeichen." erfolgreich geändert!",['bill'=>Bill::find($bill->id),'accounts'=>Account::all()]);
		
	}
	

	public function saveSettings(Request $request){
		$set = Setting::where('attribut','mwstsatz')->first();
		$set->wert = $request->mwstsatz;
		$set->save();

		/*
		$set = Setting::where('attribut','rechnungsnr')->first();
		$set->wert = $request->rechnungsnr;
		$set->save();*/

		$set = Setting::where('attribut','club_name')->first();
		$set->wert = $request->club_name;
		$set->save();

		$set = Setting::where('attribut','club_phone')->first();
		$set->wert = $request->club_phone;
		$set->save();

		$set = Setting::where('attribut','club_fax')->first();
		$set->wert = $request->club_fax;
		$set->save();

		$set = Setting::where('attribut','club_email')->first();
		$set->wert = $request->club_email;
		$set->save();

		$set = Setting::where('attribut','club_address')->first();
		$set->wert = $request->club_address;
		$set->save();

		$set = Setting::where('attribut','club_code')->first();
		$set->wert = $request->club_code;
		$set->save();

		$set = Setting::where('attribut','club_website')->first();
		$set->wert = $request->club_website;
		$set->save();

		$set = Setting::where('attribut','club_vorstand1')->first();
		$set->wert = $request->club_vorstand1;
		$set->save();

		$set = Setting::where('attribut','club_vorstand2')->first();
		$set->wert = $request->club_vorstand2;
		$set->save();

		$set = Setting::where('attribut','club_vorstand3')->first();
		$set->wert = $request->club_vorstand3;
		$set->save();

		$set = Setting::where('attribut','club_vorstand4')->first();
		$set->wert = $request->club_vorstand4;
		$set->save();

		$set = Setting::where('attribut','club_vorstand5')->first();
		$set->wert = $request->club_vorstand5;
		$set->save();

		$set = Setting::where('attribut','club_gericht')->first();
		$set->wert = $request->club_gericht;
		$set->save();

		$set = Setting::where('attribut','club_steuernr')->first();
		$set->wert = $request->club_steuernr;
		$set->save();

		$set = Setting::where('attribut','club_ustid')->first();
		$set->wert = $request->club_ustid;
		$set->save();

		$set = Setting::where('attribut','club_bank')->first();
		$set->wert = $request->club_bank;
		$set->save();

		$set = Setting::where('attribut','club_iban')->first();
		$set->wert = $request->club_iban;
		$set->save();

		$set = Setting::where('attribut','club_bic')->first();
		$set->wert = $request->club_bic;
		$set->save();

		$set = Setting::where('attribut','bill_note')->first();
		$set->wert = $request->bill_note;
		$set->save();

		foreach ([1, 2, 3] as $stufe) {
			$betreffKey = "mahnung_stufe{$stufe}_betreff";
			$textKey = "mahnung_stufe{$stufe}_text";

			if ($request->has($betreffKey)) {
				$set = Setting::where('attribut', $betreffKey)->first();
				if (!empty($set)) {
					$set->wert = $request->input($betreffKey);
					$set->save();
				}
			}

			if ($request->has($textKey)) {
				$set = Setting::where('attribut', $textKey)->first();
				if (!empty($set)) {
					$set->wert = $request->input($textKey);
					$set->save();
				}
			}
		}

		foreach ([
			'zahlungserinnerung_tage_vorher',
			'zahlungserinnerung_betreff',
			'zahlungserinnerung_text',
		] as $key) {
			if ($request->has($key)) {
				$set = Setting::where('attribut', $key)->first();
				if (!empty($set)) {
					$set->wert = (string) $request->input($key);
					$set->save();
				}
			}
		}

		return redirect('billing')->with('success',"Rechnungseinstellungen erfolgreich gespeichert!");
	}

	/**
	 * GoBD: bestehende PDF-Version archivieren statt überschreiben/löschen.
	 */
	protected function archiveInvoicePdf(?string $filePath): ?string
	{
		if (empty($filePath) || !Storage::disk('invoices')->exists($filePath)) {
			return null;
		}
		$archiveName = pathinfo($filePath, PATHINFO_FILENAME)
			.'.v'.now()->format('YmdHis')
			.'.'.(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'pdf');
		Storage::disk('invoices')->copy($filePath, $archiveName);
		return $archiveName;
	}

    public function createBill(Request $request){
		$billProgress = Setting::where('attribut','billInProgress')->first();
		if($billProgress->wert==0){
			$billProgress->wert = 1;
			$billProgress->save();

			$selOrAll = $request->input('selOrAll', 'all');
			$billperiod = $request->input('billperiod');
			$selmembers = $request->input('singlebill', $request->input('selmembers', []));

			JobProgress::set(generateBills::PROGRESS_KEY, [
				'total' => 0,
				'current' => 0,
				'status' => 'queued',
			]);

			if ($selOrAll === 'all') {
				generateBills::dispatch($billperiod, 'allMembers', auth()->user())->afterResponse();
			} else {
				generateBills::dispatch($billperiod, $selmembers, auth()->user())->afterResponse();
			}

			return view('pages.genBills');
		}else{
			return redirect('billing')->with('error',"Rechnungserstellung wird gerade bereits ausgeführt!");
		}
    }
	
    public function createDBill(Request $request){
		
		$concBill = null;
		if(!empty($request->billid)){
			$concBill = Bill::find($request->billid);
		}
			
        //working on a selection/single
        $member = Member::find($request->singledbill);
		$buyer_mail = "test@example.com";
		$kennung = "";
		$kennungstyp = "";
		$buyer_name = "";
		$buyer_street = "";
		$buyer_code = "";
		
		$recv_line1 = "";
		$recv_line2 = "";
		$recv_line3 = "";
		$recv_line4 = "";
		$recv_line5 = "";
		$recv_line6 = "";
		
		$paydate = Carbon::now();
		if(!empty($request->billdate)){
			$paydate = Carbon::parse($request->billdate);
		}else{
			$paydate = Carbon::parse($request->datepicker);
		}
		
		//default is empty billreceiver line
		$billreceiver = "";
		$kostenstelle = "";

		if($member->persons()->where('type','b')->first() != null){
			$buyertest = $member->persons()->where('type','b')->first();
			if(!empty($buyertest->extFirma)){
				$buyer_name = $buyertest->extFirma;
			}else{
				$buyer_name = $member->display_name;
			}
			$kostenstelle = $buyertest->kostenstelle;
			$billreceiver = $buyertest->anrede." ".$buyertest->titel." ".$buyertest->vorname." ".$buyertest->nachname;
			$buyer_street = $buyertest->strasse;
			$buyer_code = $buyertest->plz." ".$buyertest->ort;
			$buyer_mail = $buyertest->email;
			$kennung = $buyertest->rechnungskennung;
			$kennungstyp = $buyertest->kennungstyp;
			if($buyertest->einvoice_set == true){
				//E-INVOICE
				$recv_line1 = $buyertest->einvoice1;
				$recv_line2 = $buyertest->einvoice2;
				$recv_line3 = $buyertest->einvoice3;
				$recv_line4 = $buyertest->einvoice4;
				$recv_line5 = $buyertest->einvoice5;
				$recv_line6 = $buyertest->einvoice6;
			}else{
				$recv_line1 = $buyer_name;
				$recv_line2 = $kostenstelle;
				$recv_line3 = $billreceiver;
				$recv_line4 = $buyer_street;
				$recv_line5 = $buyer_code;
			}
		}else{
			$buyertest = $member->persons()->where('type','f')->first();
			$buyer_mail = $buyertest->email;
			$buyer_name = $member->display_name;
			$buyer_street = $member->strasse;
			$buyer_code = $member->plz." ".$member->ort;
			$recv_line1 = $buyer_name;
			$recv_line3 = $buyer_street;
			$recv_line4 = $buyer_code;
		}

        $customer = new Buyer([
            'name'          => $buyer_name ,
            'address'       => $buyer_street,
			'code'			=> $buyer_code,
			'vat'			=> $member->ustidnr,
            'custom_fields' => [
                'email' => $buyer_mail,
				'bearbeiter' => Auth::user()->name,
				'debitnummer' => $member->mitgliedsnummer,
				'kennung' => "",
				'kennungstyp' => "",
				'billreceiver' => $billreceiver,
				'kostenstelle' => $kostenstelle,
				'recv_line1' => $recv_line1,
				'recv_line2' => $recv_line2,
				'recv_line3' => $recv_line3,
				'recv_line4' => $recv_line4,
				'recv_line5' => $recv_line5,
				'recv_line6' => $recv_line6
            ],
        ]);

		$items = array();

		if(!empty($request->billid)){
			//sollen die billitems verändert werden? (editBill mit veränderten Rechnungsposten)
			if(!empty($request->newItems)){
				//editBill Form
				if($request->newItems == 'true'){
			        for ($i = 0; $i < count($request->input('billItemName')); $i++) {
				        $item = (new InvoiceItem())->title($request->billItemName[$i])->pricePerUnit($request->billItemPrice[$i])->quantity($request->billItemAmount[$i]);
						array_push($items,$item);
					}
				}else{
					// items sind schon in der DB - holen und für PDF nutzen
					foreach($concBill->items as $DBitem){
				        $item = (new InvoiceItem())->title($DBitem->itemName)->pricePerUnit($DBitem->itemPrice)->quantity($DBitem->itemAmount);
						array_push($items,$item);
					}
				}
			}
						
		}else{
			
			//dd($request->input('billItemName'));
			
			// items werden später neu erzeugt, wir nehmen erstmal den request und holen alle input felder fürs PDF
	        for ($i = 0; $i < count($request->input('billItemName')); $i++) {
				
		        $item = (new InvoiceItem())->title($request->billItemName[$i])->pricePerUnit($request->billItemPrice[$i])->quantity($request->billItemAmount[$i]);
				array_push($items,$item);
		
				}
		
		}
		
		
		if(!empty($request->billid)){
	        $tax = $request->steuersatz;
		}else{
	        $setting = Setting::where('attribut', 'mwstsatz')->first();
	        $tax = $setting->wert;
		}
		
		$serialNumber = null;
		$runNumber = null;
		
		if(!empty($request->billid)){
			$serialNumber = $concBill->rechnungsnummer;
		}else{
			//create Runningnumber entry for first bill for new year
			$runNumber = RunningNumber::where('year', $paydate->year)->where('type','db')->first();
			if(empty($runNumber)){
				$runNumber = new RunningNumber;
				$runNumber->year = $paydate->year;
				$runNumber->type = 'db';
				$runNumber->value = 1;
				$runNumber->save();
			}
			$serialNumber = $runNumber->value;
		}

        $club = new Party([
            'name'          => Setting::where('attribut', 'club_name')->first()->wert,
            'phone'         => Setting::where('attribut', 'club_phone')->first()->wert,
			'fax'			=> Setting::where('attribut', 'club_fax')->first()->wert,
			'email'			=> Setting::where('attribut', 'club_email')->first()->wert,
            'address'       => Setting::where('attribut', 'club_address')->first()->wert,
			'code'			=> Setting::where('attribut', 'club_code')->first()->wert,
            'custom_fields' => [
				'website'	  => Setting::where('attribut', 'club_website')->first()->wert,
				'vorstand1' => Setting::where('attribut', 'club_vorstand1')->first()->wert,
				'vorstand2' => Setting::where('attribut', 'club_vorstand2')->first()->wert,
				'vorstand3' => Setting::where('attribut', 'club_vorstand3')->first()->wert,
				'vorstand4' => Setting::where('attribut', 'club_vorstand4')->first()->wert,
				'vorstand5' => Setting::where('attribut', 'club_vorstand5')->first()->wert,
				'gericht'	=> Setting::where('attribut', 'club_gericht')->first()->wert,
				'steuernr'	=> Setting::where('attribut', 'club_steuernr')->first()->wert,
				'ustid'		=> Setting::where('attribut', 'club_ustid')->first()->wert,
				'bank'		=> Setting::where('attribut', 'club_bank')->first()->wert,
				'iban'		=> Setting::where('attribut', 'club_iban')->first()->wert,
				'bic'		=> Setting::where('attribut', 'club_bic')->first()->wert,
                'note'      => Setting::where('attribut', 'bill_note')->first()->wert,
				'serial'	=> $paydate->year."_DB_".$member->kurzname."_".$serialNumber,
				'paydate'	=> Carbon::parse($paydate)->format('d.m.Y'),
				'frist'		=> Carbon::parse($paydate)->addDays(14)->format('d.m.Y')
            ]
        ]);

        $invoice = Invoice::make()
			->template("verein")
			->logo(\App\Support\Branding::logoPath())
			->series(\App\Support\Branding::invoiceSeries())
            ->serialNumberFormat('{SERIES}_{SEQUENCE}')
            ->buyer($customer)
            ->seller($club)
            ->taxRate($tax);
		
		foreach($items as $newItem){
			$invoice->addItem($newItem);
		}

        $filename = "DB_".$paydate->year."_".$member->kurzname."_".$serialNumber;
		$invoice->filename($filename)->save('invoices');
		$rechnungstyp = 'c';
		
		$billsum = 0;
				
		if($concBill!=null){
			$concBill->rechnungsdatum = Carbon::now()->format('Y-m-d');
			$concBill->rechnungsdatumintern = $paydate->format('Y-m-d');
			$concBill->faelligdatum = $paydate->addDays(14)->format('Y-m-d');
			$concBill->bezahlt = false;
			$concBill->filePath = $filename.".pdf";
			$concBill->rechnungszeichen = $filename;
			$concBill->creator = Auth::user()->id;
			//new stuff here
			$concBill->save();
			
			if($request->newItems == 'true'){
				//erstmal vorhandene billItems für diese Rechnung löschen
				foreach($concBill->items as $oldItem){
					$oldItem->delete();
				}
				//bei Bearbeitung der Rechnung mit neuen Rechnungsposten werden die Items auch neu angelegt in der DB			
				foreach($items as $newItem){
					$billitem = new BillItem;
					$billitem->bill_id = $concBill->id;
					$billitem->itemName = $newItem->title;
					$billitem->itemAmount = $newItem->quantity;
					$billitem->itemPrice = $newItem->price_per_unit;
					$billitem->save();
					$concBill->items()->save($billitem);
					$billsum += $billitem->itemAmount*$billitem->itemPrice;
				}
				
				$concBill->betrag = $billsum;
				$concBill->waehrung = "EUR";
			}
			
			$concBill->steuersatz = $tax;	
			$concBill->steuer = $concBill->betrag / 100 * $tax;	
			
			$concBill->save();
			
			// ZUGFeRD XML in PDF einbetten (alle Positionen berücksichtigen)
			$pdfPath = storage_path('app/invoices/' . $filename . '.pdf');
			if (file_exists($pdfPath)) {
				ZugferdService::embedZugferdInPdf($pdfPath, $concBill, $member, $items, $tax);
			}
			
			return 0;
			
		}else{
			$bill = new Bill;
			$bill->rechnungsdatum = Carbon::now()->format('Y-m-d');

			$bill->beitragsjahr = $paydate->year;
			$bill->bezahlt = false;
			$bill->rechnungstyp = $rechnungstyp;
			$bill->memberID = $member->id;
			$bill->creator = Auth::user()->id;
			$bill->filePath = $filename.".pdf";
			$bill->rechnungsnummer = $runNumber->value;
			$bill->rechnungszeichen = $filename;
			$bill->rechnungsdatumintern = $paydate->format('Y-m-d');
			$bill->faelligdatum = $paydate->addDays(14)->format('Y-m-d');
			$bill->lfdNr = $runNumber->value;
			
			$bill->save();
			
			//bei neu erzeugung der Rechnung werden die Items auch neu angelegt in der DB
			foreach($items as $newItem){
				$billitem = new BillItem;
				$billitem->bill_id = $bill->id;
				$billitem->itemName = $newItem->title;
				$billitem->itemAmount = $newItem->quantity;
				$billitem->itemPrice = $newItem->price_per_unit;
				$billitem->save();
				$bill->items()->save($billitem);
				$billsum += $billitem->itemAmount*$billitem->itemPrice;
			}
					
			$bill->betrag = $billsum;
			$bill->steuersatz = $tax;
			$bill->steuer = $bill->betrag / 100 * $bill->steuersatz;
			//new values
			$bill->sollkonto = $request->sollkontodeb;
			$bill->habenkonto = $request->habenkontodeb;
			$bill->kostenstelle = $request->kostenstelledeb;
			$bill->waehrung = "EUR";
			$bill->save();
					
			//bei neu erzeugung der rechnung wird auch der DB Rechnungs zähler inkrementiert
			$runNumber->increment('value');
			
			// ZUGFeRD XML in PDF einbetten (alle Positionen berücksichtigen)
			$pdfPath = storage_path('app/invoices/' . $filename . '.pdf');
			if (file_exists($pdfPath)) {
				ZugferdService::embedZugferdInPdf($pdfPath, $bill, $member, $items, $tax);
			}
			
			return redirect('billing')->with('success',"Debitor-Rechnung ".$bill->rechnungszeichen." für ".$member->display_name." erfolgreich erstellt!");
			
		}
    }
	
    public function createKBill(Request $request){
		
		$member = new Member;
		$kredid = 0;
		$fullKredName = "";
		
		if($request->get('newkreditor')=='new'){
		    $member->mitgliedsstatus = MemberType::KREDITOR;
	        $member->strasse = $request->get('kredstrasse');
	        $member->ort = $request->get('kredort');
	        $member->plz = $request->get('kredplz');
            $member->bank = $request->get('kredbank');
            $member->iban = $request->get('krediban');
            $member->bic = $request->get('kredbic');
			$member->hrnummer = $request->get('kredhrnummer');
			$member->ustidnr = $request->get('kredustidnr');
			
	        if(Auth::user()){
				//mitgliedsnummer setzen
				$member->mitgliedsnummer = $request->kreditornummer;
				$member->status = 'e';				
				$member->approved = true;
				$member->eintritt = Carbon::now();
			}
			
			if($request->kredtype == 'firma'){
		        $member->firma = $request->get('kredfirma');
		        $member->kurzname = $request->get('kredkurzname');
				$fullKredName = $member->firma;
				
			}else{
		        $member->firma = null; // Privatperson als Kreditor: Name kommt aus der Person
				$member->save();
		        $member->kurzname = "KRP_".$member->id."_".$request->get('krednachname');
				
				$person = new Person;
				$person->type = 'e';
				$person->funktion = $request->get('kredfunktion');
	            $person->anrede = $request->get('kredanrede');
	            $person->titel = $request->get('kredtitel');			
				$person->vorname = $request->get('kredvorname');
	            $person->nachname = $request->get('krednachname');
	            $person->memberID = $member->id;
				$person->email = "not@vail.able";
				
				$fullKredName = $person->anrede." ".$person->titel." ".$person->vorname." ".$person->nachname;

	            $person->save();
			}
			
			$member->save();      
	        $kredid = $member->id;		
		}else{
			$kredid = $request->singlekreditor;
			$fullKredName = Member::with('persons')->find($kredid)->display_name;
		}
				
		$bill = new Bill;
		$bill->rechnungsdatumintern =  Carbon::parse($request->datepickerbeleg);
		$bill->faelligdatum =  Carbon::parse($request->datepickerfaellig);
		$bill->rechnungsdatum = Carbon::now()->format('Y-m-d');
		
		$bill->bezahlt = 0;
		
		$bill->rechnungszeichen = $request->kassenzeichenkredit;
		
		$bill->sollkonto = $request->sollkontokred;
		$bill->habenkonto = $request->habenkontokred;
		$bill->sachkonto = $request->sachkontokred;
		$bill->kostenstelle = $request->kostenstellekred;
		
		$bill->memberID = $kredid;
		
		//Kreditor Running Number vergeben
		$rn = RunningNumber::where("type",'=','kr')->where('year','=',Carbon::parse($request->datepickerbeleg)->year)->first();
		if(empty($rn)){
			$rn = new RunningNumber;
			$rn->type = 'kr';
			$rn->year = Carbon::parse($request->datepickerbeleg)->year;
			$rn->value = 1;
			$rn->save();
		}
		$bill->lfdNr = $rn->value;
		$bill->rechnungsnummer = $rn->value;
		$bill->rechnungstyp = 'd';
		$bill->waehrung = $request->waehrungkr;
		$bill->betrag = $request->bruttobetragkr;
		$bill->steuersatz = $request->steuerbetragkr;
		$bill->steuer = $bill->betrag / 100 * $bill->steuersatz;
		
		$bill->creator = Auth::user()->id;
		$bill->beitragsjahr = $rn->year = Carbon::parse($request->datepickerbeleg)->year;
		$bill->save();
		
		$rn->increment('value');
		
		return redirect('billing')->with('success',"Kreditor-Rechnung ".$bill->rechnungszeichen." von ".$fullKredName." erfolgreich erfasst!");
		
	}
	
    public function editBill($id){
		$bill = Bill::with(['items', 'stornoOf', 'storniertBy', 'auditLogs'])->findOrFail($id);
		$pdfVersions = [];
		if (!empty($bill->filePath)) {
			$base = pathinfo($bill->filePath, PATHINFO_FILENAME);
			foreach (Storage::disk('invoices')->files() as $file) {
				if (str_starts_with(basename($file), $base.'.v') || basename($file) === $bill->filePath) {
					$pdfVersions[] = basename($file);
				}
			}
			rsort($pdfVersions);
		}
		return view('pages.editBill',[
			'bill'=>$bill,
			'accounts'=>Account::all(),
			'pdfVersions'=>$pdfVersions ?? [],
		]);			
    }
	
    public function rebuildBill(Request $request){
		$bill = Bill::findOrFail($request->billid);

		if (!$bill->canBeEdited()) {
			return redirect('editBill/'.$bill->id)->with('error', 'Finalisierte oder stornierte Rechnungen dürfen nicht neu erzeugt werden. Bitte Stornorechnung verwenden.');
		}

		$archived = $this->archiveInvoicePdf($bill->filePath);
		
		$steuersatz = 0.0;
		$billdate = Carbon::now();
		if($request->newDate == "true"){
			$billdate = Carbon::parse($request->datepickerNewDate);
		}else{
			$billdate = $bill->rechnungsdatumintern;
		}
		
		if($request->newTax == "true"){
			$steuersatz = $request->steuer;
		}else{
			$steuersatz = $bill->steuersatz;
		}
		
		$request->request->add(['steuersatz' => $steuersatz]);
		$request->request->add(['billdate' => $billdate]);
		$request->request->add(['singledbill' => $bill->memberID]);

		BillAuditLog::record($bill->id, 'rebuilt', [
			'archived_pdf' => $archived,
			'new_date' => (string) $billdate,
			'steuersatz' => $steuersatz,
		]);
				
		if($bill->rechnungstyp == 'c'){
			self::createDBill($request);
			return redirect('editBill/'.$bill->id)->with('success',"Vorhandene Debitor-Rechnung ".$bill->rechnungszeichen." erfolgreich neu erzeugt!");
			
		}else{
			self::genBill($request->billid,$billdate,$steuersatz);
			return redirect('editBill/'.$bill->id)->with('success',"Vorhandene Beitragsrechnung ".$bill->rechnungszeichen." erfolgreich neu erzeugt!");
		}
		
    }
	
    public function uploadBill(Request $request){
		$bill = Bill::findOrFail($request->billid);
		if (!$bill->canBeEdited()) {
			return redirect('editBill/'.$bill->id)->with('error', 'Finalisierte oder stornierte Rechnungen dürfen nicht ersetzt werden.');
		}
		if(!empty($request->pdfupload)){
			$archived = $this->archiveInvoicePdf($bill->filePath);
			$request->file('pdfupload')->storeAs("./", $bill->filePath, 'invoices');
			BillAuditLog::record($bill->id, 'uploaded', ['archived_pdf' => $archived]);
			return redirect('editBill/'.$bill->id)->with('success',"Rechnung erfolgreich durch hochgeladenes PDF ersetzt (alte Version archiviert)!");
		}
		return redirect('editBill/'.$bill->id)->with('error',"Sie müssen eine Datei auswählen zum Hochladen!");
    }
	
    public function delBill($id){
		$bill = Bill::findOrFail($id);

		// Ausgangsrechnungen und Stornos: kein Hard-Delete (GoBD)
		if (in_array($bill->rechnungstyp, ['a', 'b', 'c', 's'], true)) {
			return redirect('editBill/'.$bill->id)->with('error', 'Ausgangsrechnungen dürfen nicht gelöscht werden. Bitte eine Stornorechnung erstellen.');
		}

		// Kreditor-Belege: Soft-Delete
		$ref = $bill->rechnungszeichen;
		BillAuditLog::record($bill->id, 'soft_deleted', ['rechnungszeichen' => $ref]);
		$bill->delete();
		return redirect('billing')->with('success',"Kreditor-Rechnung ".$ref." wurde archiviert (Soft-Delete).");
    }

	public function openItems(Request $request)
	{
		$sort = $request->input('sort', 'faelligdatum');
		$dir = $request->input('dir', 'asc') === 'desc' ? 'desc' : 'asc';
		$filterOverdue = $request->input('overdue'); // all|yes|no
		$filterMahnstufe = $request->input('mahnstufe'); // ''|0|1|2|3
		$filterYear = $request->input('year', 'all'); // all|YYYY
		$q = trim((string) $request->input('q', ''));

		$availableYears = Bill::query()
			->openItems()
			->whereNotNull('beitragsjahr')
			->distinct()
			->orderByDesc('beitragsjahr')
			->pluck('beitragsjahr')
			->map(fn ($y) => (int) $y)
			->filter(fn ($y) => $y > 0)
			->values();

		if ($filterYear !== 'all' && $filterYear !== '' && $filterYear !== null) {
			$filterYear = (string) (int) $filterYear;
		} else {
			$filterYear = 'all';
		}

		$billsQuery = Bill::with('payMember')->openItems();
		if ($filterYear !== 'all') {
			$billsQuery->where('beitragsjahr', (int) $filterYear);
		}
		$bills = $billsQuery->get();

		if ($q !== '') {
			$needle = mb_strtolower($q);
			$bills = $bills->filter(function ($bill) use ($needle) {
				$member = $bill->payMember;
				$hay = mb_strtolower(implode(' ', [
					$bill->rechnungszeichen,
					$member->display_name ?? '',
					$member->kurzname ?? '',
					$member->mitgliedsnummer ?? '',
				]));
				return str_contains($hay, $needle);
			});
		}

		if ($filterOverdue === 'yes') {
			$bills = $bills->filter(fn ($bill) => $bill->isOverdue());
		} elseif ($filterOverdue === 'no') {
			$bills = $bills->filter(fn ($bill) => !$bill->isOverdue());
		}

		if ($filterMahnstufe !== null && $filterMahnstufe !== '') {
			$stufe = (int) $filterMahnstufe;
			$bills = $bills->filter(fn ($bill) => (int) $bill->mahnstufe === $stufe);
		}

		$bills = $bills->sortBy(function ($bill) use ($sort) {
			return match ($sort) {
				'rechnungszeichen' => $bill->rechnungszeichen ?? '',
				'member' => optional($bill->payMember)->display_name
					?: optional($bill->payMember)->kurzname
					?: '',
				'betrag' => $bill->bruttoBetrag(),
				'mahnstufe' => (int) $bill->mahnstufe,
				'tage' => $bill->daysOverdue(),
				default => $bill->faelligdatum ?? '9999-99-99',
			};
		}, SORT_REGULAR, $dir === 'desc')->values();

		$sumOffen = $bills->sum(fn ($bill) => $bill->bruttoBetrag());
		$countOverdue = $bills->filter(fn ($bill) => $bill->isOverdue())->count();

		return view('pages.openItems', [
			'bills' => $bills,
			'sumOffen' => $sumOffen,
			'countOverdue' => $countOverdue,
			'sort' => $sort,
			'dir' => $dir,
			'filterOverdue' => $filterOverdue,
			'filterMahnstufe' => $filterMahnstufe,
			'filterYear' => $filterYear,
			'availableYears' => $availableYears,
			'q' => $q,
		]);
	}

	public function batchOpenItems(Request $request)
	{
		$request->validate([
			'ids' => ['required', 'array', 'min:1'],
			'ids.*' => ['integer'],
			'action' => ['required', 'in:mark_paid,send_reminder,send_pre_due'],
			'stufe' => ['nullable', 'integer', 'in:1,2,3'],
		]);

		if (in_array($request->input('action'), ['send_reminder', 'send_pre_due'], true) && MailReportSettings::testModeEnabled()) {
			return redirect()->back()->with('error', 'E-Mail-Testmodus aktiv: Erinnerungen werden nicht versendet.');
		}

		$ids = $request->input('ids');
		$action = $request->input('action');
		$ok = 0;
		$fail = 0;

		if ($action === 'send_pre_due') {
			$bills = Bill::with('payMember.persons')->whereIn('id', $ids)->get();
			$result = app(PreDueReminderService::class)->sendForBills(
				$bills,
				fn ($member) => $this->resolveBillingContact($member),
				fn ($member, $contact) => $this->resolveContactDisplayName($member, $contact)
			);
			$msg = $result['sent'].' Vorfälligkeits-Erinnerung(en) versendet.';
			if ($result['skipped'] > 0) {
				$msg .= ' '.$result['skipped'].' übersprungen.';
			}
			$level = $result['sent'] > 0 ? 'success' : 'error';
			if (!empty($result['errors']) && !$result['sent']) {
				$msg = implode(' ', array_slice($result['errors'], 0, 3));
			}

			return redirect()->back()->with($level, $msg);
		}

		foreach ($ids as $id) {
			$bill = Bill::with('payMember.persons')->find($id);
			if (empty($bill) || $bill->bezahlt) {
				$fail++;
				continue;
			}

			try {
				if ($action === 'mark_paid') {
					$bill->bezahlt = true;
					$bill->bezahlt_am = now()->format('Y-m-d');
					$bill->save();
					BillAuditLog::record($bill->id, 'marked_paid', ['batch' => true]);
					$ok++;
					continue;
				}

				$stufe = (int) ($request->input('stufe') ?: $bill->suggestedMahnstufe() ?: 1);
				$member = $bill->payMember;
				if (empty($member)) {
					$fail++;
					continue;
				}
				$contact = $this->resolveBillingContact($member);
				if (empty($contact) || empty($contact->email)) {
					$fail++;
					continue;
				}

				$subjectTemplate = Setting::where('attribut', "mahnung_stufe{$stufe}_betreff")->first();
				$textTemplate = Setting::where('attribut', "mahnung_stufe{$stufe}_text")->first();
				if (empty($subjectTemplate) || empty($textTemplate)) {
					$fail++;
					continue;
				}

				$placeholders = [
					'{{name}}' => $this->resolveContactDisplayName($member, $contact),
					'{{rechnungsnummer}}' => (string) $bill->rechnungszeichen,
					'{{rechnungsdatum}}' => Carbon::parse($bill->rechnungsdatumintern)->format('d.m.Y'),
					'{{faelligdatum}}' => Carbon::parse($bill->faelligdatum)->format('d.m.Y'),
					'{{betrag}}' => number_format($bill->bruttoBetrag(), 2, ',', '.').' €',
					'{{tage_ueberfaellig}}' => (string) $bill->daysOverdue(),
				];
				$subject = strtr($subjectTemplate->wert, $placeholders);
				$escapedPlaceholders = array_map(fn ($value) => e($value), $placeholders);
				$body = strtr(nl2br(e($textTemplate->wert)), $escapedPlaceholders);
				$files = [];
				if (!empty($bill->filePath) && Storage::disk('invoices')->exists($bill->filePath)) {
					$files[] = 'invoices/'.$bill->filePath;
				}
				Mail::to($contact->email)->send(new Newsletter($body, $subject, $files));
				$bill->mahnstufe = $stufe;
				$bill->letzte_mahnung_am = now()->format('Y-m-d');
				$bill->save();
				BillAuditLog::record($bill->id, 'reminder_sent', [
					'stufe' => $stufe,
					'batch' => true,
					'recipient' => $contact->email,
				]);
				$ok++;
			} catch (\Throwable $e) {
				$fail++;
			}
		}

		$msg = $action === 'mark_paid'
			? "$ok Rechnung(en) als bezahlt markiert."
			: "$ok Mahnung(en) versendet.";
		if ($fail > 0) {
			$msg .= " $fail übersprungen/fehlgeschlagen.";
		}

		return redirect()->back()->with($fail && !$ok ? 'error' : 'success', $msg);
	}

	public function markBillPaid(Request $request, $id)
	{
		$bill = Bill::findOrFail($id);
		$paid = $request->boolean('paid', true);

		$bill->bezahlt = $paid;
		$bill->bezahlt_am = $paid ? now()->format('Y-m-d') : null;
		$bill->save();

		BillAuditLog::record($bill->id, $paid ? 'marked_paid' : 'marked_unpaid');

		$message = $paid
			? "Rechnung ".$bill->rechnungszeichen." als bezahlt markiert."
			: "Rechnung ".$bill->rechnungszeichen." als unbezahlt markiert.";

		return redirect()->back()->with('success', $message);
	}

	/**
	 * Ermittelt den Empfänger für Mahnungen analog zur Logik bei der Rechnungserstellung.
	 */
	protected function resolveBillingContact(Member $member): ?Person
	{
		return $member->billingContact();
	}

	protected function resolveContactDisplayName(Member $member, ?Person $contact): string
	{
		return $member->display_name ?: (string) ($member->kurzname ?? '');
	}

	public function sendReminder(Request $request, $id)
	{
		if (MailReportSettings::testModeEnabled()) {
			return redirect()->back()->with('error', 'E-Mail-Testmodus aktiv: Mahnungen werden nicht versendet.');
		}

		$request->validate(['stufe' => ['required', 'integer', 'in:1,2,3']]);

		$bill = Bill::with('payMember.persons')->findOrFail($id);
		$member = $bill->payMember;

		if (empty($member)) {
			return redirect('editBill/'.$bill->id)->with('error', 'Mitglied/Debitor zur Rechnung nicht gefunden.');
		}

		$contact = $this->resolveBillingContact($member);
		if (empty($contact) || empty($contact->email)) {
			return redirect()->back()->with('error', 'Kein Kontakt mit E-Mail-Adresse für dieses Mitglied gefunden.');
		}

		$stufe = (int) $request->stufe;
		$subjectTemplate = Setting::where('attribut', "mahnung_stufe{$stufe}_betreff")->first();
		$textTemplate = Setting::where('attribut', "mahnung_stufe{$stufe}_text")->first();

		if (empty($subjectTemplate) || empty($textTemplate)) {
			return redirect()->back()->with('error', 'Mahntext-Vorlage nicht gefunden. Bitte in den Rechnungseinstellungen prüfen.');
		}

		$placeholders = [
			'{{name}}' => $this->resolveContactDisplayName($member, $contact),
			'{{rechnungsnummer}}' => (string) $bill->rechnungszeichen,
			'{{rechnungsdatum}}' => Carbon::parse($bill->rechnungsdatumintern)->format('d.m.Y'),
			'{{faelligdatum}}' => Carbon::parse($bill->faelligdatum)->format('d.m.Y'),
			'{{betrag}}' => number_format($bill->bruttoBetrag(), 2, ',', '.').' €',
			'{{tage_ueberfaellig}}' => (string) $bill->daysOverdue(),
		];

		$subject = strtr($subjectTemplate->wert, $placeholders);

		$escapedPlaceholders = array_map(fn ($value) => e($value), $placeholders);
		$body = strtr(nl2br(e($textTemplate->wert)), $escapedPlaceholders);

		$files = [];
		if (!empty($bill->filePath) && Storage::disk('invoices')->exists($bill->filePath)) {
			$files[] = 'invoices/'.$bill->filePath;
		}

		Mail::to($contact->email)->send(new Newsletter($body, $subject, $files));

		$bill->mahnstufe = $stufe;
		$bill->letzte_mahnung_am = now()->format('Y-m-d');
		$bill->save();

		BillAuditLog::record($bill->id, 'reminder_sent', [
			'stufe' => $stufe,
			'stufe_label' => Bill::mahnstufeLabel($stufe),
			'recipient' => $contact->email,
		]);

		return redirect()->back()->with('success', Bill::mahnstufeLabel($stufe).' erfolgreich an '.$contact->email.' für Rechnung '.$bill->rechnungszeichen.' versendet.');
	}

	/**
	 * Zahlungserinnerung vor Fälligkeit (ohne Mahnstufe).
	 */
	public function sendPreDueReminder(Request $request, $id, PreDueReminderService $service)
	{
		$bill = Bill::with('payMember.persons')->findOrFail($id);
		$result = $service->sendForBills(
			[$bill],
			fn ($member) => $this->resolveBillingContact($member),
			fn ($member, $contact) => $this->resolveContactDisplayName($member, $contact)
		);

		if ($result['sent'] > 0) {
			return redirect()->back()->with('success', 'Vorfälligkeits-Erinnerung für '.$bill->rechnungszeichen.' versendet.');
		}

		$err = $result['errors'][0] ?? 'Erinnerung konnte nicht versendet werden.';

		return redirect()->back()->with('error', $err);
	}

	/**
	 * Alle aktuell fälligen Vorab-Erinnerungen im Fenster versenden.
	 */
	public function sendPreDueRemindersBatch(PreDueReminderService $service)
	{
		$candidates = $service->candidates();
		$result = $service->sendForBills(
			$candidates,
			fn ($member) => $this->resolveBillingContact($member),
			fn ($member, $contact) => $this->resolveContactDisplayName($member, $contact)
		);

		$msg = $result['sent'].' von '.$candidates->count().' Vorfälligkeits-Erinnerung(en) versendet.';
		if ($result['skipped'] > 0) {
			$msg .= ' '.$result['skipped'].' übersprungen.';
		}

		return redirect()->back()->with($result['sent'] > 0 || $candidates->isEmpty() ? 'success' : 'error', $msg);
	}

	public function stornoBill($id)
	{
		$original = Bill::with('items', 'payMember')->findOrFail($id);

		if (!$original->canBeStornoed()) {
			return redirect('editBill/'.$original->id)->with('error', 'Für diese Rechnung kann keine Stornorechnung erstellt werden.');
		}

		$member = $original->payMember;
		if (empty($member)) {
			return redirect('editBill/'.$original->id)->with('error', 'Mitglied/Debitor zur Rechnung nicht gefunden.');
		}

		$year = $original->beitragsjahr ?: Carbon::parse($original->rechnungsdatumintern)->year;
		$rnType = in_array($original->rechnungstyp, ['a', 'b'], true) ? 'mb' : 'db';
		$runNumber = RunningNumber::where('type', $rnType)->where('year', $year)->first();
		if (empty($runNumber)) {
			$runNumber = new RunningNumber;
			$runNumber->type = $rnType;
			$runNumber->year = $year;
			$runNumber->value = 1;
			$runNumber->save();
		}
		$serialNumber = $runNumber->value;

		$tax = (float) ($original->steuersatz ?? 0);
		$paydate = Carbon::now();
		$originalDate = Carbon::parse($original->rechnungsdatumintern)->format('d.m.Y');
		$stornoNote = 'Stornorechnung zu Rechnung Nr. '.$original->rechnungszeichen.' vom '.$originalDate;

		$items = [];
		$stornoNet = 0.0;
		if ($original->items->count() > 0) {
			foreach ($original->items as $oldItem) {
				$unit = -1 * abs((float) $oldItem->itemPrice);
				$qty = (float) $oldItem->itemAmount;
				$stornoNet += $unit * $qty;
				$items[] = (new InvoiceItem())
					->title($oldItem->itemName.' (Storno)')
					->pricePerUnit($unit)
					->quantity($qty);
			}
		} else {
			// Keine Positionen: Storno = Negativbetrag der Originalrechnung
			$stornoNet = -1 * abs((float) $original->betrag);
			$items[] = (new InvoiceItem())
				->title($stornoNote)
				->pricePerUnit($stornoNet)
				->quantity(1);
		}

		$buyer_name = $member->display_name;
		$buyer_street = $member->strasse;
		$buyer_code = $member->plz.' '.$member->ort;
		$buyer_mail = optional($member->persons()->where('type', 'b')->first())->email
			?? optional($member->persons()->where('type', 'f')->first())->email
			?? \App\Setting::value('club_email', 'kontakt@example.org');
		$recv_line1 = $buyer_name;
		$recv_line2 = '';
		$recv_line3 = $buyer_street;
		$recv_line4 = $buyer_code;
		$recv_line5 = '';
		$recv_line6 = '';
		if ($member->persons()->where('type', 'b')->first() != null) {
			$buyertest = $member->persons()->where('type', 'b')->first();
			if (!empty($buyertest->extFirma)) {
				$buyer_name = $buyertest->extFirma;
			}
			$billreceiver = trim($buyertest->anrede.' '.$buyertest->titel.' '.$buyertest->vorname.' '.$buyertest->nachname);
			$buyer_street = $buyertest->strasse;
			$buyer_code = $buyertest->plz.' '.$buyertest->ort;
			$buyer_mail = $buyertest->email;
			$recv_line1 = $buyer_name;
			$recv_line2 = $buyertest->kostenstelle;
			$recv_line3 = $billreceiver;
			$recv_line4 = $buyer_street;
			$recv_line5 = $buyer_code;
		}

		$customer = new Buyer([
			'name' => $buyer_name,
			'address' => $buyer_street,
			'code' => $buyer_code,
			'vat' => $member->ustidnr,
			'custom_fields' => [
				'email' => $buyer_mail,
				'bearbeiter' => Auth::user()->name,
				'debitnummer' => $member->mitgliedsnummer,
				'kennung' => '',
				'kennungstyp' => '',
				'billreceiver' => '',
				'kostenstelle' => '',
				'recv_line1' => $recv_line1,
				'recv_line2' => $recv_line2,
				'recv_line3' => $recv_line3,
				'recv_line4' => $recv_line4,
				'recv_line5' => $recv_line5,
				'recv_line6' => $recv_line6,
			],
		]);

		$prefix = $rnType === 'mb' ? 'MB' : 'DB';
		$filename = 'ST_'.$prefix.'_'.$year.'_'.$member->kurzname.'_'.$serialNumber;

		$club = new Party([
			'name' => Setting::where('attribut', 'club_name')->first()->wert,
			'phone' => Setting::where('attribut', 'club_phone')->first()->wert,
			'fax' => Setting::where('attribut', 'club_fax')->first()->wert,
			'email' => Setting::where('attribut', 'club_email')->first()->wert,
			'address' => Setting::where('attribut', 'club_address')->first()->wert,
			'code' => Setting::where('attribut', 'club_code')->first()->wert,
			'custom_fields' => [
				'website' => Setting::where('attribut', 'club_website')->first()->wert,
				'vorstand1' => Setting::where('attribut', 'club_vorstand1')->first()->wert,
				'vorstand2' => Setting::where('attribut', 'club_vorstand2')->first()->wert,
				'vorstand3' => Setting::where('attribut', 'club_vorstand3')->first()->wert,
				'vorstand4' => Setting::where('attribut', 'club_vorstand4')->first()->wert,
				'vorstand5' => Setting::where('attribut', 'club_vorstand5')->first()->wert,
				'gericht' => Setting::where('attribut', 'club_gericht')->first()->wert,
				'steuernr' => Setting::where('attribut', 'club_steuernr')->first()->wert,
				'ustid' => Setting::where('attribut', 'club_ustid')->first()->wert,
				'bank' => Setting::where('attribut', 'club_bank')->first()->wert,
				'iban' => Setting::where('attribut', 'club_iban')->first()->wert,
				'bic' => Setting::where('attribut', 'club_bic')->first()->wert,
				'note' => $stornoNote,
				'serial' => $filename,
				'paydate' => $paydate->format('d.m.Y'),
				'frist' => $paydate->copy()->addDays(14)->format('d.m.Y'),
			],
		]);

		$invoice = Invoice::make()
			->template('verein')
			->logo(\App\Support\Branding::logoPath())
			->series(\App\Support\Branding::invoiceSeries())
			->serialNumberFormat('{SERIES}_{SEQUENCE}')
			->buyer($customer)
			->seller($club)
			->taxRate($tax)
			->name('Stornorechnung');

		foreach ($items as $newItem) {
			$invoice->addItem($newItem);
		}

		$invoice->filename($filename)->save('invoices');

		$storno = new Bill;
		$storno->rechnungsdatum = Carbon::now()->format('Y-m-d');
		$storno->beitragsjahr = $year;
		$storno->bezahlt = false;
		$storno->rechnungstyp = 's';
		$storno->memberID = $member->id;
		$storno->creator = Auth::user()->id;
		$storno->filePath = $filename.'.pdf';
		$storno->rechnungsnummer = $serialNumber;
		$storno->rechnungszeichen = $filename;
		$storno->rechnungsdatumintern = $paydate->format('Y-m-d');
		$storno->faelligdatum = $paydate->copy()->addDays(14)->format('Y-m-d');
		$storno->lfdNr = $serialNumber;
		$storno->storno_of = $original->id;
		$storno->final = 1;
		$storno->waehrung = $original->waehrung ?: 'EUR';
		$storno->steuersatz = $tax;
		$storno->save();

		$billsum = 0;
		foreach ($items as $newItem) {
			$billitem = new BillItem;
			$billitem->bill_id = $storno->id;
			$billitem->itemName = $newItem->title;
			$billitem->itemAmount = $newItem->quantity;
			$billitem->itemPrice = $newItem->price_per_unit;
			$billitem->save();
			$billsum += (float) $billitem->itemAmount * (float) $billitem->itemPrice;
		}

		// Storno immer als Negativbetrag speichern (auch wenn Positionssumme aus PDF-Lib abweicht)
		if ($billsum > 0) {
			$billsum = -abs($billsum);
		} elseif ($billsum == 0.0 && $stornoNet != 0.0) {
			$billsum = $stornoNet;
		}

		$storno->betrag = $billsum;
		$storno->steuer = $storno->betrag / 100 * $tax;
		$storno->sollkonto = $original->sollkonto;
		$storno->habenkonto = $original->habenkonto;
		$storno->sachkonto = $original->sachkonto;
		$storno->kostenstelle = $original->kostenstelle;
		$storno->save();

		$original->storniert_by = $storno->id;
		$original->final = 1;
		$original->save();

		$runNumber->increment('value');

		$pdfPath = storage_path('app/invoices/'.$filename.'.pdf');
		if (file_exists($pdfPath)) {
			ZugferdService::embedZugferdInPdf($pdfPath, $storno, $member, $items, $tax);
		}

		BillAuditLog::record($original->id, 'storno', [
			'storno_bill_id' => $storno->id,
			'storno_zeichen' => $storno->rechnungszeichen,
		]);
		BillAuditLog::record($storno->id, 'created', [
			'storno_of' => $original->id,
			'original_zeichen' => $original->rechnungszeichen,
		]);

		return redirect('editBill/'.$storno->id)->with('success', 'Stornorechnung '.$storno->rechnungszeichen.' zu '.$original->rechnungszeichen.' erfolgreich erstellt.');
	}
	
	public function printStickers(Request $request){
		$club_name = Setting::where('attribut','club_name')->first()->wert;
		$club_address = Setting::where('attribut','club_address')->first()->wert;
		$club_code = Setting::where('attribut','club_code')->first()->wert;
		$selectedMembers = array();
		
        if($request['selOrAllSticker']=="sel"){
	        $input = $request;
			$data = $input['singlesticker'];
			foreach($data as $mid){
				array_push($selectedMembers, Member::find($mid));
			}
		}else{
			$selectedMembers = Member::where('status','d')->get();
		}
		
		$logo_only = false;
		if($request->get('StickerOnly')=="logo"){
			$logo_only = true;
		}
		
		$billaddress = 'f';
		if($request->get('rechnungSticker')=="rechnung"){
			$billaddress = 'b';
		}
		
		if($request->labeltype == "special"){
			$pdf = PDF::loadView('labels', ['members'=> $selectedMembers,'club_name'=>$club_name, 'club_address'=>$club_address,'club_code'=>$club_code,'logo_only'=>$logo_only, 'rtype'=>$billaddress])->setPaper('a4', 'portrait');
			return $pdf->stream("Adressaufkleber.pdf");
			/* print as html for debugging structure
			 *
			return view('labels', ['members'=> $selectedMembers,'club_name'=>$club_name, 'club_address'=>$club_address,'club_code'=>$club_code,'logo_only'=>$logo_only, 'rtype'=>$billaddress]);*/
		}

		if($request->labeltype == "universal"){
			$pdf = PDF::loadView('labels_universal', ['members'=>$selectedMembers,'club_name'=>$club_name, 'club_address'=>$club_address,'club_code'=>$club_code,'logo_only'=>$logo_only, 'rtype'=>$billaddress])->setPaper('a4', 'portrait');
			return $pdf->stream("Adressaufkleber.pdf");
		}
	}
	
	public function loadBill($fileName)
    {
        $path = storage_path('app/invoices/'.$fileName);
		if (!is_file($path)) {
			abort(404, 'Rechnung nicht gefunden.');
		}

        return response()->file($path, [
			'Content-Type' => 'application/pdf',
			'Content-Disposition' => 'inline; filename="'.basename($fileName).'"',
		]);
    }

	public function editBillSettings()
    {
		return view('pages.editBillSettings',[
			'settings'=>Setting::all(),
		]);	
    }
	
	public function editRNumbers()
    {
		return view('pages.editRunningNumbers',['runNumbers' => RunningNumber::All()]);	
    }
	
	public function doEditRNumbers(Request $request){
		$rn = RunningNumber::where('year','=',$request->year)->where('type','=',$request->toggleBillType)->first();
		$rn->value = $request->newNumber;
		$rn->save();
		if($request->selBillType == 'db'){
			return redirect('billing')->with('success',"Laufende Nummer erfolgreich geändert für Debitoren-Rechnungen ".$request->year);
		}elseif($request->selBillType == 'mb'){
			return redirect('billing')->with('success',"Laufende Nummer erfolgreich geändert für Beitrags-Rechnungen ".$request->year);
		}else{
			return redirect('billing')->with('success',"Laufende Nummer erfolgreich geändert für Kreditor-Rechnungen ".$request->year);
		}
	}
	
	public function editAccounts()
    {
		return view('pages.editAccounts',['accounts'=>Account::all()]);	
    }

	public function doEditAccounts(Request $request)
	{
		$action = $request->input('action', 'create');

		if ($action === 'delete') {
			$account = Account::findOrFail($request->id);
			$account->delete();
			return redirect('editAccounts')->with('success', 'Konto erfolgreich gelöscht!');
		}

		$rules = [
			'accountNumber' => ['required', 'integer'],
			'accountName' => ['required', 'string', 'max:255'],
			'accountType' => ['required', 'integer', 'in:1,2,3,4,5,6'],
		];

		if ($action === 'update') {
			$rules['id'] = ['required', 'exists:accounts,id'];
			$request->validate($rules);
			$account = Account::findOrFail($request->id);
			$account->accountNumber = $request->accountNumber;
			$account->accountName = $request->accountName;
			$account->accountType = $request->accountType;
			$account->save();
			return redirect('editAccounts')->with('success', 'Konto erfolgreich gespeichert!');
		}

		$request->validate($rules);
		$account = new Account;
		$account->accountNumber = $request->accountNumber;
		$account->accountName = $request->accountName;
		$account->accountType = $request->accountType;
		$account->save();
		return redirect('editAccounts')->with('success', 'Konto erfolgreich angelegt!');
	}

	public function genBill($id,$billdate,$steuer){
		//normalerweise ganzjährige Rechnung
		$from_quarter = 1;
		$to_quarter = 4;
		
		$bill = Bill::find($id);
		$billperiod = $bill->beitragsjahr;
		
        //working on a selection/single
        $member = Member::find($bill->payMember->id);
		
		// Keine Rechnungen für nicht beitragspflichtige Mitgliedsarten (z. B. Ehrenmitglieder, Kooperationspartner)
		$type = MemberType::findByCode($member->mitgliedsstatus);
		if (empty($type) || !$type->billable || $type->is_system) {
			return;
		}
		$buyer_mail = "test@example.com";
		$kennung = "";
		$kennungstyp = "";
		$buyer_name = "";
		$buyer_street = "";
		$buyer_code = "";
		
		$recv_line1 = "";
		$recv_line2 = "";
		$recv_line3 = "";
		$recv_line4 = "";
		$recv_line5 = "";
		$recv_line6 = "";

		// Leistungszeitraum/Beitrag: Kündigung, Eintritt und anteiliger Beitrag je Mitgliedsart
		$calc = (new MembershipFeeCalculator())->calculate($member, $type, (float) $type->annual_fee, (int) $billperiod);
		$from_quarter = $calc['from_quarter'];
		$to_quarter = $calc['to_quarter'];
		$paydate = $calc['pay_date'];
		
		//default is empty billreceiver line
		$billreceiver = "";
		$kostenstelle = "";

		// Personen-Mitglieder ohne abweichenden Rechnungskontakt: Rechnung direkt an die Person
		if($member->isPerson() && $member->persons()->where('type','b')->first() == null){
			$PMperson = $member->mainPerson();
			$buyer_mail = $PMperson->email;
			$buyer_name = $PMperson->anrede." ".$PMperson->titel." ".$PMperson->vorname." ".$PMperson->nachname;
			$buyer_street = $member->strasse;
			$buyer_code = $member->plz." ".$member->ort;
			$recv_line1 = $buyer_name;
			$recv_line3 = $buyer_street;
			$recv_line4 = $buyer_code;
		}else{
			if($member->persons()->where('type','b')->first() != null){
				$buyertest = $member->persons()->where('type','b')->first();
				
				if($buyertest->einvoice_set == true){
					//E-INVOICE
					$recv_line1 = $buyertest->einvoice1;
					$recv_line2 = $buyertest->einvoice2;
					$recv_line3 = $buyertest->einvoice3;
					$recv_line4 = $buyertest->einvoice4;
					$recv_line5 = $buyertest->einvoice5;
					$recv_line6 = $buyertest->einvoice6;
				}else{
					//ANALOG
					$buyertest = $member->persons()->where('type','b')->first();
					if(!empty($buyertest->extFirma)){
						$buyer_name = $buyertest->extFirma;
					}else{
						$buyer_name = $member->display_name;
					}
					$kostenstelle = $buyertest->kostenstelle;
					$billreceiver = $buyertest->anrede." ".$buyertest->titel." ".$buyertest->vorname." ".$buyertest->nachname;
					$buyer_street = $buyertest->strasse;
					$buyer_code = $buyertest->plz." ".$buyertest->ort;
					$buyer_mail = $buyertest->email;
					$kennung = $buyertest->rechnungskennung;
					$kennungstyp = $buyertest->kennungstyp;
					
					$recv_line1 = $buyer_name;
					$recv_line2 = $kostenstelle;
					$recv_line3 = $billreceiver;
					$recv_line4 = $buyer_street;
					$recv_line5 = $buyer_code;

				}
				
			}else{
				$buyertest = $member->persons()->where('type','f')->first();
				$buyer_mail = $buyertest->email;
				$buyer_name = $member->display_name;
				$buyer_street = $member->strasse;
				$buyer_code = $member->plz." ".$member->ort;
				
				$recv_line1 = $buyer_name;
				$recv_line3 = $buyer_street;
				$recv_line4 = $buyer_code;
			}
		}

        $customer = new Buyer([
            'name'          => $buyer_name ,
            'address'       => $buyer_street,
			'code'			=> $buyer_code,
			'vat'			=> $member->ustidnr,
            'custom_fields' => [
                'email' => $buyer_mail,
				'bearbeiter' => Auth::user()->name,
				'mitgliedsnummer' => $member->mitgliedsnummer,
				'kennung' => $kennung,
				'kennungstyp' => $kennungstyp,
				'billreceiver' => $billreceiver,
				'kostenstelle' => $kostenstelle,
				'recv_line1' => $recv_line1,
				'recv_line2' => $recv_line2,
				'recv_line3' => $recv_line3,
				'recv_line4' => $recv_line4,
				'recv_line5' => $recv_line5,
				'recv_line6' => $recv_line6
            ],
        ]);

        $membership = (new MembershipFeeCalculator())->membershipLabel($type);

        $startDate = $calc['start_date'];
        $endDate = $calc['end_date'];
        $totalFee = $calc['total'];
        
        $item = (new InvoiceItem())->title($membership." (Leistungszeitraum ".$startDate->format('d.m.Y')." - ".$endDate->format('d.m.Y').")")->pricePerUnit($totalFee);

		//create Runningnumber entry for first bill for new year
		
		
		$runNumber = $bill->rechnungsnummer;

        $club = new Party([
            'name'          => Setting::where('attribut', 'club_name')->first()->wert,
            'phone'         => Setting::where('attribut', 'club_phone')->first()->wert,
			'fax'			=> Setting::where('attribut', 'club_fax')->first()->wert,
			'email'			=> Setting::where('attribut', 'club_email')->first()->wert,
            'address'       => Setting::where('attribut', 'club_address')->first()->wert,
			'code'			=> Setting::where('attribut', 'club_code')->first()->wert,
            'custom_fields' => [
				'website'	  => Setting::where('attribut', 'club_website')->first()->wert,
				'vorstand1' => Setting::where('attribut', 'club_vorstand1')->first()->wert,
				'vorstand2' => Setting::where('attribut', 'club_vorstand2')->first()->wert,
				'vorstand3' => Setting::where('attribut', 'club_vorstand3')->first()->wert,
				'vorstand4' => Setting::where('attribut', 'club_vorstand4')->first()->wert,
				'vorstand5' => Setting::where('attribut', 'club_vorstand5')->first()->wert,
				'gericht'	=> Setting::where('attribut', 'club_gericht')->first()->wert,
				'steuernr'	=> Setting::where('attribut', 'club_steuernr')->first()->wert,
				'ustid'		=> Setting::where('attribut', 'club_ustid')->first()->wert,
				'bank'		=> Setting::where('attribut', 'club_bank')->first()->wert,
				'iban'		=> Setting::where('attribut', 'club_iban')->first()->wert,
				'bic'		=> Setting::where('attribut', 'club_bic')->first()->wert,
                'note'      => Setting::where('attribut', 'bill_note')->first()->wert,
				'serial'	=> $billperiod."_MB_".$member->kurzname."_".$runNumber,
				'paydate'	=> Carbon::parse($billdate)->format('d.m.Y'),
				'frist'		=> Carbon::parse($billdate)->addDays(14)->format('d.m.Y')
            ]
        ]);

        $invoice = Invoice::make()
			->template("verein")
			->logo(\App\Support\Branding::logoPath())
			->series(\App\Support\Branding::invoiceSeries())
            ->serialNumberFormat('{SERIES}_{SEQUENCE}')
            ->buyer($customer)
            ->seller($club)
            ->taxRate($steuer)
            ->addItem($item);

        $filename = "MB_".$billperiod."_".$member->kurzname."_".$runNumber;
		$invoice->filename($filename)->save('invoices');

		$rechnungstyp = 'a';
		if($to_quarter != 4 or $from_quarter != 1){
			$rechnungstyp = 'b';
		}

		$concBill = Bill::whereIn('rechnungstyp', ['a', 'b'])->where('beitragsjahr',$billperiod)->where('memberID', $member->id)->first();
		
		if($concBill!=null){
			$frist_date = Carbon::parse($billdate)->addDays(14)->format('Y-m-d');
			$concBill->faelligdatum = $frist_date;
			$concBill->rechnungsdatum = Carbon::now()->format('Y-m-d');
			$concBill->rechnungsdatumintern = $billdate;
			$concBill->bezahlt = false;
			$concBill->rechnungstyp = $rechnungstyp;
			$concBill->filePath = $filename.".pdf";
			$concBill->creator = Auth::user()->id;
			$concBill->rechnungszeichen = $filename;
			$concBill->betrag = $type->annual_fee;
			$concBill->steuersatz = $steuer;
			$concBill->steuer = $type->annual_fee / 100 * $steuer;
			$concBill->waehrung = "EUR";
			$concBill->save();
			
			// ZUGFeRD XML in PDF einbetten
			$pdfPath = storage_path('app/invoices/' . $filename . '.pdf');
			if (file_exists($pdfPath)) {
				ZugferdService::embedZugferdInPdf($pdfPath, $concBill, $member, [$item], $steuer);
			}
		}
		
	}

}
