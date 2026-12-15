<?php

namespace App\Http\Controllers;

use App\BankTransaction;
use App\Bill;
use App\Services\PaymentMatchingService;
use Illuminate\Http\Request;

class PaymentMatchController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $pending = BankTransaction::with('bill.payMember')
            ->whereIn('status', ['pending', 'unmatched'])
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->get();

        $recentMatched = BankTransaction::with('bill.payMember')
            ->where('status', 'matched')
            ->orderByDesc('matched_at')
            ->limit(20)
            ->get();

        $openBills = Bill::with('payMember')
            ->openItems()
            ->whereIn('rechnungstyp', ['a', 'b', 'c'])
            ->orderBy('faelligdatum')
            ->get();

        return view('pages.paymentMatch', [
            'pending' => $pending,
            'recentMatched' => $recentMatched,
            'openBills' => $openBills,
        ]);
    }

    public function import(Request $request, PaymentMatchingService $service)
    {
        $request->validate([
            'statement' => ['required', 'file', 'mimes:csv,txt,xml,pdf', 'max:10240'],
        ]);

        try {
            $result = $service->importAndMatch($request->file('statement'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('paymentMatch')->with('error', $e->getMessage());
        }

        $msg = sprintf(
            'Import (%s): %d neu, %d Duplikate übersprungen, %d automatisch zugeordnet, %d zur Prüfung.',
            strtoupper($result['format']),
            $result['imported'],
            $result['skipped'],
            $result['auto_matched'],
            $result['review']
        );

        return redirect()->route('paymentMatch')->with('success', $msg);
    }

    public function confirm(Request $request, $id, PaymentMatchingService $service)
    {
        $request->validate(['bill_id' => ['required', 'exists:bills,id']]);

        $tx = BankTransaction::findOrFail($id);
        $bill = Bill::findOrFail($request->bill_id);

        if ($bill->bezahlt) {
            return redirect()->route('paymentMatch')->with('error', 'Die gewählte Rechnung ist bereits als bezahlt markiert.');
        }

        $service->confirmMatch($tx, $bill);

        return redirect()->route('paymentMatch')->with(
            'success',
            'Zahlung '.$tx->amount.' € der Rechnung '.$bill->rechnungszeichen.' zugeordnet und als bezahlt markiert.'
        );
    }

    public function ignore($id, PaymentMatchingService $service)
    {
        $tx = BankTransaction::findOrFail($id);
        $service->ignoreTransaction($tx);

        return redirect()->route('paymentMatch')->with('success', 'Umsatz als ignoriert markiert.');
    }
}
