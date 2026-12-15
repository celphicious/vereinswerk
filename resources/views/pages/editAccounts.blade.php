@extends('layouts.app')

@section('heading', 'Konten')
@section('subheading', 'Buchungskonten pflegen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('billing') }}">Zum Rechnungswesen</a>
@endsection

@section('content')
@php
    $typeLabels = [
        1 => 'Sollkonto',
        2 => 'Habenkonto',
        3 => 'Kostenstelle Aufwände (Axx)',
        4 => 'Sachkonto (Erlöskonto)',
        5 => 'Kostenstelle Erlöse (Exx)',
        6 => 'Sachkonto (Aufwandskonto)',
    ];
@endphp

<div class="vw-form space-y-4">
    @if($errors->any())
        <div class="vw-toast vw-toast-error" role="alert">
            <ul class="mb-0 list-disc pl-4 text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-form.section title="Bestehende Konten" tip="Änderungen sofort speichern – Löschen ist endgültig." :collapsible="false">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Kontonummer</th>
                        <th>Kontoname</th>
                        <th>Typ</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accounts->sortBy('accountNumber') as $account)
                        <tr>
                            <td colspan="4" class="!p-3">
                                <div class="flex flex-wrap items-end gap-2">
                                    <form class="flex flex-wrap items-end gap-2" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'doEditAccounts']) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="{{ $account->id }}">
                                        <div>
                                            <label class="vw-label" for="accountNumber-{{ $account->id }}">Nr.</label>
                                            <input id="accountNumber-{{ $account->id }}" class="vw-input !w-28 !py-2" name="accountNumber" type="number" required value="{{ $account->accountNumber }}">
                                        </div>
                                        <div>
                                            <label class="vw-label" for="accountName-{{ $account->id }}">Name</label>
                                            <input id="accountName-{{ $account->id }}" class="vw-input !min-w-[14rem] !py-2" name="accountName" type="text" required value="{{ $account->accountName }}">
                                        </div>
                                        <div>
                                            <label class="vw-label" for="accountType-{{ $account->id }}">Typ</label>
                                            <select id="accountType-{{ $account->id }}" class="vw-input !w-auto !py-2" name="accountType" required>
                                                @foreach($typeLabels as $value => $label)
                                                    <option value="{{ $value }}" @if($account->accountType == $value) selected @endif>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="vw-btn vw-btn-primary !py-2 !text-sm">Speichern</button>
                                    </form>
                                    <form method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'doEditAccounts']) }}" onsubmit="return confirm('Konto wirklich löschen?');">
                                        @csrf
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="{{ $account->id }}">
                                        <button type="submit" class="vw-btn vw-btn-danger !py-2 !text-sm">Löschen</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-sm text-slate-500">Noch keine Konten vorhanden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>

    <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'doEditAccounts']) }}">
        @csrf
        <input type="hidden" name="action" value="create">
        <x-form.section title="Neues Konto anlegen">
            <div class="form-group">
                <label class="control-label" for="accountNumber">Kontonummer</label>
                <input id="accountNumber" name="accountNumber" type="number" class="form-control input-md" required>
            </div>
            <div class="form-group">
                <label class="control-label" for="accountName">Kontoname</label>
                <input id="accountName" name="accountName" type="text" class="form-control input-md" required>
            </div>
            <div class="form-group">
                <label class="control-label" for="accountType">Kontotyp</label>
                <select id="accountType" name="accountType" class="form-control" required>
                    @foreach($typeLabels as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </x-form.section>
        <x-form.actions>
            <button type="submit" class="vw-btn vw-btn-primary">Konto anlegen</button>
            <a class="vw-btn vw-btn-ghost" href="{{ route('billing') }}">Zurück</a>
        </x-form.actions>
    </form>
</div>
@endsection
