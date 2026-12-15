@extends('layouts.app')

@section('heading', 'Vorlage bearbeiten')
@section('subheading', $template->name)

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('mailTemplates') }}">Zurück zur Liste</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <form method="POST" action="{{ route('mailTemplates.update', $template->id) }}" class="vw-form">
        @csrf
        <x-form.section title="Stammdaten" :collapsible="false">
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="vw-label">Name</label>
                    <input class="vw-input" name="name" value="{{ old('name', $template->name) }}" required>
                </div>
                <div>
                    <label class="vw-label">Kategorie</label>
                    <select class="vw-input" name="category">
                        @foreach(['allgemein','mitglied','veranstaltung','rechnung','mahnung','newsletter'] as $cat)
                            <option value="{{ $cat }}" @selected(old('category', $template->category) === $cat)>{{ \App\MailTemplate::categoryLabel($cat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <label class="vw-label">Betreff</label>
                <input class="vw-input" name="subject" value="{{ old('subject', $template->subject) }}" required>
            </div>
            <x-mail.placeholders-hint context="dispatch" :open="false" class="mt-4" title="Platzhalter für Betreff und Inhalt" />
            @include('pages.mailTemplatesDocuments')
        </x-form.section>

        <x-form.section title="Inhalt" description="Nur Content zwischen Header und Footer. Platzhalter werden beim Versand je Empfänger ersetzt." :collapsible="false" class="mt-4">
            <x-mail.unlayer-editor
                :initial-design="$initialDesign"
                min-height="700px"
                class="mt-2"
            />
        </x-form.section>

        <x-form.actions>
            <button type="submit" class="vw-btn vw-btn-primary">Speichern</button>
            <a class="vw-btn vw-btn-ghost" href="{{ route('mailTemplates') }}">Abbrechen</a>
        </x-form.actions>
    </form>
</div>
@endsection
