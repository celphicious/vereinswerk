<?php

namespace App\Providers;

use App\Support\MailSettings;
use Illuminate\Support\ServiceProvider;

/**
 * Überschreibt die Mail-Konfiguration beim Start mit den in der Datenbank gespeicherten Einstellungen
 * (Setup-Assistent bzw. Systemeinstellungen). Siehe App\Support\MailSettings.
 */
class RuntimeMailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        MailSettings::applyStored();
    }
}
