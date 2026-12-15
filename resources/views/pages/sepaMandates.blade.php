@extends('layouts.app')

@section('heading', 'SEPA-Mandate')
@section('subheading', 'Übersicht aller erfassten Lastschriftmandate (ohne Einzug)')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('contributionChanges') }}">Beitragsänderungen</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="Mandate" :collapsible="false">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Mitglied</th>
                        <th>Referenz</th>
                        <th>IBAN</th>
                        <th>Status</th>
                        <th>Unterschrieben</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mandates as $m)
                        <tr>
                            <td>
                                @if($m->member)
                                    <a href="{{ url('editMember/'.$m->member_id) }}#sepa">
                                        {{ $m->member->display_name }}
                                    </a>
                                @else
                                    #{{ $m->member_id }}
                                @endif
                            </td>
                            <td>{{ $m->mandate_reference ?: '–' }}</td>
                            <td>{{ $m->iban ?: '–' }}</td>
                            <td>{{ \App\SepaMandate::statusLabel($m->status) }}</td>
                            <td>{{ $m->signed_on ? $m->signed_on->format('d.m.Y') : '–' }}</td>
                            <td>
                                <a class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs" href="{{ url('editMember/'.$m->member_id) }}#sepa">Bearbeiten</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Keine Mandate erfasst.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection
