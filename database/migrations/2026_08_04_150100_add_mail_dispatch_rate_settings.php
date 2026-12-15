<?php

use Illuminate\Database\Migrations\Migration;
use App\Setting;

class AddMailDispatchRateSettings extends Migration
{
    public function up()
    {
        $defaults = [
            'mail_batch_enabled' => '0',
            'mail_batch_size' => '20',
            'mail_hourly_limit' => '0',
        ];

        foreach ($defaults as $key => $value) {
            if (!Setting::where('attribut', $key)->exists()) {
                $setting = new Setting();
                $setting->attribut = $key;
                $setting->wert = $value;
                $setting->save();
            }
        }
    }

    public function down()
    {
        Setting::whereIn('attribut', ['mail_batch_enabled', 'mail_batch_size', 'mail_hourly_limit'])->delete();
    }
}
