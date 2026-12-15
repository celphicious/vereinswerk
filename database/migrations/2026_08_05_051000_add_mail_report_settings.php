<?php

use App\Setting;
use Illuminate\Database\Migrations\Migration;

class AddMailReportSettings extends Migration
{
    public function up()
    {
        $defaults = [
            'mail_test_mode' => '0',
            // Bestehendes Verhalten: Statusbericht nur bei Rechnungsanhang
            'mail_status_report_scope' => 'invoices',
        ];

        foreach ($defaults as $key => $value) {
            if (! Setting::where('attribut', $key)->exists()) {
                $setting = new Setting();
                $setting->attribut = $key;
                $setting->wert = $value;
                $setting->save();
            }
        }
    }

    public function down()
    {
        Setting::whereIn('attribut', ['mail_test_mode', 'mail_status_report_scope'])->delete();
    }
}
