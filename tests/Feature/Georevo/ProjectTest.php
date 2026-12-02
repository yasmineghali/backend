<?php

namespace Tests\Feature\Georevo;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\ProjectSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): void
    {
        // The User model has no canAccessPanel(); Filament only allows that in the local environment.
        config(['app.env' => 'local']);
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');
    }

    private function makeProject(array $data = []): Project
    {
        return Project::create($data + ['title_fr' => 'Titre', 'description_fr' => 'Texte', 'is_published' => true]);
    }

    public function test_api_returns_published_projects_in_order(): void
    {
        $this->makeProject(['title_fr' => 'Second', 'sort_order' => 2]);
        $this->makeProject(['title_fr' => 'First', 'sort_order' => 1]);
        $this->makeProject(['title_fr' => 'Hidden', 'is_published' => false]);

        $this->getJson('/api/projects')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'First')
            ->assertJsonPath('data.1.title', 'Second');
    }

    public function test_api_translates_and_falls_back_to_french(): void
    {
        $this->makeProject(['title_de' => 'Titel']);

        $this->getJson('/api/projects?locale=de')
            ->assertJsonPath('data.0.title', 'Titel')
            ->assertJsonPath('data.0.description', 'Texte')
            ->assertJsonPath('data.0.image_alt', 'Titel');
    }

    public function test_blank_translations_fall_back_to_french(): void
    {
        $this->makeProject(['title_en' => '   ', 'description_en' => "\n", 'title_de' => ' Titel ']);

        $this->getJson('/api/projects?locale=en')
            ->assertJsonPath('data.0.title', 'Titre')
            ->assertJsonPath('data.0.description', 'Texte');
        $this->getJson('/api/projects?locale=de')->assertJsonPath('data.0.title', 'Titel');
    }

    public function test_french_alt_text_is_not_used_on_other_languages(): void
    {
        $this->makeProject(['title_de' => 'Titel', 'image_alt_fr' => 'Texte alternatif']);

        $this->getJson('/api/projects?locale=de')->assertJsonPath('data.0.image_alt', 'Titel');
        $this->getJson('/api/projects?locale=fr')->assertJsonPath('data.0.image_alt', 'Texte alternatif');
    }

    public function test_backslash_links_are_refused(): void
    {
        $this->signIn();

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'X', 'description_fr' => 'Y', 'link_fr' => '/\\example.com'])
            ->call('create')
            ->assertHasFormErrors(['link_fr']);

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'X', 'description_fr' => 'Y', 'link_fr' => '/solutions-phares/'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_seeder_imports_once(): void
    {
        Storage::fake('public');

        $this->seed(ProjectSeeder::class);
        $this->seed(ProjectSeeder::class);

        $this->assertSame(4, Project::count());
        Storage::disk('public')->assertExists('projects/modelisation-bim-complexe.jpg');
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin/projects')->assertRedirect('/admin/login');
    }

    public function test_admin_lists_and_creates_projects_in_georevo_menu(): void
    {
        $this->signIn();
        $project = $this->makeProject();

        $this->get(ProjectResource::getUrl('index'))->assertOk();
        Livewire::test(ListProjects::class)->assertCanSeeTableRecords([$project]);

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'Nouveau', 'description_fr' => 'Desc'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($project->sort_order + 1, (int) Project::where('title_fr', 'Nouveau')->value('sort_order'));

        $group = collect(Filament::getNavigation())->first(fn ($g) => $g->getLabel() === 'GeoRevo');
        $this->assertContains('Projects', $group->getItems()->map->getLabel()->values()->all());
    }

    public function test_unsafe_links_are_refused(): void
    {
        $this->signIn();

        Livewire::test(CreateProject::class)
            ->fillForm(['title_fr' => 'X', 'description_fr' => 'Y', 'link_fr' => 'javascript:alert(1)'])
            ->call('create')
            ->assertHasFormErrors(['link_fr']);
    }
}
