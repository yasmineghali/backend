<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Imports the cards that were written by hand on the "Études de cas" pages.
 * Run once: php artisan db:seed --class=ProjectSeeder
 * Does nothing when projects already exist, so admin edits are never overwritten.
 */
class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        if (Project::exists()) {
            $this->command?->warn('Projects already exist, nothing imported.');

            return;
        }

        // All or nothing, so a failed run can simply be started again.
        DB::transaction(function () {
            foreach ($this->projects() as $position => $project) {
                $file = $project['image'];

                if (! Storage::disk('public')->put("projects/{$file}", file_get_contents(__DIR__."/images/projects/{$file}"))) {
                    throw new RuntimeException("Could not write projects/{$file} to the public disk.");
                }

                Project::create([
                    ...$project,
                    'image' => "projects/{$file}",
                    'sort_order' => $position + 1,
                    'is_published' => true,
                ]);
            }
        });
    }

    private function projects(): array
    {
        return [
            [
                'image' => 'projet-releve-hotel.jpg',
                'category_fr' => 'Photogrammétrie drone',
                'title_fr' => 'Contrôle de terrassement par drone',
                'description_fr' => "Suivi d'un chantier de terrassement par photogrammétrie drone, avec calcul des volumes de déblais et remblais à précision centimétrique.",
                'image_alt_fr' => 'Relevé au scanner laser 3D de la façade d’un hôtel',
                'category_en' => 'Drone photogrammetry',
                'title_en' => 'Earthworks control by drone',
                'description_en' => 'Monitoring of an earthworks site by drone photogrammetry, with cut and fill volumes calculated to centimetre accuracy.',
                'category_de' => 'Drohnenphotogrammetrie',
                'title_de' => 'Aushubkontrolle per Drohne',
                'description_de' => 'Begleitung eines Aushubs mittels Drohnenphotogrammetrie, mit Berechnung der Aushub- und Auffüllvolumen auf Zentimetergenauigkeit.',
            ],
            [
                'image' => 'modelisation-bim-complexe.jpg',
                'category_fr' => 'Modélisation BIM',
                'title_fr' => "Modélisation BIM d'un complexe",
                'description_fr' => "Modélisation BIM d'un ensemble multi-bâtiments à partir de relevés scanner 3D, livrée au format IFC pour intégration dans les outils de conception et de coordination.",
                'image_alt_fr' => "Modélisation BIM d'un complexe multi-bâtiments",
                'category_en' => 'BIM modelling',
                'title_en' => 'BIM modelling of a building complex',
                'description_en' => 'BIM modelling of a multi-building complex from 3D laser scans, delivered in IFC format for integration into design and coordination tools.',
                'image_alt_en' => 'BIM modelling of a multi-building complex',
                'category_de' => 'BIM-Modellierung',
                'title_de' => 'BIM-Modellierung eines Gebäudekomplexes',
                'description_de' => 'BIM-Modellierung eines Ensembles mehrerer Gebäude auf Basis von 3D-Laserscans, geliefert im IFC-Format zur Integration in Planungs- und Koordinationstools.',
                'image_alt_de' => 'BIM-Modellierung eines Gebäudekomplexes',
            ],
            [
                'image' => 'projet-releve-chantier.jpg',
                'category_fr' => 'Suivi de chantier',
                'title_fr' => 'Suivi de chantier par orthophotos',
                'description_fr' => "Suivi périodique d'un chantier par prises de vues aériennes, avec production d'orthophotos permettant de visualiser l'avancement des travaux dans le temps.",
                'image_alt_fr' => 'Relevé au scanner laser 3D dans un bâtiment en construction',
                'category_en' => 'Site monitoring',
                'title_en' => 'Site monitoring by orthophoto',
                'description_en' => 'Periodic site monitoring through aerial imagery, producing orthophotos that track construction progress over time.',
                'image_alt_en' => '3D laser scanning inside a building under construction',
                'category_de' => 'Baustellenüberwachung',
                'title_de' => 'Baustellenüberwachung per Orthofoto',
                'description_de' => 'Regelmässige Überwachung einer Baustelle durch Luftaufnahmen, mit Orthofotos zur Visualisierung des Baufortschritts über die Zeit.',
                'image_alt_de' => '3D-Laserscanning in einem Rohbau',
            ],
            [
                'image' => 'news-bimrevo-maprevo-2026.jpg',
                'category_fr' => 'Plateformes',
                'title_fr' => 'Développement de BIMREVO et MAPREVO',
                'description_fr' => "Développement continu de nos plateformes de visualisation en ligne\u{00A0}: BIMREVO pour la maquette numérique, MAPREVO pour le SIG 3D.",
                'image_alt_fr' => 'Visuels BIMREVO et MAPREVO côte à côte',
                'link_fr' => '/solutions-phares/',
                'category_en' => 'Platforms',
                'title_en' => 'Developing BIMREVO and MAPREVO',
                'description_en' => 'Ongoing development of our online visualisation platforms: BIMREVO for the digital model, MAPREVO for the 3D GIS.',
                'image_alt_en' => 'BIMREVO and MAPREVO visuals side by side',
                'link_en' => '/en/solutions/',
                'category_de' => 'Plattformen',
                'title_de' => 'Entwicklung von BIMREVO und MAPREVO',
                'description_de' => 'Laufende Weiterentwicklung unserer Online-Visualisierungsplattformen: BIMREVO für das digitale Modell, MAPREVO für das 3D-GIS.',
                'image_alt_de' => 'Bilder von BIMREVO und MAPREVO nebeneinander',
                'link_de' => '/de/loesungen/',
            ],
        ];
    }
}
