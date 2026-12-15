<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
         // Mitgliedsarten: System-Typen (DB/KR/NEU) + Vorlage "allgemein" (idempotent; die Migration legt sie bei
         // leerer Installation bereits an).
         $presets = app(\App\Services\MemberTypePresetService::class);
         $presets->ensureSystemTypes();
         if (!\App\MemberType::query()->membership()->exists()) {
             $presets->apply('allgemein');
         }

         $this->call([
             UserSeeder::class,
             MemberSeeder::class,
             PersonSeeder::class,
             SettingSeeder::class
         ]);
    }
}
