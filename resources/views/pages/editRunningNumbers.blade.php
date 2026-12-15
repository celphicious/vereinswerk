@extends('layouts.app')

@section('heading', 'Laufende Nummern')
@section('subheading', 'Nummernkreise für Rechnungen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('billing') }}">Zum Rechnungswesen</a>
@endsection

@push('headscript')
<script>
$(document).ready(function() {
    $('#toggleBillType').change(function(e) {
        e.preventDefault();
        $.ajax({
            type: "GET",
            url: "/getRN",
            dataType: 'JSON',
            data: { type: $('#toggleBillType').val() },
            beforeSend: function (request) {
                return request.setRequestHeader('X-CSRF-Token', "{{ csrf_token() }}");
            },
            success: function(response){
                $('#year').empty();
                var len = response.length;
                for(var i=0; i<len; i++){
                    $('#year').append('<option value='+response[i].year+'>'+response[i].year+'</option>')
                }
                $("#target").prop("selectedIndex", 0);
                changeYear();
            },
            error: function() {
                console.log('error');
            }
        });
    });

    $('#year').on('change', function() {
        changeYear();
    });

    $('#runNumber').on('change', function() {
        alert( this.value );
    });
});

function changeYear(){
    $.ajax({
        type: "GET",
        url: "/getRN",
        data: {
            type: $('#toggleBillType').val(),
            year: $('#year').val(),
        },
        beforeSend: function (request) {
            $('body').addClass("loading");
            return request.setRequestHeader('X-CSRF-Token', "{{ csrf_token() }}");
        },
        success: function(response){
            $('body').removeClass("loading");
            $('#runNumber').val(response.value);
            if($('#toggleBillType').val()=='mb'){
                $('#exampleNumber').html("Rechnungsnummer für nächste zu erstellende Beitrags-Rechnung: <b>MB_"+response.year+"_[kurznameFirma]_"+response.value+"</b>");
            }else if($('#toggleBillType').val()=='db'){
                $('#exampleNumber').html("Rechnungsnummer für nächste zu erstellende Debitoren-Rechnung: <b>DB_"+response.year+"_[kurznameFirma]_"+response.value+"</b>");
            }else{
                $('#exampleNumber').html("Rechnungsnummer für nächste zu erstellende Kreditoren-Rechnung: <b>KR_"+response.year+"_[kurznameFirma]_"+response.value+"</b>");
            }
        },
        error: function() {
            $('body').removeClass("loading");
            console.log('error');
        }
    });
}
</script>
@endpush

@section('content')
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'doEditRNumbers']) }}">
    @csrf

    <x-form.section
        title="Rechnungsnummern"
        description="Je Jahr und Rechnungstyp gibt es eine eigene laufende Nummer (beginnend bei 1). Änderbar nur für Jahre mit bereits erzeugten Rechnungen."
        tip="Vorsicht: falsche Nummern können zu Lücken oder Duplikaten führen."
        :collapsible="false"
    >
        <div class="form-group">
            <label class="control-label" for="toggleBillType">Rechnungstyp</label>
            <select name="toggleBillType" id="toggleBillType" class="form-control">
                <option value="mb">Beitragsrechnungen</option>
                <option value="db">Debitor-Rechnungen</option>
                <option value="kr">Kreditor-Rechnungen</option>
            </select>
        </div>

        <div class="form-group">
            <label class="control-label" for="year">Jahr</label>
            <select id="year" name="year" class="form-control">
                @foreach($runNumbers->where("type",'=','mb') as $rn)
                    <option value="{{$rn->year}}">{{$rn->year}}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label class="control-label" for="runNumber">Aktuelle laufende Nummer</label>
            <input style="text-align:center;" disabled id="runNumber" name="runNumber" type="text" class="form-control input-md req" required="required" value="{{ optional($runNumbers->where('year','=',(now()->year))->where('type','=','mb')->first())->value }}">
            <p class="mt-2 text-sm text-slate-600" id="exampleNumber">
                Rechnungsnummer für nächste zu erstellende Beitrags-Rechnung:
                <b>MB_{{ optional($runNumbers->where("type",'=','mb')->first())->year }}_[kurznameFirma]_{{ optional($runNumbers->where('year','=', optional($runNumbers->where("type",'=','mb')->first())->year )->where('type','=','mb')->first())->value }}</b>
            </p>
        </div>

        <div class="form-group">
            <label class="control-label" for="newNumber">Nummer neu festlegen</label>
            <input style="text-align:center;" id="newNumber" name="newNumber" type="text" class="form-control input-md req" required="required" value="">
        </div>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Festlegung speichern</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('billing') }}">Abbrechen</a>
    </x-form.actions>
</form>
@endsection
