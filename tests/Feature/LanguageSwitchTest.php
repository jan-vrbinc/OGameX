<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\App;
use OGame\Http\Middleware\Locale;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * Verify language switching supports French and persists the selection.
 */
class LanguageSwitchTest extends IsolatedAccountTestCase
{
    /**
     * French must be registered as a supported application locale.
     */
    public function testFrenchIsSupportedLocale(): void
    {
        $this->assertContains('fr', Locale::SUPPORTED_LOCALES);
    }

    /**
     * Switching language updates session, user preference, and French translations.
     */
    public function testSwitchToFrenchPersistsPreference(): void
    {
        $response = $this->get(route('language.switch', ['lang' => 'fr']));
        $response->assertRedirect();

        $this->assertSame('fr', session('locale'));

        $user = User::findOrFail($this->currentUserId);
        $this->assertSame('fr', $user->lang);

        App::setLocale('fr');
        $this->assertSame('Se connecter', __('t_external.login.btn'));
        $this->assertSame('Vue générale', __('t_overview.overview'));
    }

    /**
     * Ingame footer keeps Server Settings and Rules, and removes Help, Board, Legal, and language links.
     */
    public function testIngameFooterOnlyShowsCoreLinks(): void
    {
        $response = $this->get('/overview');
        $response->assertStatus(200);
        $response->assertSee(route('serversettings.overlay'), false);
        $response->assertSee(route('rules.ajax'), false);
        $response->assertDontSee('http://wiki.ogame.org/', false);
        $response->assertDontSee(route('legal.ajax'), false);
        $response->assertDontSee(route('language.switch', ['lang' => 'fr']), false);
        $response->assertDontSee('>Board</a>', false);
    }

    /**
     * Options page exposes the language combobox with all supported native labels.
     */
    public function testOptionsPageShowsLanguageCombobox(): void
    {
        $response = $this->get(route('options.index'));
        $response->assertStatus(200);
        $response->assertSee('id="languageSelect"', false);
        $response->assertSee('name="language"', false);
        foreach (Locale::LOCALE_LABELS as $code => $label) {
            $response->assertSee('value="' . $code . '"', false);
            $response->assertSee('>' . $label . '</option>', false);
        }
    }

    /**
     * Saving language in options updates session and user preference alongside other General settings.
     */
    public function testSavingLanguageInOptionsPersistsPreference(): void
    {
        $response = $this->post(route('options.save'), [
            'language' => 'fr',
            'espionage_probes_amount' => '7',
        ]);

        $response->assertRedirect(route('options.index'));
        $this->assertSame('fr', session('locale'));

        $user = User::findOrFail($this->currentUserId);
        $this->assertSame('fr', $user->lang);
        $this->assertSame(7, $user->espionage_probes_amount);
    }

    /**
     * Unsupported language submitted to options is ignored and keeps the current locale.
     */
    public function testSavingUnsupportedLanguageInOptionsIsIgnored(): void
    {
        $user = User::findOrFail($this->currentUserId);
        $user->lang = 'fr';
        $user->save();
        session()->put('locale', 'fr');

        $response = $this->post(route('options.save'), [
            'language' => 'xx',
        ]);

        $response->assertRedirect(route('options.index'));
        $this->assertSame('fr', session('locale'));
        $this->assertSame('fr', User::findOrFail($this->currentUserId)->lang);
    }
}
