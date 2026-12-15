<?php

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * ACHTUNG: Demo-Zugang nur für Entwicklung und Tests (admin@example.org / password).
     * In produktiven Installationen vor dem Einsatz ändern bzw. löschen.
     *
     * @return void
     */
    public function run()
    {
        DB::table('users')->insert([
            ['name' => 'Demo Admin', 'email' => 'admin@example.org', 'password' => Hash::make('password')],
        ]);
    }
}
