<?php

namespace Tests\Feature\Georevo;

use App\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\User;
use App\Services\DeepLTranslator;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TranslateTest extends TestCase
{
    use RefreshDatabase;

    private const FREE_KEY = 'test-key:fx';

    protected function setUp(): void
    {
        parent::setUp();

        // The User model has no canAccessPanel(); Filament only allows that in the local environment.
        config(['app.env' => 'local', 'services.deepl.key' => self::FREE_KEY]);
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');
    }

    private function translateButton(): TestAction
    {
        return TestAction::make('translateFromFrench')->schemaComponent('translate', schema: 'form');
    }

    /** Fake DeepL: "EN:" prefix for English, "Straße" prefix for German (to check ß -> ss). */
    private function fakeDeepL(): void
    {
        Http::fake(function (Request $request) {
            $prefix = $request['target_lang'] === 'DE' ? 'Straße ' : 'EN: ';

            return Http::response([
                'translations' => array_map(fn ($text) => ['text' => $prefix.$text], $request['text']),
            ]);
        });
    }

    public function test_project_fields_are_filled_without_touching_hand_written_text_or_links(): void
    {
        $this->fakeDeepL();

        Livewire::test(CreateProject::class)
            ->fillForm([
                'category_fr' => 'Drone',
                'title_fr' => 'Titre',
                'description_fr' => 'Texte',
                'link_fr' => '/solutions-phares/',
                'title_en' => 'My own title',
            ])
            ->callAction($this->translateButton())
            ->assertFormSet([
                'category_en' => 'EN: Drone',
                'title_en' => 'My own title',
                'description_en' => 'EN: Texte',
                'category_de' => 'Strasse Drone',
                'title_de' => 'Strasse Titre',
                'description_de' => 'Strasse Texte',
                'image_alt_en' => null,
                'link_en' => null,
                'link_de' => null,
            ])
            ->assertNotified();

        // One request per language, to the free endpoint, with the key in the header.
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api-free.deepl.com/v2/translate'
            && $r->hasHeader('Authorization', 'DeepL-Auth-Key '.self::FREE_KEY)
            && $r['source_lang'] === 'FR'
            && in_array($r['target_lang'], ['EN-GB', 'DE'], true)
            && ! isset($r['tag_handling']));
    }

    public function test_news_html_content_keeps_its_tags(): void
    {
        $this->fakeDeepL();

        $component = Livewire::test(CreateNewsPost::class)
            ->fillForm([
                'title_fr' => 'R&D chez nous',
                'content_fr' => '<p>Bonjour <strong>monde</strong></p>',
            ])
            ->callAction($this->translateButton());

        $data = $component->get('data');
        $this->assertSame('EN: R&D chez nous', $data['title_en']);
        // The editor stores a TipTap document: <strong> comes back as a "bold" mark.
        $content = json_encode($data['content_en']);
        $this->assertStringContainsString('"bold"', $content);
        $this->assertStringContainsString('Bonjour', $content);

        Http::assertSent(fn (Request $r) => $r['tag_handling'] === 'html'
            && in_array('R&amp;D chez nous', $r['text'], true));
    }

    public function test_an_api_error_leaves_the_form_unchanged(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Quota exceeded'], 456)]);

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'Titre', 'description_fr' => 'Texte'])
            ->callAction($this->translateButton())
            ->assertFormSet(['title_en' => null, 'title_de' => null, 'description_en' => null])
            ->assertNotified('Translation failed');
    }

    public function test_no_call_without_a_key(): void
    {
        config(['services.deepl.key' => null]);
        Http::fake();

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'Titre', 'description_fr' => 'Texte'])
            ->callAction($this->translateButton())
            ->assertFormSet(['title_en' => null])
            ->assertNotified('Translation failed');

        Http::assertNothingSent();
    }

    public function test_paid_keys_use_the_paid_endpoint_and_the_key_is_never_in_messages(): void
    {
        config(['services.deepl.key' => 'secret-paid-key']);
        Http::fake(['*' => Http::response([], 403)]);

        try {
            app(DeepLTranslator::class)->translate(['title' => 'Titre'], 'en');
            $this->fail('An exception was expected.');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('secret-paid-key', $e->getMessage());
        }

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.deepl.com/v2/translate');
    }
}
