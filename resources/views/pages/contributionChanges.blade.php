@extends('layouts.app')

@section('heading', 'Beitragsänderungen')
@section('subheading', 'Geplante und angewendete Typ-/Beitragswechsel ab Stichtag')

@section('actions')
    <form method="POST" action="{{ route('contributionChanges.applyDue') }}" class="inline">
        @csrf
        <button type="submit" class="vw-btn vw-btn-primary !py-2 !text-sm">Fällige anwenden</button>
    </form>
    @if(\App\Support\SepaIbanSettings::checksEnabled())
        <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('sepaMandates') }}">SEPA-Mandate</a>
    @endif
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="Ereignisse" :collapsible="false">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Stichtag</th>
                        <th>Mitglied</th>
                        <th>Von → Nach</th>
                        <th>Sonderbeitrag</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($changes as $c)
                        <tr>
                            <td>{{ $c->effective_on->format('d.m.Y') }}</td>
                            <td>
                                @if($c->member)
                                    <a href="{{ url('editMember/'.$c->member_id) }}#beitrag">
                                        {{ $c->member->display_name }}
                                    </a>
                                @else
                                    #{{ $c->member_id }}
                                @endif
                            </td>
                            <td>{{ $c->from_mitgliedsstatus ? \App\MemberType::nameFor($c->from_mitgliedsstatus) : "–" }} → {{ \App\MemberType::nameFor($c->to_mitgliedsstatus) }}</td>
                            <td>{{ $c->custom_beitrag !== null ? number_format($c->custom_beitrag, 2, ',', '.').' €' : '–' }}</td>
                            <td>
                                @if($c->status === 'scheduled') geplant
                                @elseif($c->status === 'applied') angewendet {{ $c->applied_at?->format('d.m.Y') }}
                                @else storniert
                                @endif
                                @if($c->isAutoConversion())
                                    <span class="ml-1 text-[11px] uppercase tracking-wide text-slate-400">automatisch</span>
                                @endif
                            </td>
                            <td>
                                @if($c->status === 'scheduled')
                                    <form method="POST" action="{{ route('contributionChanges.cancel', $c->id) }}" onsubmit="return confirm('Stornieren?');">
                                        @csrf
                                        <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs">Stornieren</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Keine Beitragsänderungen.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection
