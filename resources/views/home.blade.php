@extends('layouts.app')

@section('title', 'Dashboard · '.config('app.name', 'Vereinswerk'))
@section('heading', 'Dashboard')
@section('subheading', 'Willkommen zurück, '.$user->name)

@section('content')
<div class="mb-6 vw-panel overflow-hidden">
    <div class="vw-hero px-6 py-7 text-white">
        <p class="text-sm font-medium text-white/75">Heute im Vereinswerk</p>
        <h2 class="mt-1 max-w-2xl text-2xl font-semibold sm:text-3xl">
            Kennzahlen und To-dos auf einen Blick.
        </h2>
    </div>
</div>

<div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    <a href="{{ route('tasks') }}" class="vw-panel p-4 hover:border-vw-deep/40">
        <p class="text-xs uppercase tracking-wide text-slate-500">Offene Aufgaben</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $openTaskCount }}</p>
    </a>
    <a href="#pending-changes" class="vw-panel p-4 hover:border-vw-deep/40 {{ ($pendingChangeCount ?? 0) > 0 ? 'border-amber-300 bg-amber-50/60' : '' }}">
        <p class="text-xs uppercase tracking-wide text-slate-500">Selbstauskunft offen</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $pendingChangeCount ?? 0 }}</p>
    </a>
    <a href="{{ route('openItems') }}" class="vw-panel p-4 hover:border-vw-deep/40">
        <p class="text-xs uppercase tracking-wide text-slate-500">Offene Posten</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $openItemsCount }}</p>
    </a>
    <a href="{{ route('members') }}#neuanmeldungen" class="vw-panel p-4 hover:border-vw-deep/40">
        <p class="text-xs uppercase tracking-wide text-slate-500">Neuanmeldungen</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $pendingApprovals }}</p>
    </a>
    @if($sepaIbanChecks ?? true)
    <a href="{{ route('tasks') }}" class="vw-panel p-4 hover:border-vw-deep/40">
        <p class="text-xs uppercase tracking-wide text-slate-500">Ohne IBAN</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $missingIban }}</p>
    </a>
    @endif
    <a href="{{ route('tasks') }}" class="vw-panel p-4 hover:border-vw-deep/40">
        <p class="text-xs uppercase tracking-wide text-slate-500">Kündigungen nah</p>
        <p class="mt-1 text-2xl font-semibold text-vw-ink">{{ $upcomingCancellations }}</p>
    </a>
</div>

@if(($pendingChangeCount ?? 0) > 0)
<div id="pending-changes" class="mb-8 vw-panel p-5 border-amber-200">
    <div class="flex items-center justify-between gap-3">
        <h3 class="text-base font-semibold text-vw-ink">Selbstauskunft zur Freigabe</h3>
        <a href="{{ route('tasks') }}" class="text-sm text-vw-deep hover:underline">Aufgaben</a>
    </div>
    <p class="mt-1 text-sm text-slate-500">Mitglieder haben Stammdaten-/Kontaktänderungen eingereicht.</p>
    <ul class="mt-4 space-y-3">
        @foreach($pendingChanges as $change)
            <li class="rounded-lg border border-vw-line px-3 py-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="font-medium text-vw-ink">
                            @if($change->member)
                                <a href="{{ url('editMember/'.$change->member_id) }}" class="text-vw-deep hover:underline">
                                    {{ $change->member->display_name }}
                                </a>
                            @else
                                Mitglied #{{ $change->member_id }}
                            @endif
                        </div>
                        <div class="mt-0.5 text-xs text-slate-500">
                            eingereicht {{ $change->created_at?->format('d.m.Y H:i') }}
                            @if($change->person)
                                · durch {{ trim($change->person->vorname.' '.$change->person->nachname) }}
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ url('editMember/'.$change->member_id) }}" class="vw-btn vw-btn-ghost !py-1 !text-xs">Prüfen</a>
                        <form method="POST" action="{{ route('tasks.reviewChange', $change->id) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <button type="submit" class="vw-btn vw-btn-primary !py-1 !text-xs">Übernehmen</button>
                        </form>
                        <form method="POST" action="{{ route('tasks.reviewChange', $change->id) }}">
                            @csrf
                            <input type="hidden" name="decision" value="reject">
                            <button type="submit" class="vw-btn vw-btn-ghost !py-1 !text-xs">Ablehnen</button>
                        </form>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</div>
@endif

<div class="mb-8 grid gap-6 lg:grid-cols-2">
    <div class="vw-panel p-5">
        <div class="flex items-center justify-between gap-3">
            <h3 class="text-base font-semibold text-vw-ink">Aufgaben / Wiedervorlagen</h3>
            <a href="{{ route('tasks') }}" class="text-sm text-vw-deep hover:underline">alle</a>
        </div>
        <ul class="mt-4 space-y-3">
            @forelse($openTasks as $task)
                <li class="rounded-lg border border-vw-line px-3 py-2">
                    <div class="font-medium text-vw-ink">{{ $task->title }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">
                        @if($task->member)
                            <a href="{{ url('editMember/'.$task->member_id) }}" class="text-vw-deep hover:underline">{{ $task->member->display_name }}</a>
                            ·
                        @endif
                        {{ $task->due_on?->format('d.m.Y') ?: 'ohne Termin' }}
                    </div>
                </li>
            @empty
                <li class="text-sm text-slate-500">Keine offenen Aufgaben.</li>
            @endforelse
        </ul>
    </div>

    <div class="vw-panel p-5">
        <div class="flex items-center justify-between gap-3">
            <h3 class="text-base font-semibold text-vw-ink">Fehlgeschlagene / problematische Mails</h3>
            <a href="{{ route('dispatchCockpit') }}" class="text-sm text-vw-deep hover:underline">Cockpit</a>
        </div>
        <ul class="mt-4 space-y-3">
            @forelse($failedMails as $mail)
                <li class="rounded-lg border border-vw-line px-3 py-2">
                    <div class="font-medium text-vw-ink">
                        <a href="{{ url('showMail/'.$mail->id) }}" class="text-vw-deep hover:underline">{{ $mail->betreff }}</a>
                    </div>
                    <div class="mt-0.5 text-xs text-slate-500">
                        {{ $mail->created_at?->format('d.m.Y H:i') }}
                        · Status {{ $mail->status }}
                        @if(($mail->fail_count ?? 0) > 0)
                            · {{ $mail->fail_count }} Fehler
                        @endif
                    </div>
                </li>
            @empty
                <li class="text-sm text-slate-500">Keine Auffälligkeiten in den letzten 30 Tagen.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
