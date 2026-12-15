<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use App\RunningNumber;
use Carbon\Carbon;
use App\Bill;
use App\ContributionChange;
use App\Member;
use App\Setting;
use App\MemberType;
use App\Services\MembershipFeeCalculator;

use App\Events\TaskUpdated;
use App\Services\ZugferdService;
use App\Support\JobProgress;

use LaravelDaily\Invoices\Invoice;
use LaravelDaily\Invoices\Classes\Buyer;
use LaravelDaily\Invoices\Classes\InvoiceItem;
use LaravelDaily\Invoices\Classes\Party;

class generateBills implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	public const PROGRESS_KEY = 'bill_generation';

	private $selmembers;
	private $billperiod;
	private $user;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($billperiod,$selmembers,$user)
    {
        $this->selmembers = $selmembers;
		$this->user = $user;
		$this->billperiod = $billperiod;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
		$calculator = new MembershipFeeCalculator();

		$count = 0;
		//only selected invoices
		$user = $this->user;
		$data = null;
		$billperiod = $this->billperiod;
		$selmembers = $this->selmembers;
        if($selmembers != "allMembers"){
			$data = $selmembers;
        }else{
            //invoices for all active members and the ones who quit in this billperiod
			$allQuits = Member::select('id')->whereDate('kuendigung', '>=', Carbon::createFromDate($billperiod, 1, 1))->pluck('id')->toArray();
			$allActive = Member::select('id')->where('status', 'd')->pluck('id')->toArray();
			$data = array_merge($allQuits,$allActive);
        }
		
		$totalBills = count($data);
		$errorCount = 0;
		$lastError = null;

		JobProgress::set(self::PROGRESS_KEY, ['total' => $totalBills, 'current' => 0, 'status' => 'running']);

		foreach($data as $curMemberID){
			
			//normalerweise ganzjährige Rechnung
			$from_quarter = 1;
			$to_quarter = 4;
			
			$count = $count + 1;
            //working on a selection/single
            $member = Member::find($curMemberID);

			if (empty($member)) {
				JobProgress::set(self::PROGRESS_KEY, ['total' => $totalBills, 'current' => $count, 'status' => 'running']);
				continue;
			}

			// Effektiver Mitgliedstyp / Sonderbeitrag zum Beitragsjahr (Stichtag 1.1.)
			$resolved = ContributionChange::resolveFor($member, Carbon::createFromDate($billperiod, 1, 1));
			$effStatus = $resolved['mitgliedsstatus'];
			$customBeitrag = $resolved['custom_beitrag'];
			
			// Keine Rechnungen für nicht beitragspflichtige Mitgliedsarten (z. B. Ehrenmitglieder, Kooperationspartner)
			$effType = MemberType::findByCode($effStatus);
			if (empty($effType) || !$effType->billable || $effType->is_system) {
				if (empty($effType)) {
					\Log::warning('generateBills: unbekannte Mitgliedsart für Mitglied #'.$member->id.' ('.$effStatus.')');
				}
				JobProgress::set(self::PROGRESS_KEY, ['total' => $totalBills, 'current' => $count, 'status' => 'running']);
				continue;
			}

			try {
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
			$beitragBase = $customBeitrag !== null ? (float) $customBeitrag : (float) $effType->annual_fee;
			$calc = $calculator->calculate($member, $effType, $beitragBase, (int) $billperiod);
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
			}

            $customer = new Buyer([
                'name'          => $buyer_name ,
                'address'       => $buyer_street,
				'code'			=> $buyer_code,
				'vat'			=> $member->ustidnr,
                'custom_fields' => [
                    'email' => $buyer_mail,
					'bearbeiter' => $user->name,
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

            $membership = $calculator->membershipLabel($effType);

            $startDate = $calc['start_date'];
            $endDate = $calc['end_date'];
            $totalFee = $calc['total'];
            
            $item = (new InvoiceItem())->title($membership." (Leistungszeitraum ".$startDate->format('d.m.Y')." - ".$endDate->format('d.m.Y').")")->pricePerUnit($totalFee);

            $setting = Setting::where('attribut', 'mwstsatz')->first();
            $tax = $setting->wert;

			//create Runningnumber entry for first bill for new year
			$runNumber = RunningNumber::where('year', $billperiod)->where('type','mb')->first();
			if(empty($runNumber)){
				$runNumber = new RunningNumber;
				$runNumber->year = $billperiod;
				$runNumber->type = 'mb';
				$runNumber->value = 1;
				$runNumber->save();
			}
			
			$paylimit = $paydate->copy();
			$paydayformated = $paydate->copy();			

			$concBill = Bill::whereIn('rechnungstyp', ['a', 'b'])->where('beitragsjahr',$billperiod)->where('memberID', $member->id)->first();
			
			$serial_lfdNr = $runNumber->value;
			if($concBill!=null){
				$serial_lfdNr = $concBill->lfdNr;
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
					'serial'	=> $billperiod."_MB_".$member->kurzname."_".$serial_lfdNr,
					'paydate'	=> $paydayformated->format('d.m.Y'),
					'frist'		=> $paylimit->addDays(14)->format('d.m.Y'),
                ]
            ]);

            $invoice = Invoice::make()
				->template("verein")
				->logo($this->invoiceLogoPath())
				->series(\App\Support\Branding::invoiceSeries())
	            ->serialNumberFormat('{SERIES}_{SEQUENCE}')
                ->buyer($customer)
                ->seller($club)
                ->taxRate($tax)
                ->addItem($item);

			$bill_running_number = $runNumber->value;
			
			$rechnungstyp = 'a';
			if($to_quarter != 4 or $from_quarter != 1){
				$rechnungstyp = 'b';
			}

			$filename = '';		
						
			if($concBill!=null){
				if($concBill->final!==1){
					$filename = "MB_".$billperiod."_".$member->kurzname."_".$concBill->lfdNr;
					$concBill->rechnungsdatum = Carbon::now()->format('Y-m-d');
					$concBill->rechnungsdatumintern = $paydayformated->format('Y-m-d');
					$concBill->faelligdatum = $paylimit;
					$concBill->bezahlt = false;
					$concBill->rechnungstyp = $rechnungstyp;
					$concBill->filePath = $filename.".pdf";
					$concBill->creator = $this->user->id;
					$concBill->betrag = $beitragBase;
					$concBill->steuersatz = $tax;
					$concBill->steuer = $beitragBase/100*$tax;
					$concBill->rechnungszeichen = $filename;
					$concBill->save();
					$invoice->filename($filename)->save('invoices');
					
					// ZUGFeRD XML in PDF einbetten
					$pdfPath = storage_path('app/invoices/' . $filename . '.pdf');
					if (file_exists($pdfPath)) {
						ZugferdService::embedZugferdInPdf($pdfPath, $concBill, $member, [$item], $tax);
					}
				}
			}else{
				$filename = "MB_".$billperiod."_".$member->kurzname."_".$runNumber->value;
				//only increment runNumber if we created a new invoice
				$runNumber->increment('value');
				$bill = new Bill;
				$bill->rechnungsdatum = Carbon::now()->format('Y-m-d');

				$bill->beitragsjahr = $billperiod;
				$bill->bezahlt = false;
				$bill->rechnungstyp = $rechnungstyp;
				$bill->memberID = $member->id;
				$bill->creator = $this->user->id;
				$bill->filePath = $filename.".pdf";
				$bill->rechnungsnummer = $bill_running_number;
				$bill->lfdNr = $bill_running_number;
				$bill->waehrung = "EUR";
				$bill->rechnungszeichen = $filename;
				$bill->rechnungsdatumintern = $paydayformated->format('Y-m-d');
				$bill->faelligdatum = $paylimit;
				$bill->betrag = $beitragBase;
				$bill->steuersatz = $tax;
				$bill->steuer = $beitragBase/100*$tax;
				$bill->save();
				$invoice->filename($filename)->save('invoices');
				
				// ZUGFeRD XML in PDF einbetten
				$pdfPath = storage_path('app/invoices/' . $filename . '.pdf');
				if (file_exists($pdfPath)) {
					ZugferdService::embedZugferdInPdf($pdfPath, $bill, $member, [$item], $tax);
				}
			}
			
			event(new TaskUpdated($totalBills,$count));
			JobProgress::set(self::PROGRESS_KEY, ['total' => $totalBills, 'current' => $count, 'status' => 'running']);
			} catch (\Throwable $e) {
				$errorCount++;
				$lastError = $e->getMessage();
				\Log::error('generateBills: Fehler bei Mitglied #'.$curMemberID.': '.$e->getMessage());
				JobProgress::set(self::PROGRESS_KEY, [
					'total' => $totalBills,
					'current' => $count,
					'status' => 'running',
					'errors' => $errorCount,
					'error' => $lastError,
				]);

				// open_basedir / Dompdf: trifft alle Mitglieder gleich – Abbruch statt 80× denselben Fehler
				if (str_contains($lastError, 'open_basedir') || str_contains($lastError, '/dev/null')) {
					break;
				}
			}
		}
		
		$billProgress = Setting::where('attribut','billInProgress')->first();
		if (!empty($billProgress)) {
			$billProgress->wert = 0;
			$billProgress->save();
		}

		if ($errorCount > 0 && $errorCount >= $count) {
			JobProgress::set(self::PROGRESS_KEY, [
				'total' => $totalBills,
				'current' => $count,
				'status' => 'failed',
				'errors' => $errorCount,
				'error' => $lastError ?: 'Rechnungserstellung fehlgeschlagen.',
			]);
		} else {
			JobProgress::set(self::PROGRESS_KEY, [
				'total' => $totalBills,
				'current' => $totalBills,
				'status' => 'completed',
				'errors' => $errorCount,
			]);
		}

		return 0;
    }

	/**
	 * Absoluter Pfad zum Rechnungs-Logo – relative Pfade scheitern, wenn CWD z. B. public/ ist.
	 */
	private function invoiceLogoPath(): string
	{
		$path = \App\Support\Branding::logoPath();

		if (!is_file($path)) {
			throw new \RuntimeException(
				'Rechnungs-Logo nicht gefunden. Erwartet unter public/images/vereinswerk-mark.png oder dem in den Einstellungen hinterlegten Vereinslogo (club_logo_path).'
			);
		}

		return $path;
	}

	public function failed(\Throwable $exception)
	{
		$billProgress = Setting::where('attribut', 'billInProgress')->first();
		if (!empty($billProgress)) {
			$billProgress->wert = 0;
			$billProgress->save();
		}

		$progress = JobProgress::get(self::PROGRESS_KEY, ['total' => 0, 'current' => 0]);
		JobProgress::set(self::PROGRESS_KEY, [
			'total' => $progress['total'] ?? 0,
			'current' => $progress['current'] ?? 0,
			'status' => 'failed',
			'error' => $exception->getMessage(),
		]);
	}
}
