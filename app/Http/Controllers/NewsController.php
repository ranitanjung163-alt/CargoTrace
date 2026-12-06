<?php

namespace App\Http\Controllers;

use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(
        protected NewsService $newsService
    ) {}

    /**
     * Display the Real-Time Global News page.
     */
    public function index(Request $request): View
    {
        $categories = $this->newsService->getCategories();
        $category = (string) $request->input('category', 'world');
        if (! array_key_exists($category, $categories)) {
            $category = 'world';
        }

        $search = trim((string) $request->input('q', ''));
        $news = $this->newsService->getNews($category, $search !== '' ? $search : null);

        return view('news.index', [
            'categories' => $categories,
            'activeCategory' => $category,
            'search' => $search,
            'news' => $news,
        ]);
    }

    /**
     * Return live worldwide news feed as JSON for category switching, searching, and live refresh.
     */
    public function feed(Request $request): JsonResponse
    {
        $categories = array_keys($this->newsService->getCategories());

        $validated = $request->validate([
            'category' => ['nullable', 'string', 'in:' . implode(',', $categories)],
            'q' => ['nullable', 'string', 'max:120'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $category = $validated['category'] ?? 'world';
        $search = isset($validated['q']) ? trim($validated['q']) : null;
        $forceRefresh = (bool) ($validated['refresh'] ?? false);

        $payload = $this->newsService->getNews($category, $search !== '' ? $search : null, $forceRefresh);

        return response()->json($payload, $payload['status'] === 'unavailable' ? 503 : 200);
    }
}
