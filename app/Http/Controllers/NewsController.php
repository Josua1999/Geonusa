<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    /**
     * Display a listing of news and regulatory updates.
     */
    public function index(Request $request): Response
    {
        $query = NewsArticle::query()
            ->with(['dataSource']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $articles = $query->orderBy('published_at', 'desc')->paginate(9)->withQueryString();

        $featured = NewsArticle::where('is_featured', true)
            ->orderBy('published_at', 'desc')
            ->take(2)
            ->get();

        $categories = NewsArticle::selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category');

        return Inertia::render('Public/News', [
            'articles' => $articles,
            'featured' => $featured,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category']),
        ]);
    }

    /**
     * Display the specified news article.
     */
    public function show(NewsArticle $newsArticle): Response
    {
        $newsArticle->load(['dataSource']);

        $recentArticles = NewsArticle::where('id', '!=', $newsArticle->id)
            ->orderBy('published_at', 'desc')
            ->take(3)
            ->get(['id', 'title', 'slug', 'category', 'published_at']);

        return Inertia::render('Public/NewsDetail', [
            'article' => $newsArticle,
            'recentArticles' => $recentArticles,
        ]);
    }
}

