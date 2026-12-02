<?php

namespace Tests\Feature\Georevo;

use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): void
    {
        // The User model has no canAccessPanel(); Filament only allows that in the local environment.
        config(['app.env' => 'local']);
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');
    }

    private function makeReview(array $data = []): Review
    {
        return Review::create($data + [
            'author' => 'Marc D.',
            'rating' => 5,
            'text_fr' => 'Très bon travail',
            'is_published' => true,
        ]);
    }

    private function validForm(array $data = []): array
    {
        return $data + ['author' => 'Anna K.', 'rating' => 5, 'source' => 'google', 'text_fr' => 'Super'];
    }

    public function test_api_returns_published_reviews_in_order(): void
    {
        $this->makeReview(['author' => 'Second', 'sort_order' => 2]);
        $this->makeReview(['author' => 'First', 'sort_order' => 1, 'reviewed_at' => '2026-11-20', 'source_url' => 'https://maps.google.com/x']);
        $this->makeReview(['author' => 'Hidden', 'is_published' => false]);

        $this->getJson('/api/reviews')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.author', 'First')
            ->assertJsonPath('data.0.rating', 5)
            ->assertJsonPath('data.0.source', 'google')
            ->assertJsonPath('data.0.source_url', 'https://maps.google.com/x')
            ->assertJsonPath('data.0.date', '2026-11-20')
            ->assertJsonPath('data.1.author', 'Second');
    }

    public function test_api_translates_and_falls_back_to_french(): void
    {
        $this->makeReview(['text_en' => 'Great work']);

        $this->getJson('/api/reviews?locale=en')->assertJsonPath('data.0.text', 'Great work');
        $this->getJson('/api/reviews?locale=de')->assertJsonPath('data.0.text', 'Très bon travail');
        $this->getJson('/api/reviews?locale=xx')->assertJsonPath('data.0.text', 'Très bon travail');
    }

    public function test_blank_translations_fall_back_to_french(): void
    {
        $this->makeReview(['text_en' => "  \n ", 'text_de' => '  Guter Service  ']);

        $this->getJson('/api/reviews?locale=en')->assertJsonPath('data.0.text', 'Très bon travail');
        $this->getJson('/api/reviews?locale=de')->assertJsonPath('data.0.text', 'Guter Service');
    }

    public function test_api_does_not_expose_internal_fields(): void
    {
        $this->makeReview();

        $keys = array_keys($this->getJson('/api/reviews')->json('data.0'));

        $this->assertEqualsCanonicalizing(
            ['author', 'author_title', 'rating', 'text', 'source', 'source_url', 'date'],
            $keys,
        );
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin/reviews')->assertRedirect('/admin/login');
    }

    public function test_admin_lists_and_creates_reviews_in_georevo_menu(): void
    {
        $this->signIn();
        $review = $this->makeReview();

        $this->get(ReviewResource::getUrl('index'))->assertOk();
        Livewire::test(ListReviews::class)->assertCanSeeTableRecords([$review]);

        Livewire::test(CreateReview::class)
            ->fillForm($this->validForm())
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Review::where('author', 'Anna K.')->firstOrFail();
        $this->assertTrue($created->is_published);
        $this->assertSame($review->sort_order + 1, $created->sort_order);

        $group = collect(Filament::getNavigation())->first(fn ($g) => $g->getLabel() === 'GeoRevo');
        $this->assertContains('Reviews', $group->getItems()->map->getLabel()->values()->all());
    }

    public function test_invalid_values_are_refused(): void
    {
        $this->signIn();

        Livewire::test(CreateReview::class)
            ->fillForm($this->validForm(['rating' => 9]))
            ->call('create')
            ->assertHasFormErrors(['rating']);

        Livewire::test(CreateReview::class)
            ->fillForm($this->validForm(['source_url' => 'javascript:alert(1)']))
            ->call('create')
            ->assertHasFormErrors(['source_url']);

        Livewire::test(CreateReview::class)
            ->fillForm($this->validForm(['text_fr' => '']))
            ->call('create')
            ->assertHasFormErrors(['text_fr']);

        $this->assertSame(0, Review::count());
    }
}
