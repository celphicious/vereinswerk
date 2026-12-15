@extends('layouts.app')

@section('heading', 'Kontaktperson')
@section('subheading', 'Stammdaten der Person')

@section('actions')
    <a class="vw-btn vw-btn-primary !py-2 !text-sm" href="{{ url('/editPerson/'.$data->id) }}">
        <i data-lucide="pencil" class="h-4 w-4"></i>
        Bearbeiten
    </a>
@endsection

@section('content')
<div class="vw-form">
    <x-form.section title="Kontaktdaten" :collapsible="false">
        <div class="vw-detail-grid">
            <div class="vw-detail-row">
                <div class="vw-detail-label">Name</div>
                <div class="vw-detail-value">{{ $data->anrede }} {{ $data->titel }} {{ $data->vorname }} {{ $data->nachname }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Funktion</div>
                <div class="vw-detail-value">{{ $data->funktion }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Adresse</div>
                <div class="vw-detail-value">{{ $data->strasse }}<br>{{ $data->plz }} {{ $data->ort }}</div>
            </div>

            @if($data->type=="b" || $data->type=="c")
                <div class="vw-detail-row">
                    <div class="vw-detail-label">Externe Firma</div>
                    <div class="vw-detail-value">{{ $data->extFirma }}</div>
                </div>
                <div class="vw-detail-row">
                    <div class="vw-detail-label">Kostenstelle</div>
                    <div class="vw-detail-value">{{ $data->kostenstelle }}</div>
                </div>
                <div class="vw-detail-row">
                    <div class="vw-detail-label">Rechnungskennung</div>
                    <div class="vw-detail-value">{{ $data->rechnungskennung }}</div>
                </div>
                <div class="vw-detail-row">
                    <div class="vw-detail-label">Kennungstyp</div>
                    <div class="vw-detail-value">@if($data->kennungstyp == "banf") Banf-Nummer @else Referenz/Kassenzeichen @endif</div>
                </div>
            @endif

            <div class="vw-detail-row">
                <div class="vw-detail-label">Telefon</div>
                <div class="vw-detail-value">Festnetz: {{ $data->tel }}<br>Mobil: {{ $data->mobil }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">E-Mail</div>
                <div class="vw-detail-value"><a href="mailto:{{ $data->email }}">{{ $data->email }}</a></div>
            </div>
        </div>
    </x-form.section>

    <x-form.actions :sticky="false">
        <a class="vw-btn vw-btn-ghost" href="{{ route('members') }}">Zurück</a>
        <a class="vw-btn vw-btn-primary" href="{{ url('/editPerson/'.$data->id) }}">Bearbeiten</a>
    </x-form.actions>
</div>
@endsection
