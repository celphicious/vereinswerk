<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

use Carbon\Carbon;
use App\Booking;
use App\Bill;

use App\Services\JournalExportService;
use App\Services\JournalValidationService;
use DataTables;


class BookingController extends Controller
{
    public function __construct(
        private JournalExportService $exportService,
        private JournalValidationService $validationService,
    ) {
        $this->middleware('auth');
    }
    
    public function index(){
		return view('pages.journal',['bookings'=>Booking::with('kostenstelle')->with('sollkonto')->with('habenkonto')->with('sachkonto')->get()]);
    }
	
	public function listBookings(){
		$bookings = self::getBookings();
		
        return Datatables::of($bookings)->make(true);
	}
	
	private function getBookings(): Collection
	{
		$bookings = collect();

		foreach (Bill::all() as $bill) {
			$booking = new Booking;
			$booking->id = $bill->id;
			$booking->bill_id = $bill->id;
			$booking->rechnungstyp = $bill->rechnungstyp;
			$booking->is_storno = $bill->isStorno();
			$booking->belegdatum = $bill->rechnungsdatumintern;
			$booking->faelligdatum = $bill->faelligdatum;
			$booking->buchungstext = $bill->rechnungszeichen;
			$booking->periode = Carbon::parse($bill->rechnungsdatumintern)->month;
			$booking->sollkonto = $bill->sollkonto;
			$booking->habenkonto = $bill->habenkonto;
			$booking->sachkonto = $bill->sachkonto;
			$booking->debkredid = $bill->memberID;
			$booking->kostenstelle = $bill->kostenstelle;

			if ($bill->rechnungstyp == 'd') {
				$booking->belegNr = 'ER'.$bill->rechnungsnummer;
			} elseif ($bill->rechnungstyp == 's') {
				$booking->belegNr = 'ST'.$bill->rechnungsnummer;
			} elseif ($bill->rechnungstyp == 'a' || $bill->rechnungstyp == 'b') {
				$booking->belegNr = 'ARMB'.$bill->rechnungsnummer;
			} else {
				$booking->belegNr = 'ARDB'.$bill->rechnungsnummer;
			}

			$booking->waehrung = $bill->waehrung;
			// Storno: Betrag im Journal immer negativ darstellen (auch bei historisch positiv gespeicherten Werten)
			$amount = (float) $bill->betrag;
			if ($bill->isStorno() && $amount > 0) {
				$amount = -abs($amount);
			}
			$booking->betrag = $amount;
			$bookings->push($booking);
		}

		return $bookings;
	}

	private function parseGermanDate(string $date): Carbon
	{
		return Carbon::createFromFormat('d.m.Y', $date)->startOfDay();
	}

	private function getBookingsForPeriod(string $datefrom, string $dateto): Collection
	{
		$from = $this->parseGermanDate($datefrom);
		$to = Carbon::createFromFormat('d.m.Y', $dateto)->endOfDay();

		return $this->getBookings()->filter(function ($booking) use ($from, $to) {
			$date = Carbon::parse($booking->belegdatum);

			return $date->gte($from) && $date->lte($to);
		})->values();
	}
	
	public function createKreditorBooking(Request $request){
		
		$booking = new Booking;
		$booking->belegdatum =  Carbon::parse($request->datepickerbeleg);
		$booking->faelligdatum =  Carbon::parse($request->datepickerfaellig);
		
		$booking->buchungstext = $request->kassenzeichenkredit;
		$booking->periode = Carbon::parse($request->datepickerbeleg)->month;

		$booking->sollkonto = $request->sollkontokred;
		$booking->habenkonto = $request->habenkontokred;
		$booking->sachkonto = $request->sachkontokred;
		
		$booking->debkredid = $kredid;
		
		$booking->kostenstelle = $request->kostenstellekred;
		
		$booking->belegNr = "ER".$rn->value;
		$booking->waehrung = $request->waehrungkr;
		$booking->betrag = $request->bruttobetragkr;
		$booking->save();
	}
	
	
	public function exportBookings(Request $request, string $datefrom, string $dateto, ?string $format = null)
	{
		$format = $format ?? $request->query('format', 'txt');
		$bookings = $this->getBookingsForPeriod($datefrom, $dateto);

		return $this->exportService->export($bookings, $format, $datefrom, $dateto);
	}

	public function validateJournal(string $datefrom, string $dateto)
	{
		$from = $this->parseGermanDate($datefrom);
		$to = Carbon::createFromFormat('d.m.Y', $dateto)->endOfDay();
		$bookings = $this->getBookingsForPeriod($datefrom, $dateto);

		$result = $this->validationService->validate($bookings, $from, $to);

		return response()->json($result);
	}
}
