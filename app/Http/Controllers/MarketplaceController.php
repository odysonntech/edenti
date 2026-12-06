<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\UserInteraction;
use App\Services\RecommendationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function __construct(
        private readonly RecommendationService $recommendations
    ) {}

    /**
     * Pantalla principal (Home) del Marketplace estilo edenti.
     */
    public function index(Request $request)
    {
        // Compatibilidad con URLs antiguas (?sort=trends o ?category=...)
        if ($request->query('sort') === 'trends') {
            return $this->trends($request);
        }

        if ($request->filled('category')) {
            $cat = (string) $request->query('category');

            return $this->catalog($request, $cat === 'all' ? null : $cat);
        }

        $categories = Category::all();
        $selectedCategory = null;
        $search = $request->query('q');

        // Últimas 5 librerías publicadas para el carrusel hero
        $heroProducts = Product::with(['user', 'category'])
            ->where('status', 'published')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $heroProduct = $heroProducts->first();

        // Lista de Sounds
        $sounds = Product::with(['user', 'category'])
            ->where('status', 'published')
            ->where(function (Builder $q) {
                $q->where('type_label', 'Sound')
                    ->orWhere('type_label', 'Music')
                    ->orWhereHas('category', function (Builder $cq) {
                        $cq->where('slug', 'sounds')->orWhere('slug', 'music');
                    });
            })
            ->latest()
            ->take(8)
            ->get();

        // Galería de Images
        $images = Product::with(['user', 'category'])
            ->where('status', 'published')
            ->where(function (Builder $q) {
                $q->where('type_label', 'like', '%image%')
                    ->orWhereHas('category', function (Builder $cq) {
                        $cq->where('slug', 'image');
                    });
            })
            ->latest()
            ->take(6)
            ->get();

        // Carrusel de seguidos en Home (Deshabilitado temporalmente)
        // $followedCreators = auth()->check()
        //     ? $this->followedCreatorsFor(auth()->user())
        //     : collect();
        $followedCreators = collect();

        $feedFilters = [
            'type' => (string) $request->query('type', 'all'),
            'category' => (string) $request->query('feed_category', 'all'),
            'price' => (string) $request->query('price', 'all'),
            'sort' => (string) $request->query('feed_sort', 'for_you'),
            'q' => (string) $request->query('feed_q', ''),
        ];

        $initialFeed = $this->recommendations->homeFeed(
            auth()->user(),
            $request->session()->getId(),
            $feedFilters,
            1,
            12
        );

        return view('marketplace.index', compact(
            'categories',
            'selectedCategory',
            'search',
            'heroProducts',
            'heroProduct',
            'sounds',
            'images',
            'followedCreators',
            'feedFilters',
            'initialFeed'
        ));
    }

    /**
     * Pestaña "Trends": Ranking en vivo de librerías en tendencia (ventas + me gusta).
     */
    public function trends(Request $request)
    {
        $selectedCategory = $request->query('category', 'all');
        $metric = $request->query('metric', 'score'); // 'score', 'sales', 'likes'

        $query = Product::with(['user', 'category', 'subcategory'])
            ->where('status', 'published');

        $this->applyCategoryFilter($query, $selectedCategory);

        match ($metric) {
            'sales' => $query->orderByDesc('sales_count')->orderByDesc('likes_count')->latest(),
            'likes' => $query->orderByDesc('likes_count')->orderByDesc('sales_count')->latest(),
            default => $query->orderByRaw('(sales_count * 3 + likes_count) DESC')->orderByDesc('created_at'),
        };

        $trendingProducts = $query->paginate(12)->withQueryString();
        $topThree = $trendingProducts->currentPage() === 1 ? $trendingProducts->getCollection()->take(3) : collect();

        $stats = Product::where('status', 'published')
            ->selectRaw('COUNT(*) as total_libraries, COALESCE(SUM(sales_count), 0) as total_sales, COALESCE(SUM(likes_count), 0) as total_likes')
            ->first();

        $categories = Category::orderBy('name')->get();

        return view('marketplace.trends', compact(
            'trendingProducts',
            'topThree',
            'selectedCategory',
            'metric',
            'stats',
            'categories'
        ));
    }

    /**
     * Pestañas de "Products": All (/catalog), Sounds (/catalog/sounds), Image (/catalog/image), Videos (/catalog/videos) y otras categorías.
     */
    public function catalog(Request $request, ?string $category = null)
    {
        $activeCategorySlug = $category ?: $request->query('category');
        if (! $activeCategorySlug || $activeCategorySlug === 'all') {
            $activeCategorySlug = 'all';
        }

        $subcategorySlug = $request->query('subcategory');
        $search = trim((string) $request->query('q', ''));
        $priceRange = $request->query('price_range', 'all');
        $sort = $request->query('sort', 'latest');

        $categories = Category::withCount(['products' => fn ($q) => $q->where('status', 'published')])
            ->orderBy('name')
            ->get();

        $activeCategory = $activeCategorySlug !== 'all'
            ? $categories->firstWhere('slug', $activeCategorySlug)
            : null;

        // Subcategorías disponibles para la pestaña activa
        if ($activeCategorySlug === 'sounds') {
            $soundCatIds = $categories->whereIn('slug', ['sounds', 'music'])->pluck('id');
            $subcategories = Subcategory::whereIn('category_id', $soundCatIds)->orderBy('name')->get();
        } elseif ($activeCategory) {
            $subcategories = Subcategory::where('category_id', $activeCategory->id)->orderBy('name')->get();
        } else {
            $subcategories = collect();
        }

        $query = Product::with(['user', 'category', 'subcategory'])
            ->where('status', 'published');

        $this->applyCategoryFilter($query, $activeCategorySlug);

        if ($subcategorySlug && $subcategorySlug !== 'all') {
            $query->whereHas('subcategory', function (Builder $sq) use ($subcategorySlug) {
                $sq->where('slug', $subcategorySlug);
            });
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('type_label', 'like', "%{$search}%");
            });
        }

        match ($priceRange) {
            'free' => $query->where('price', '<=', 0),
            'under_20' => $query->where('price', '>', 0)->where('price', '<', 20),
            '20_to_50' => $query->whereBetween('price', [20, 50]),
            'over_50' => $query->where('price', '>', 50),
            default => null,
        };

        match ($sort) {
            'popular' => $query->orderByDesc('sales_count')->orderByDesc('likes_count')->latest(),
            'most_liked' => $query->orderByDesc('likes_count')->orderByDesc('sales_count')->latest(),
            'price_asc' => $query->orderBy('price')->latest(),
            'price_desc' => $query->orderByDesc('price')->latest(),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $products = $query->paginate(12)->withQueryString();

        $sectionMeta = match ($activeCategorySlug) {
            'sounds' => [
                'title' => __('Sounds & Music'),
                'subtitle' => __('Explora sample packs, loops, efectos de sonido, beats y presets listos para producción con preescucha instantánea.'),
                'badge' => __('Audio & Samples'),
                'icon' => 'music',
                'layout' => 'audio',
                'empty_title' => __('No hay librerías de sonido con estos filtros'),
            ],
            'image' => [
                'title' => __('Image & Diseño Visual'),
                'subtitle' => __('Portadas, plantillas editables, mockups, ilustraciones, texturas y recursos gráficos de alta resolución.'),
                'badge' => __('Galería Visual'),
                'icon' => 'image',
                'layout' => 'gallery',
                'empty_title' => __('No hay recursos de imagen con estos filtros'),
            ],
            'videos' => [
                'title' => __('Videos & Motion'),
                'subtitle' => __('Plantillas de After Effects y Premiere Pro, transiciones, overlays VFX, intros y loops en alta definición.'),
                'badge' => __('Video & VFX'),
                'icon' => 'video',
                'layout' => 'video',
                'empty_title' => __('Aún no hay librerías de video publicadas con estos filtros'),
            ],
            'all' => [
                'title' => __('Todo el Catálogo'),
                'subtitle' => __('Descubre todas las librerías y packs creativos publicados por la comunidad de edenti.'),
                'badge' => __('Catálogo Completo'),
                'icon' => 'layout-grid',
                'layout' => 'grid',
                'empty_title' => __('No se encontraron librerías con los filtros aplicados'),
            ],
            default => [
                'title' => $activeCategory?->name ?? ucfirst($activeCategorySlug),
                'subtitle' => __('Explora todas las librerías publicadas dentro de esta categoría.'),
                'badge' => __('Categoría'),
                'icon' => 'package',
                'layout' => 'grid',
                'empty_title' => __('No hay librerías disponibles en esta categoría'),
            ],
        };

        return view('marketplace.catalog', compact(
            'products',
            'categories',
            'subcategories',
            'activeCategorySlug',
            'activeCategory',
            'subcategorySlug',
            'search',
            'priceRange',
            'sort',
            'sectionMeta'
        ));
    }

    /**
     * Aplica el filtro de categoría a una query de librerías.
     */
    protected function applyCategoryFilter(Builder $query, ?string $categorySlug): void
    {
        if (! $categorySlug || $categorySlug === 'all') {
            return;
        }

        if ($categorySlug === 'sounds') {
            $query->where(function (Builder $q) {
                $q->whereIn('type_label', ['Sound', 'Music'])
                    ->orWhereHas('category', function (Builder $cq) {
                        $cq->whereIn('slug', ['sounds', 'music']);
                    });
            });

            return;
        }

        if ($categorySlug === 'image') {
            $query->where(function (Builder $q) {
                $q->where('type_label', 'like', '%image%')
                    ->orWhereHas('category', function (Builder $cq) {
                        $cq->where('slug', 'image');
                    });
            });

            return;
        }

        if ($categorySlug === 'videos') {
            $query->where(function (Builder $q) {
                $q->where('type_label', 'like', '%video%')
                    ->orWhereHas('category', function (Builder $cq) {
                        $cq->where('slug', 'videos');
                    });
            });

            return;
        }

        $query->whereHas('category', function (Builder $cq) use ($categorySlug) {
            $cq->where('slug', $categorySlug);
        });
    }

    /**
     * Feed de "Siguiendo": librerías más recientes de creadores que sigue el usuario,
     * con filtro opcional por un creador seguido específico (?creator=username|id).
     */
    public function following(Request $request)
    {
        $user = auth()->user();
        $followedCreators = $this->followedCreatorsFor($user);
        $followingIds = $followedCreators->pluck('id');

        $creatorParam = trim((string) $request->query('creator', ''));
        $selectedCreator = null;

        if ($creatorParam !== '') {
            $cleanParam = ltrim($creatorParam, '@');
            $selectedCreator = $followedCreators->first(function (User $creator) use ($cleanParam) {
                return ($creator->username && strcasecmp($creator->username, $cleanParam) === 0)
                    || (is_numeric($cleanParam) && (int) $cleanParam === $creator->id);
            });
        }

        $productsQuery = Product::with(['user', 'category', 'subcategory'])
            ->withCount(['savedBy as saves_count'])
            ->where('status', 'published');

        if ($selectedCreator) {
            $productsQuery->where('user_id', $selectedCreator->id);
        } else {
            $productsQuery->whereIn('user_id', $followingIds);
        }

        $products = $productsQuery->latest()->paginate(12)->withQueryString();

        $suggestedCreators = User::query()
            ->where('id', '!=', $user->id)
            ->where('is_blocked', false)
            ->whereNotIn('id', $followingIds)
            ->whereHas('products', fn ($q) => $q->where('status', 'published'))
            ->withCount(['followers', 'products' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('followers_count')
            ->take(6)
            ->get();

        return view('marketplace.following', compact(
            'products',
            'suggestedCreators',
            'followingIds',
            'followedCreators',
            'selectedCreator'
        ));
    }

    /**
     * Obtiene la lista de creadores seguidos activos para el carrusel superior.
     */
    protected function followedCreatorsFor(User $user)
    {
        return $user->following()
            ->where('users.is_blocked', false)
            ->withCount(['products as published_products_count' => fn ($q) => $q->where('status', 'published')])
            ->withMax(['products as latest_product_at' => fn ($q) => $q->where('status', 'published')], 'created_at')
            ->orderByDesc('latest_product_at')
            ->orderBy('users.name')
            ->get();
    }

    /**
     * Detalle de un producto / librería individual
     */
    public function show(Product $product)
    {
        $user = auth()->user();
        $isOwner = $user && $user->id === $product->user_id;
        $isAdmin = $user && $user->isAdmin();

        // Control de Moderación
        if ($product->isBlocked() && ! $isOwner && ! $isAdmin) {
            abort(403, 'Esta librería ha sido bloqueada por moderación y no se encuentra disponible.');
        }

        if ($product->isHidden() && ! $isOwner && ! $isAdmin) {
            abort(404, 'Librería no encontrada o privada.');
        }

        // Registrar señal de vista para aprendizaje del motor de recomendaciones
        UserInteraction::record($user, request()->session()->getId(), UserInteraction::EVENT_VIEW, $product);

        $product->load([
            'user',
            'category',
            'subcategory',
            'items' => function ($q) use ($isAdmin, $isOwner) {
                if (! $isAdmin && ! $isOwner) {
                    $q->where('status', 'published');
                }
                $q->orderBy('order');
            },
            'comments' => fn ($q) => $q->with('user')->latest(),
        ]);

        $product->items->each(fn ($item) => $item->setRelation('product', $product));

        $hasPurchased = $user ? $user->hasPurchased($product->id) : false;
        $purchasedItemIds = ($user && ! $hasPurchased)
            ? $user->purchases()
                ->where('product_id', $product->id)
                ->whereNotNull('product_item_id')
                ->pluck('product_item_id')
                ->all()
            : [];

        $isSaved = $user ? $product->isSavedBy($user) : false;
        $savesCount = $product->savedBy()->count();
        $averageRating = $product->average_rating;
        $ratingsCount = $product->comments->whereNotNull('rating')->count();
        $verifiedBuyerIds = $product->purchases()->whereNull('product_item_id')->pluck('buyer_id')->unique()->all();

        return view('marketplace.show', compact(
            'product',
            'hasPurchased',
            'purchasedItemIds',
            'isOwner',
            'isAdmin',
            'isSaved',
            'savesCount',
            'averageRating',
            'ratingsCount',
            'verifiedBuyerIds'
        ));
    }
}
