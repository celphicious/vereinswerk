@extends('layouts.app')

@section('heading', 'Rechnungserstellung')
@section('subheading', 'Beitragsrechnungen werden im Hintergrund erzeugt')

@push('headscript')
    <script src="{{ asset('js/updateProgress.js')}}"></script>
@endpush

@section('content')
<div class="mx-auto max-w-2xl">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-5 text-center">
            <h2 class="text-xl font-semibold text-vw-ink">Rechnungen werden erstellt</h2>
            <p class="mt-1 text-sm text-slate-500">
                Dieser Vorgang kann einige Minuten dauern. Bitte die Seite nicht schließen.
            </p>
        </div>

        <div class="rounded-xl border border-vw-line bg-slate-50/70 p-5">
            <div class="progress" style="height: 12px; border-radius: 999px; overflow: hidden;">
                <div
                    id="pBar"
                    class="bg-warning progress-bar progress-bar-striped progress-bar-animated"
                    role="progressbar"
                    style="width: 0%;"
                    aria-valuenow="0"
                    aria-valuemin="0"
                    aria-valuemax="100"
                ></div>
            </div>

            <div id="finishCheck" class="mt-4 text-center" style="display:none;">
                <i class="far fa-check-circle fa-3x text-vw-deep"></i>
                <div id="finishCheckText" class="mt-2 text-sm text-slate-600"></div>
            </div>

            <div id="workStatus" class="mt-4 text-center" style="visibility: visible;">
                <i class="fas fa-cog fa-spin fa-3x text-vw-deep"></i>
                <div id="workStatusText" class="mt-2 text-sm text-slate-600">initialisiere Rechnungserstellung ...</div>
            </div>
        </div>

        <p class="mt-5 text-center text-sm text-slate-500">
            Nach Abschluss wirst du automatisch zum Rechnungsbereich weitergeleitet.
        </p>
    </section>
</div>
@endsection
