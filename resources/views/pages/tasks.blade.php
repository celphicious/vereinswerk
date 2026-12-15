@extends('layouts.app')

@section('heading', 'Aufgaben & Wiedervorlagen')
@section('subheading', $openCount.' offene Aufgaben – für alle Admins sichtbar')

@section('actions')
    <form method="POST" action="{{ route('tasks.dataQuality') }}">
        @csrf
        <button type="submit" class="vw-btn vw-btn-ghost !py-2 !text-sm">Datenqualität prüfen</button>
    </form>
@endsection

@section('content')
@if(auth()->user()?->isFinanzwart())
<div class="mb-6 vw-panel overflow-hidden">
    <div class="border-b border-vw-line px-5 py-4">
        <h3 class="text-base font-semibold text-vw-ink">Aufgaben des Finanzwarts</h3>
        <p class="mt-1 text-sm text-slate-500">Rechnungsversände, die auf Freigabe warten. Die PDFs liegen in der Prüfansicht.</p>
    </div>
    <div class="vw-table-wrap">
        <table class="table table-bordered w-full">
            <thead>
                <tr>
                    <th>Eingereicht</th>
                    <th>Betreff</th>
                    <th>Jahr</th>
                    <th>Empfänger</th>
                    <th>Von</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($financeApprovals as $mail)
                    <tr>
                        <td>{{ optional($mail->submitted_at ?? $mail->created_at)->format('d.m.Y H:i') }}</td>
                        <td>{{ $mail->betreff }}</td>
                        <td>{{ $mail->billperiod ?: '–' }}</td>
                        <td>{{ $mail->rec_persons_count }}</td>
                        <td>{{ optional($mail->authorUser)->name ?? '–' }}</td>
                        <td class="whitespace-nowrap">
                            <a class="vw-btn vw-btn-ghost !py-1 !text-xs" href="{{ route('showMail', $mail->id) }}">Prüfen</a>
                            @if($mail->canBeApprovedBy(auth()->user()))
                                <form method="POST" action="{{ route('approveMail', $mail->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="vw-btn vw-btn-primary !py-1 !text-xs">Freigeben</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-sm text-slate-500">Keine offenen Finanzfreigaben.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="mb-4 flex flex-wrap gap-2">
    @foreach(['open' => 'Offen', 'done' => 'Erledigt', 'dismissed' => 'Verworfen', 'all' => 'Alle'] as $key => $label)
        <a href="{{ route('tasks', ['status' => $key]) }}"
           class="vw-btn {{ $status === $key ? 'vw-btn-primary' : 'vw-btn-ghost' }} !py-1.5 !text-sm">{{ $label }}</a>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-5">
    <div class="vw-panel p-5 lg:col-span-2">
        <h3 class="text-base font-semibold text-vw-ink">Neue Aufgabe</h3>
        <form method="POST" action="{{ route('tasks.store') }}" class="vw-form mt-3 space-y-3">
            @csrf
            <div>
                <label class="control-label" for="member_id">Mitglied (optional)</label>
                <select id="member_id" name="member_id" class="form-control selectpicker" data-live-search="true">
                    <option value="">— ohne Zuordnung —</option>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->display_name }} ({{ $member->mitgliedsnummer }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="control-label" for="title">Titel</label>
                <input id="title" name="title" class="form-control" required>
            </div>
            <div>
                <label class="control-label" for="body">Notiz</label>
                <textarea id="body" name="body" class="form-control" rows="3"></textarea>
            </div>
            <div>
                <label class="control-label" for="due_on">Fällig am</label>
                <input id="due_on" name="due_on" type="date" class="form-control">
            </div>
            <button type="submit" class="vw-btn vw-btn-primary">Anlegen</button>
        </form>
    </div>

    <div class="vw-panel overflow-hidden lg:col-span-3">
        <div class="vw-table-wrap">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Aufgabe</th>
                        <th>Mitglied</th>
                        <th>Fällig</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $task)
                        <tr>
                            <td>
                                <div class="font-medium text-vw-ink">{{ $task->title }}</div>
                                @if($task->body)
                                    <div class="mt-1 text-xs text-slate-500">{{ $task->body }}</div>
                                @endif
                                <div class="mt-1 text-[11px] uppercase tracking-wide text-slate-400">{{ $task->type }} · {{ $task->status }}</div>
                                @if(($task->meta['change_request'] ?? false) && $task->member_id)
                                    @php
                                        $pending = \App\MemberChangeRequest::where('member_id', $task->member_id)->where('status', 'pending')->latest()->first();
                                    @endphp
                                    @if($pending)
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <form method="POST" action="{{ route('tasks.reviewChange', $pending->id) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="approve">
                                                <button class="vw-btn vw-btn-primary !py-1 !text-xs">Änderung übernehmen</button>
                                            </form>
                                            <form method="POST" action="{{ route('tasks.reviewChange', $pending->id) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="reject">
                                                <button class="vw-btn vw-btn-ghost !py-1 !text-xs">Ablehnen</button>
                                            </form>
                                            <a class="vw-btn vw-btn-ghost !py-1 !text-xs" href="{{ url('editMember/'.$task->member_id) }}">Mitglied</a>
                                        </div>
                                    @endif
                                @endif
                                @if(($task->meta['action'] ?? null) === 'confirm_cancellation' && $task->status === 'open' && $task->member_id)
                                    <div class="mt-2">
                                        <form method="POST" action="{{ route('tasks.confirmCancellation', $task->id) }}"
                                              onsubmit="return confirm('Status auf ausgeschieden setzen und Austrittsmail senden?');">
                                            @csrf
                                            <button class="vw-btn vw-btn-primary !py-1 !text-xs">Kündigung bestätigen</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($task->member)
                                    <a href="{{ url('editMember/'.$task->member_id) }}" class="text-vw-deep hover:underline">
                                        {{ $task->member->display_name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $task->due_on?->format('d.m.Y') ?: '—' }}</td>
                            <td>
                                @if($task->status === 'open')
                                    <div class="flex items-center gap-1">
                                        <form method="POST" action="{{ route('tasks.resolve', $task->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="done">
                                            <button type="submit" class="vw-action" title="Erledigt">
                                                <i class="fas fa-check" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('tasks.resolve', $task->id) }}"
                                              onsubmit="return confirm('Aufgabe wirklich verwerfen?');">
                                            @csrf
                                            <input type="hidden" name="status" value="dismissed">
                                            <button type="submit" class="vw-action" title="Verwerfen">
                                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('tasks.reopen', $task->id) }}">
                                        @csrf
                                        <button type="submit" class="vw-action" title="Wieder öffnen">
                                            <i class="fas fa-undo" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-slate-500">Keine Aufgaben in dieser Ansicht.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $tasks->links() }}</div>
    </div>
</div>
@endsection
