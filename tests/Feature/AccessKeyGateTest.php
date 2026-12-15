<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessKeyGateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Öffentliche Seiten (z. B. /createMember) lesen Einstellungen und Beitragsarten aus der Datenbank.
     * Bewusst NICHT per `$seed = true`: Bei SQLite :memory: wird nur einmal pro Prozess migriert, die Seed-Daten
     * würden dauerhaft (außerhalb der Test-Transaktion) in der DB bleiben und alle späteren Tests verfälschen.
     * Das Seeden in setUp läuft innerhalb der Transaktion und wird zurückgerollt.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_gate_is_disabled_without_access_key(): void
    {
        config(['app.access_key' => null]);

        $this->get('/login')->assertOk();
    }

    public function test_protected_pages_are_forbidden_without_key(): void
    {
        config(['app.access_key' => 'geheim']);

        $this->get('/login')->assertForbidden();
    }

    public function test_key_in_query_grants_access_for_the_session(): void
    {
        config(['app.access_key' => 'geheim']);

        $this->get('/login?key=geheim')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_wrong_key_is_rejected(): void
    {
        config(['app.access_key' => 'geheim']);

        $this->get('/login?key=falsch')->assertForbidden();
    }

    public function test_public_routes_stay_reachable_with_active_gate(): void
    {
        config(['app.access_key' => 'geheim']);

        $gateMessage = 'Dieser Bereich ist geschützt';

        // Die Selbstauskunft antwortet bei ungültigem Token selbst mit 403 (eigene Seite) – entscheidend ist,
        // dass nicht das Gate dazwischenfunkt.
        $this->assertStringNotContainsString($gateMessage, $this->get('/selbstauskunft/unbekannt')->getContent());
        $this->assertStringNotContainsString($gateMessage, $this->get('/createMember')->getContent());
        $this->assertStringNotContainsString($gateMessage, $this->get('/reload-captcha')->getContent());
    }
}
