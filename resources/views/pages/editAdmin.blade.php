@extends('layouts.app')

@section('heading', 'Admin bearbeiten')
@section('subheading', 'Zugang aktualisieren')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('admins') }}">Zur Liste</a>
@endsection

@push('headscript')
<script>
$(document).ready(function() {
    $("#show_hide_password span").on('click', function(event) {
        event.preventDefault();
        if($('#show_hide_password input').attr("type") == "text"){
            $('#show_hide_password input').attr('type', 'password');
            $('#show_hide_password i').addClass("fa-eye-slash").removeClass("fa-eye");
        }else if($('#show_hide_password input').attr("type") == "password"){
            $('#show_hide_password input').attr('type', 'text');
            $('#show_hide_password i').removeClass("fa-eye-slash").addClass("fa-eye");
        }
    });

    $("#show_hide_password_r span").on('click', function(event) {
        event.preventDefault();
        if($('#show_hide_password_r input').attr("type") == "text"){
            $('#show_hide_password_r input').attr('type', 'password');
            $('#show_hide_password_r i').addClass("fa-eye-slash").removeClass("fa-eye");
        }else if($('#show_hide_password_r input').attr("type") == "password"){
            $('#show_hide_password_r input').attr('type', 'text');
            $('#show_hide_password_r i').removeClass("fa-eye-slash").addClass("fa-eye");
        }
    });
});
</script>
@endpush

@section('content')
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\AdminController::class, 'doEdit'],['id'=>$admin->id]) }}">
    @csrf

    <x-form.section title="Kontodaten" :collapsible="false">
        <div class="form-group">
            <label class="control-label" for="name">Name</label>
            <input id="name" name="name" type="text" class="form-control input-md" value="{{ $admin->name }}">
        </div>
        <div class="form-group">
            <label class="control-label" for="email">E-Mail</label>
            <input id="email" name="email" type="email" class="form-control input-md" required="required" value="{{ $admin->email }}">
        </div>
        <div class="form-group">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_finanzwart" value="1" class="rounded border-vw-line" @checked($admin->is_finanzwart)>
                <span>Finanzwart (gibt Rechnungsversände frei)</span>
            </label>
            <p class="mt-1 text-xs text-slate-500">Es kann nur einen Finanzwart geben – beim Speichern wird das Flag bei anderen Admins entfernt.</p>
        </div>
    </x-form.section>

    <x-form.section title="Passwort" description="Leer lassen, wenn das Passwort nicht geändert werden soll." tip="Beide Felder müssen übereinstimmen.">
        <div class="form-group">
            <label class="control-label" for="password">Passwort</label>
            <div class="input-group max-w-xl" id="show_hide_password">
                <input class="pass_show form-control input-md" name="password" id="password" type="password">
                <div class="input-group-append">
                    <span style="cursor: pointer;" class="input-group-text">
                        <i class="fa fa-eye-slash"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label" for="password_confirmation">Passwort wiederholen</label>
            <div class="input-group max-w-xl" id="show_hide_password_r">
                <input class="pass_show form-control input-md" name="password_confirmation" id="password_confirmation" type="password">
                <div class="input-group-append">
                    <span style="cursor: pointer;" class="input-group-text">
                        <i class="fa fa-eye-slash" aria-hidden="true"></i>
                    </span>
                </div>
            </div>
        </div>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Admin aktualisieren</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('admins') }}">Abbrechen</a>
        <a class="vw-btn vw-btn-danger" href="{{ action([\App\Http\Controllers\AdminController::class, 'delete'],['id'=>$admin->id]) }}">Löschen</a>
    </x-form.actions>
</form>
@endsection
