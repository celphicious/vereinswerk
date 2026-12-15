@extends('layouts.app')

@section('heading', 'Neue Mail-Vorlage')
@section('subheading', 'Vorlage mit Unlayer-Editor anlegen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('mailTemplates') }}">Zurück zur Liste</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <form method="POST" action="{{ route('mailTemplates.store') }}" class="vw-form">
        @csrf
        <x-form.section title="Stammdaten" :collapsible="false">
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="vw-label">Name</label>
                    <input class="vw-input" name="name" value="{{ old('name') }}" required>
                </div>
                <div>
                    <label class="vw-label">Kategorie</label>
                    <select class="vw-input" name="category">
                        @foreach(['allgemein','mitglied','veranstaltung','rechnung','mahnung','newsletter'] as $cat)
                            <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ \App\MailTemplate::categoryLabel($cat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <label class="vw-label">Betreff</label>
                <input class="vw-input" name="subject" value="{{ old('subject') }}" required placeholder="z. B. Ihre Beitragsrechnung @{{jahr}}">
            </div>
            <x-mail.placeholders-hint context="dispatch" :open="false" class="mt-4" title="Platzhalter für Betreff und Inhalt" />
            @include('pages.mailTemplatesDocuments')
        </x-form.section>

        <x-form.section title="Inhalt" description="Nur der Textteil zwischen Header und Footer. Logo und Impressum kommen aus den Mailversand-Einstellungen." :collapsible="false" class="mt-4">
            <x-mail.unlayer-editor
                :initial-design="\App\Services\UnlayerDesignHelper::textDesign('Sehr geehrte/r {{anrede}} {{nachname}},')"
                min-height="700px"
                class="mt-2"
            />
        </x-form.section>

        <x-form.actions>
            <button type="submit" class="vw-btn vw-btn-primary">Vorlage anlegen</button>
            <a class="vw-btn vw-btn-ghost" href="{{ route('mailTemplates') }}">Abbrechen</a>
        </x-form.actions>
    </form>
</div>
@endsection
