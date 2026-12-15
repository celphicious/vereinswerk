<?php

namespace App\Http\Controllers;

use App\Member;
use App\MemberAuditLog;
use App\SepaMandate;
use App\Services\SepaMandateService;
use Illuminate\Http\Request;

class SepaMandateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $mandates = SepaMandate::query()
            ->with('member')
            ->orderByRaw("FIELD(status, 'active', 'pending', 'revoked', 'expired')")
            ->orderByDesc('id')
            ->get();

        return view('pages.sepaMandates', [
            'mandates' => $mandates,
            'statuses' => SepaMandate::STATUSES,
        ]);
    }

    public function store(Request $request, $memberId, SepaMandateService $sepa)
    {
        $member = Member::findOrFail($memberId);

        $data = $request->validate([
            'mandate_reference' => ['nullable', 'string', 'max:100'],
            'iban' => ['nullable', 'string', 'max:50'],
            'bic' => ['nullable', 'string', 'max:20'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'signed_on' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', array_keys(SepaMandate::STATUSES))],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $hasActive = SepaMandate::query()
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->exists();
        if ($hasActive && ($data['status'] ?? '') === 'active') {
            return redirect()->to(url('editMember/'.$member->id).'#sepa')
                ->with('error', 'Es gibt bereits ein aktives Mandat. Bitte zuerst widerrufen oder Status ändern.');
        }

        $ref = trim((string) ($data['mandate_reference'] ?? ''));
        if ($ref === '') {
            $ref = $sepa->nextMandateReference($member);
        }

        $mandate = SepaMandate::create(array_merge($data, [
            'member_id' => $member->id,
            'mandate_reference' => $ref,
            'creditor_id' => $sepa->creditorId() ?: null,
            'iban' => $data['iban'] ?? $member->iban,
            'bic' => $data['bic'] ?? $member->bic,
            'account_holder' => $data['account_holder'] ?? ($member->display_name ?: $member->kurzname),
            'source' => 'admin',
            'created_by' => auth()->id(),
        ]));

        MemberAuditLog::record($member->id, 'sepa_mandate_created', [
            'mandate_id' => $mandate->id,
            'status' => $mandate->status,
            'reference' => $mandate->mandate_reference,
        ]);

        return redirect()->to(url('editMember/'.$member->id).'#sepa')->with('success', 'SEPA-Mandat angelegt.');
    }

    public function update(Request $request, $id)
    {
        $mandate = SepaMandate::findOrFail($id);

        $data = $request->validate([
            'mandate_reference' => ['nullable', 'string', 'max:100'],
            'iban' => ['nullable', 'string', 'max:50'],
            'bic' => ['nullable', 'string', 'max:20'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'signed_on' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', array_keys(SepaMandate::STATUSES))],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (($data['status'] ?? '') === 'active' && $mandate->status !== 'active') {
            $otherActive = SepaMandate::query()
                ->where('member_id', $mandate->member_id)
                ->where('status', 'active')
                ->where('id', '!=', $mandate->id)
                ->exists();
            if ($otherActive) {
                return redirect()->to(url('editMember/'.$mandate->member_id).'#sepa')
                    ->with('error', 'Es gibt bereits ein anderes aktives Mandat.');
            }
        }

        $mandate->fill($data)->save();

        MemberAuditLog::record($mandate->member_id, 'sepa_mandate_updated', [
            'mandate_id' => $mandate->id,
            'status' => $mandate->status,
        ]);

        return redirect()->to(url('editMember/'.$mandate->member_id).'#sepa')->with('success', 'SEPA-Mandat aktualisiert.');
    }

    public function destroy($id)
    {
        $mandate = SepaMandate::findOrFail($id);
        $memberId = $mandate->member_id;
        $mandate->delete();

        MemberAuditLog::record($memberId, 'sepa_mandate_deleted', ['mandate_id' => (int) $id]);

        return redirect()->to(url('editMember/'.$memberId).'#sepa')->with('success', 'SEPA-Mandat gelöscht.');
    }
}
