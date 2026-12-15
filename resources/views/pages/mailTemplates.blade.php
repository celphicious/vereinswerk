@extends('layouts.app')

@section('heading', 'Mail-Vorlagen')
@section('subheading', 'Wiederverwendbare E-Mail-Vorlagen')

@section('actions')
    <a class="vw-btn vw-btn-primary !py-2 !text-sm" href="{{ route('mailTemplates.create') }}">Neue Vorlage</a>
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('dispatch') }}">Zum Mailversand</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-mail.placeholders-hint context="dispatch" :open="false" title="Platzhalter für Vorlagen und Mailversand" />

    <x-form.section title="Vorlagen" description="Inhalt zwischen Header und Footer – Logo/Impressum unter Mailversand → Einstellungen." :collapsible="false">
        <div class="vw-table-wrap">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Kategorie</th>
                        <th>Betreff</th>
                        <th class="!w-32">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td>{{ $template->name }}</td>
                            <td>{{ \App\MailTemplate::categoryLabel($template->category) }}</td>
                            <td>{{ $template->subject }}</td>
                            <td>
                                <div class="vw-action-group">
                                    <a class="vw-action" href="{{ route('mailTemplates.edit', $template->id) }}" title="Bearbeiten" aria-label="Bearbeiten">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('mailTemplates.destroy', $template->id) }}" class="inline" onsubmit="return confirm('Vorlage löschen?')">
                                        @csrf
                                        <button type="submit" class="vw-action !border-0 !bg-transparent" title="Löschen" aria-label="Löschen">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-slate-500">Noch keine Vorlagen vorhanden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection
