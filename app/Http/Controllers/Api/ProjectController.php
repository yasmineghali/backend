<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = strtolower(substr((string) $request->query('locale', 'fr'), 0, 2));
        $locale = in_array($locale, Project::LOCALES, true) ? $locale : 'fr';

        $projects = Project::published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Project $project) => [
                'category' => $project->localized('category', $locale),
                'title' => $project->localized('title', $locale),
                'description' => $project->localized('description', $locale),
                'image_url' => $project->imageUrl(),
                // No French fallback for the alt text: the translated title is better than a French sentence.
                'image_alt' => $project->{"image_alt_{$locale}"} ?: $project->localized('title', $locale),
                'link' => $project->localized('link', $locale),
            ]);

        return response()->json(['data' => $projects]);
    }
}
