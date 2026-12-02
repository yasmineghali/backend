<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = strtolower(substr((string) $request->query('locale', 'fr'), 0, 2));
        $locale = in_array($locale, Review::LOCALES, true) ? $locale : 'fr';

        $reviews = Review::published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Review $review) => [
                'author' => $review->author,
                'author_title' => $review->author_title,
                'rating' => $review->rating,
                'text' => $review->localizedText($locale),
                'source' => $review->source,
                'source_url' => $review->source_url,
                'date' => $review->reviewed_at?->toDateString(),
            ]);

        return response()->json(['data' => $reviews]);
    }
}
