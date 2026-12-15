@extends('layouts.app')

@section('heading', $mail->isAwaitingFinanceApproval() ? 'Rechnungsversand prüfen' : 'E-Mail ansehen')
@section('subheading', $mail->isAwaitingFinanceApproval()
    ? 'Zur Finanzfreigabe – Empfänger, Vorschau und einzelne Rechnungen'
    : 'Archivierte Serienmail mit Empfängern und Anhängen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('dispatchCockpit') }}">Versand-Cockpit</a>
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('dispatch') }}">Zum Mailarchiv</a>
    @if(!$mail->isAwaitingFinanceApproval())
        <a class="vw-btn vw-btn-primary !py-2 !text-sm" href="{{ url('resendAsNew/'.$mail->id) }}">
            <i data-lucide="repeat" class="h-4 w-4"></i>
            Als Vorlage
        </a>
    @endif
@endsection

@push('headscript')
<script src="{{ asset('js/updateForm.js')}}"></script>
<script>
$(document).ready(function(){
    $("#myInput").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $("#myTable tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
});
</script>
@endpush

@section('content')
<div class="vw-form space-y-4">
    @if(session('success'))
        <div class="vw-toast vw-toast-success" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="vw-toast vw-toast-error" role="alert">{{ session('error') }}</div>
    @endif

    @if($mail->isAwaitingFinanceApproval())
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Status: <strong>{{ \App\MailLog::statusLabel($mail->status) }}</strong>
            · eingereicht {{ optional($mail->submitted_at)->format('d.m.Y H:i') ?? optional($mail->created_at)->format('d.m.Y H:i') }}
            @if($mail->authorUser)
                von {{ $mail->authorUser->name }}
            @endif
            @if(!$canApprove)
                · wartet auf Freigabe durch den Finanzwart
            @endif
        </div>
    @elseif(in_array($mail->status, ['queued', 'running', 'cancelled'], true))
        <div class="rounded-xl border border-vw-line bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Status: <strong>{{ \App\MailLog::statusLabel($mail->status) }}</strong>
            @if($mail->approved_at && $mail->approvedByUser)
                · freigegeben {{ $mail->approved_at->format('d.m.Y H:i') }} von {{ $mail->approvedByUser->name }}
            @endif
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <x-form.section title="Anhänge" :collapsible="false">
            <ul class="space-y-2 text-sm text-slate-700">
                @foreach($mail->attachments as $file)
                    <li><i class="far fa-file text-vw-deep"></i> {{ $file->filename }} <span class="text-slate-500">(für jeden gleich)</span></li>
                @endforeach
                @if($mail->hasStamm)
                    <li><i class="far fa-file-pdf text-vw-deep"></i> Stammdatenblatt <span class="text-slate-500">(individuell)</span></li>
                @endif
                @if($mail->with_bills || $mail->bills->isNotEmpty())
                    <li>
                        <i class="fas fa-file-invoice text-vw-deep"></i>
                        Beitragsrechnung {{ $mail->billperiod ?: optional($mail->bills->first())->beitragsjahr }}
                        <span class="text-slate-500">(individuell)</span>
                    </li>
                @endif
                @if($mail->attachments->count() === 0 && !$mail->hasStamm && !$mail->with_bills && $mail->bills->isEmpty())
                    <li class="text-slate-500">Keine Anhänge.</li>
                @endif
            </ul>
        </x-form.section>

        <x-form.section title="Empfängerliste" :collapsible="false">
            <div class="mb-4 grid grid-cols-2 gap-2 text-sm text-slate-600 sm:grid-cols-4">
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $receivers->count() }}</span> gesamt</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $maincount }}</span> Hauptkontakte</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $billcount }}</span> Rechnungskontakte</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $mailcount + $personalcount }}</span> weitere</div>
            </div>
            <p class="mb-2 text-xs text-slate-500">{{ $personalcount }} persönliche Mitglieder · {{ $mailcount }} einfache Mailempfänger</p>
            <input class="vw-input mb-3" id="myInput" type="text" placeholder="Empfänger suchen…">
            <div class="vw-table-wrap max-h-[28rem] overflow-auto">
                <table class="table table-bordered w-full">
                    <thead>
                        <tr>
                            <th class="w-14 text-center">Typ</th>
                            <th>Name</th>
                            <th>Firma</th>
                            @if($mail->with_bills)
                                <th>Rechnung</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="myTable">
                        @foreach ($receivers as $receiver)
                            <tr>
                                <td class="text-center">
                                    <span title="@switch($receiver->type)
                                        @case('a') Mailempfänger @break
                                        @case('b') Rechnungsempfänger @break
                                        @case('c') Regulator @break
                                        @case('d') Debitor @break
                                        @case('e') Hauptkontakt @break
                                    @endswitch">
                                        @switch($receiver->type)
                                            @case('a') <i class="far fa-envelope"></i> @break
                                            @case('b') <i class="fas fa-file-invoice"></i> @break
                                            @case('c') <i class="fas fa-euro-sign"></i> @break
                                            @case('d') DB @break
                                            @case('e') <i class="fas fa-user"></i> @break
                                            @case('f') <i class="fas fa-home"></i> @break
                                        @endswitch
                                    </span>
                                </td>
                                <td><span title="{{ $receiver->email }}">{{ $receiver->anrede }} {{ $receiver->titel }} {{ $receiver->vorname }} {{ $receiver->nachname }}</span></td>
                                <td><span title="{{ optional($receiver->member)->display_name }}">@if($receiver->type == 'e') - @else {{ optional($receiver->member)->kurzname }} @endif</span></td>
                                @if($mail->with_bills)
                                    @php
                                        $memberId = (int) optional($receiver->member)->id;
                                        $bill = $billsByMemberId[$memberId] ?? null;
                                    @endphp
                                    <td>
                                        @if($bill)
                                            @if(!empty($bill->filePath))
                                                <a href="{{ url('/loadBill/'.rawurlencode($bill->filePath)) }}" target="_blank" rel="noopener">{{ $bill->rechnungszeichen }}</a>
                                                <a href="{{ url('/editBill/'.$bill->id) }}" class="ml-2 text-xs text-slate-500 hover:underline" target="_blank" rel="noopener">bearbeiten</a>
                                            @else
                                                <a href="{{ url('/editBill/'.$bill->id) }}" target="_blank" rel="noopener">{{ $bill->rechnungszeichen }}</a>
                                            @endif
                                        @else
                                            <span class="text-slate-400">–</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-form.section>
    </div>

    <x-form.section title="Mail-Ansicht" :collapsible="false">
        <p class="mb-3 text-sm"><span class="font-semibold text-vw-ink">Betreff:</span> {{ $mail->betreff }}</p>
        <div class="overflow-hidden rounded-xl border border-vw-line bg-white p-4">
            {!! html_entity_decode($mailpreview) !!}
        </div>
    </x-form.section>

    <x-form.actions :sticky="false">
        @if($canApprove)
            <form method="POST" action="{{ route('approveMail', $mail->id) }}" class="inline">
                @csrf
                <button type="submit" class="vw-btn vw-btn-primary">Freigeben und versenden</button>
            </form>
        @endif
        @if($canCancel)
            <form method="POST" action="{{ route('cancelMailApproval', $mail->id) }}" class="inline" onsubmit="return confirm('Freigabeanfrage wirklich zurückziehen?');">
                @csrf
                <button type="submit" class="vw-btn vw-btn-danger">Zurückziehen</button>
            </form>
        @endif
        <a class="vw-btn vw-btn-ghost" href="{{ route('dispatchCockpit') }}">Zurück</a>
        @if(!$mail->isAwaitingFinanceApproval())
            <a class="vw-btn vw-btn-primary" href="{{ url('resendAsNew/'.$mail->id) }}">Als Vorlage erneut nutzen</a>
        @endif
    </x-form.actions>
</div>
@endsection
