<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Motor de Búsqueda Global Multi-Entidad con Filtros y Scroll Infinito
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = $request->query('type', 'all'); // 'all', 'libraries', 'items', 'users'
        $categorySlug = $request->query('category');
        $priceRange = $request->query('price_range', 'all'); // 'all', 'free', 'under_20', '20_to_50', 'over_50'
        $verifiedOnly = $request->boolean('verified_only');
        $sort = $request->query('sort', 'latest'); // 'latest', 'popular', 'price_asc', 'price_desc'

        $categories = Category::all();

        // 1. Query Base para Librerías (Products)
        $librariesQuery = Product::with(['user', 'category', 'subcategory'])
            ->whereIn('status', ['published', 'active']);

        if ($q !== '') {
            $librariesQuery->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('type_label', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($uq) use ($q) {
                        $uq->where('name', 'like', "%{$q}%")
                            ->orWhere('username', 'like', "%{$q}%");
                    });
            });
        }

        if ($categorySlug && $categorySlug !== 'all') {
            $librariesQuery->whereHas('category', fn ($cq) => $cq->where('slug', $categorySlug));
        }

        $this->applyPriceFilter($librariesQuery, $priceRange);

        if ($verifiedOnly) {
            $librariesQuery->whereHas('user', fn ($uq) => $uq->where('is_verified', true));
        }

        $this->applySorting($librariesQuery, $sort);

        // 2. Query Base para Ítems Individuales (ProductItems)
        $itemsQuery = ProductItem::with(['product.user', 'product.category'])
            ->where(function ($sub) {
                $sub->whereNull('status')->orWhereIn('status', ['published', 'active']);
            })
            ->whereHas('product', fn ($pq) => $pq->whereIn('status', ['published', 'active']));

        if ($q !== '') {
            $itemsQuery->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('type_label', 'like', "%{$q}%")
                    ->orWhereHas('product', function ($pq) use ($q) {
                        $pq->where('title', 'like', "%{$q}%")
                            ->orWhereHas('user', function ($uq) use ($q) {
                                $uq->where('name', 'like', "%{$q}%")
                                    ->orWhere('username', 'like', "%{$q}%");
                            });
                    });
            });
        }

        if ($categorySlug && $categorySlug !== 'all') {
            $itemsQuery->whereHas('product.category', fn ($cq) => $cq->where('slug', $categorySlug));
        }

        $this->applyPriceFilter($itemsQuery, $priceRange);

        if ($verifiedOnly) {
            $itemsQuery->whereHas('product.user', fn ($uq) => $uq->where('is_verified', true));
        }

        if ($sort === 'popular') {
            $itemsQuery->orderByDesc('downloads_count')->latest();
        } elseif ($sort === 'price_asc') {
            $itemsQuery->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $itemsQuery->orderBy('price', 'desc');
        } else {
            $itemsQuery->latest();
        }

        // 3. Query Base para Usuarios / Creadores (Users)
        $usersQuery = User::where('is_blocked', false)
            ->withCount(['products' => fn ($pq) => $pq->whereIn('status', ['published', 'active']), 'followers']);

        if ($q !== '') {
            $usersQuery->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('headline', 'like', "%{$q}%")
                    ->orWhere('bio', 'like', "%{$q}%");
            });
        }

        if ($verifiedOnly) {
            $usersQuery->where('is_verified', true);
        }

        if ($sort === 'popular') {
            $usersQuery->orderByDesc('followers_count');
        } else {
            $usersQuery->latest();
        }

        // Contadores globales para pestañas
        $counts = [
            'libraries' => (clone $librariesQuery)->count(),
            'items' => (clone $itemsQuery)->count(),
            'users' => (clone $usersQuery)->count(),
        ];
        $counts['total'] = $counts['libraries'] + $counts['items'] + $counts['users'];

        // Manejo de peticiones de Scroll Infinito vía AJAX
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Infinite-Scroll')) {
            return $this->handleInfiniteScrollResponse($type, $librariesQuery, $itemsQuery, $usersQuery);
        }

        // Obtención de resultados según la pestaña activa
        $libraries = null;
        $items = null;
        $users = null;

        if ($type === 'libraries') {
            $libraries = $librariesQuery->paginate(12)->withQueryString();
        } elseif ($type === 'items') {
            $items = $itemsQuery->paginate(15)->withQueryString();
        } elseif ($type === 'users') {
            $users = $usersQuery->paginate(12)->withQueryString();
        } else {
            // Pestaña "all" (Vista combinada con scroll infinito para librerías)
            $users = (clone $usersQuery)->take(4)->get();
            $items = (clone $itemsQuery)->take(6)->get();
            $libraries = $librariesQuery->paginate(9)->withQueryString();
        }

        return view('search.index', compact(
            'q',
            'type',
            'categorySlug',
            'priceRange',
            'verifiedOnly',
            'sort',
            'categories',
            'counts',
            'libraries',
            'items',
            'users'
        ));
    }

    private function applyPriceFilter($query, string $priceRange): void
    {
        match ($priceRange) {
            'free' => $query->where('price', 0),
            'under_20' => $query->where('price', '>', 0)->where('price', '<', 20),
            '20_to_50' => $query->where('price', '>=', 20)->where('price', '<=', 50),
            'over_50' => $query->where('price', '>', 50),
            default => null,
        };
    }

    private function applySorting($query, string $sort): void
    {
        match ($sort) {
            'popular' => $query->orderByDesc('sales_count')->latest(),
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };
    }

    private function handleInfiniteScrollResponse(string $type, $librariesQuery, $itemsQuery, $usersQuery): JsonResponse
    {
        if ($type === 'items') {
            $paginator = $itemsQuery->paginate(15)->withQueryString();
            $html = view('search.partials.item-cards', ['items' => $paginator])->render();
        } elseif ($type === 'users') {
            $paginator = $usersQuery->paginate(12)->withQueryString();
            $html = view('search.partials.user-cards', ['users' => $paginator])->render();
        } else {
            $perPage = $type === 'all' ? 9 : 12;
            $paginator = $librariesQuery->paginate($perPage)->withQueryString();
            $html = view('search.partials.library-cards', ['libraries' => $paginator])->render();
        }

        return response()->json([
            'html' => $html,
            'has_more' => $paginator->hasMorePages(),
            'next_page_url' => $paginator->nextPageUrl(),
            'current_page' => $paginator->currentPage(),
            'total' => $paginator->total(),
        ]);
    }
}
