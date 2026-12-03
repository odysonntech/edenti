<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Services\NotificationService;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminNewsController extends Controller
{
    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido para administradores.');
        }
    }

    /**
     * Listado administrativo de noticias
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();

        $query = News::with('user')->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('title', 'like', "%{$q}%")
                ->orWhere('category', 'like', "%{$q}%");
        }

        $news = $query->paginate(15)->withQueryString();

        return view('admin.news.index', compact('news'));
    }

    /**
     * Formulario para redactar una noticia
     */
    public function create()
    {
        $this->ensureAdmin();
        $news = new News;

        return view('admin.news.form', compact('news'));
    }

    /**
     * Guardar nueva noticia
     */
    public function store(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
            'notify_users' => ['nullable', 'boolean'],
        ]);

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = MediaStorage::storePublic($request->file('cover_image'), 'news/covers');
        }

        $isPublished = $request->boolean('is_published', true);

        $news = News::create([
            'user_id' => auth()->id(),
            'title' => $request->title,
            'slug' => Str::slug($request->title).'-'.Str::random(5),
            'category' => $request->category,
            'excerpt' => $request->excerpt,
            'content' => $request->content,
            'cover_image_path' => $coverPath,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        // Si se marcó notificar a todos los usuarios
        if ($request->boolean('notify_users') && $isPublished) {
            NotificationService::broadcastAll(
                'news',
                "Novedad: {$news->title}",
                $news->excerpt ?: Str::limit(strip_tags($news->content), 120),
                route('news.show', $news->slug),
                'newspaper',
                ['news_id' => $news->id]
            );
        }

        return redirect()->route('admin.news.index')->with('status', "La noticia '{$news->title}' ha sido creada exitosamente.");
    }

    /**
     * Formulario de edición
     */
    public function edit(News $news)
    {
        $this->ensureAdmin();

        return view('admin.news.form', compact('news'));
    }

    /**
     * Actualizar noticia existente
     */
    public function update(Request $request, News $news)
    {
        $this->ensureAdmin();

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('cover_image')) {
            MediaStorage::deletePublic($news->cover_image_path);
            $news->cover_image_path = MediaStorage::storePublic($request->file('cover_image'), 'news/covers');
        }

        $wasPublished = $news->is_published;
        $isPublished = $request->boolean('is_published');

        $news->title = $request->title;
        $news->category = $request->category;
        $news->excerpt = $request->excerpt;
        $news->content = $request->content;
        $news->is_published = $isPublished;

        if (! $wasPublished && $isPublished && ! $news->published_at) {
            $news->published_at = now();
        }

        $news->save();

        return redirect()->route('admin.news.index')->with('status', "La noticia '{$news->title}' ha sido actualizada.");
    }

    /**
     * Alternar estado publicado/borrador
     */
    public function toggle(News $news)
    {
        $this->ensureAdmin();

        $news->is_published = ! $news->is_published;
        if ($news->is_published && ! $news->published_at) {
            $news->published_at = now();
        }
        $news->save();

        $state = $news->is_published ? 'publicada' : 'en borrador';

        return back()->with('status', "La noticia ahora está {$state}.");
    }

    /**
     * Eliminar noticia
     */
    public function destroy(News $news)
    {
        $this->ensureAdmin();

        $title = $news->title;
        MediaStorage::deletePublic($news->cover_image_path);
        $news->delete();

        return redirect()->route('admin.news.index')->with('status', "La noticia '{$title}' ha sido eliminada.");
    }
}
