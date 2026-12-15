<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Token für den Web-Setup-Assistenten
    |--------------------------------------------------------------------------
    |
    | Der Installer schreibt SETUP_TOKEN in die .env und zeigt am Ende den Link
    | <APP_URL>/setup?token=<SETUP_TOKEN> an. Ohne gültiges Token ist /setup nur
    | in der lokalen Entwicklung (APP_ENV=local) erreichbar, solange noch kein
    | Benutzer existiert. Nach Abschluss ist der Assistent dauerhaft gesperrt
    | (Setting "setup_completed_at" in der Datenbank).
    |
    */

    'token' => env('SETUP_TOKEN'),

];
