<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Tests\IsolatedAccountTestCase;

/**
 * Verify opt-in partial navigation responses and full-SSR fallback behavior.
 */
class PartialNavigationTest extends IsolatedAccountTestCase
{
    /**
     * Normal GET requests without the partial header must continue returning full HTML SSR.
     */
    public function testDefaultRequestReturnsFullHtmlWithVaryHeader(): void
    {
        $response = $this->get('/resources');

        $response->assertStatus(200);
        $response->assertSee('<!DOCTYPE html>', false);
        $response->assertSee('id="ogamex-content"', false);
        $response->assertSee('id="menuTable"', false);
        $response->assertSee('id="planetList"', false);
        $this->assertStringContainsString('X-OGameX-Partial', (string) $response->headers->get('Vary'));
    }

    /**
     * Requests with X-OGameX-Partial: 1 return lean JSON with chrome metadata and no outer shell.
     */
    public function testPartialRequestReturnsJsonFragmentAndChrome(): void
    {
        $response = $this->withHeaders([
            'X-OGameX-Partial' => '1',
        ])->get('/research');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
        $this->assertStringContainsString('X-OGameX-Partial', (string) $response->headers->get('Vary'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $payload = $response->json();
        $this->assertIsArray($payload);
        $this->assertSame('research', $payload['body_id']);
        $this->assertSame('research', $payload['path']);
        $this->assertIsString($payload['html']);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $payload['html']);
        $this->assertStringContainsString('id="researchcomponent"', $payload['html']);

        $chrome = $payload['chrome'];
        $this->assertSame('research', $chrome['body_id']);
        $this->assertArrayHasKey('csrf_token', $chrome);
        $this->assertArrayHasKey('server_time_ms', $chrome);
        $this->assertArrayHasKey('planet', $chrome);
        $this->assertArrayHasKey('left_menu_jumpgate', $chrome);
        $this->assertArrayHasKey('badges', $chrome);
        $this->assertArrayHasKey('resources', $chrome);
        $this->assertArrayHasKey('attack_alert_html', $chrome);
        $this->assertArrayHasKey('planet_bar_html', $chrome);
        $this->assertArrayHasKey('metal', $chrome['resources']['resources']);
        $this->assertArrayHasKey('darkmatter', $chrome['resources']['resources']);
    }

    /**
     * Switching planets via ?cp= updates chrome planet metadata and planet-bar links to stay on the current route.
     */
    public function testPartialPlanetSwitchUpdatesChromeAndLinks(): void
    {
        $this->assertNotNull($this->secondPlanetService);
        $secondPlanetId = $this->secondPlanetService->getPlanetId();

        $response = $this->withHeaders([
            'X-OGameX-Partial' => '1',
        ])->get('/research?cp=' . $secondPlanetId);

        $response->assertStatus(200);
        $payload = $response->json();
        $this->assertSame($secondPlanetId, $payload['chrome']['planet']['id']);
        $this->assertStringContainsString('/research?cp=' . $secondPlanetId, $payload['chrome']['planet_bar_html']);
    }

    /**
     * Redirect responses (e.g. unauthenticated requests) must pass through untouched.
     */
    public function testUnauthenticatedPartialRequestStillRedirects(): void
    {
        Auth::logout();

        $response = $this->withHeaders([
            'X-OGameX-Partial' => '1',
        ])->get('/resources');

        $response->assertRedirect('/login');
    }

    /**
     * Phase 2 allow-listed routes also return valid partial JSON envelopes.
     */
    public function testPhase2RoutesReturnValidPartialResponses(): void
    {
        $routes = [
            '/fleet',
            '/galaxy',
            '/messages',
            '/alliance',
            '/options',
            '/characterclass',
            '/chat',
        ];

        foreach ($routes as $route) {
            $response = $this->withHeaders([
                'X-OGameX-Partial' => '1',
            ])->get($route);

            $response->assertStatus(200);
            $response->assertHeader('Content-Type', 'application/json');
            $payload = $response->json();
            $this->assertIsArray($payload);
            $this->assertStringNotContainsString('<!DOCTYPE html>', $payload['html']);
            $this->assertArrayHasKey('chrome', $payload);
        }

        // /fleet/movement redirects to /fleet when no active fleets exist; partial requests must preserve the 302.
        $this->withHeaders(['X-OGameX-Partial' => '1'])
            ->get('/fleet/movement')
            ->assertRedirect('/fleet');
    }

    /**
     * Updating resource settings recalculates energy/production immediately in the same request
     * and returns a partial JSON payload when X-OGameX-Partial: 1 is sent.
     */
    public function testResourceSettingsUpdateRecalculatesImmediatelyOverPartialAjax(): void
    {
        $this->planetSetObjectLevel('metal_mine', 5);
        $this->planetSetObjectLevel('solar_plant', 5);
        $this->planetService->updateResourceProductionStats();
        $energyBefore = $this->planetService->energy()->get();

        $response = $this->withHeaders([
            'X-OGameX-Partial' => '1',
        ])->post('/resources/settings', [
            'saveSettings' => 1,
            'last1' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
        $payload = $response->json();
        $this->assertIsArray($payload);
        $this->assertSame('resourceSettings', $payload['body_id']);
        $this->assertGreaterThan($energyBefore, $payload['chrome']['resources']['resources']['energy']['amount']);
    }

    /**
     * Disabling app.partial_nav_enabled forces full HTML SSR even when the partial header is sent.
     */
    public function testKillSwitchReturnsFullHtml(): void
    {
        config(['app.partial_nav_enabled' => false]);

        $response = $this->withHeaders([
            'X-OGameX-Partial' => '1',
        ])->get('/resources');

        $response->assertStatus(200);
        $response->assertSee('<!DOCTYPE html>', false);
    }
}
