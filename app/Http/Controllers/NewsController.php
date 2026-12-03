<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    /**
     * Feed público de Noticias y Novedades
     */
    public function index(Request $request)
    {
        $category = $request->query('category');
        $search = $request->query('q');

        $query = News::published()->with('user')->latest('published_at');

        if ($category && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $news = $query->paginate(9)->withQueryString();
        $categories = News::published()->distinct()->pluck('category');
        $featured = News::published()->latest('published_at')->first();

        return view('news.index', compact('news', 'categories', 'category', 'featured'));
    }

    /**
     * Ver artículo completo de una noticia
     */
    public function show($slug)
    {
        $news = News::where('slug', $slug)->firstOrFail();

        // Si no está publicada, solo los administradores pueden previsualizarla
        if (!$news->is_published && (!auth()->check() || !auth()->user()->isAdmin())) {
            abort(404);
        }

        // Incrementar vistas
        $news->increment('views_count');

        // Noticias relacionadas
        $related = News::published()
            ->where('id', '!=', $news->id)
            ->where('category', $news->category)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('news.show', compact('news', 'related'));
    }
}
