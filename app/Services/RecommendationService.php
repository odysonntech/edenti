<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Like;
use App\Models\Product;
use App\Models\ProductComment;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\SavedProduct;
use App\Models\User;
use App\Models\UserInteraction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Motor adaptativo de recomendaciones de edenti.
 *
 * Aprende continuamente de las señales implícitas y explícitas del usuario
 * (vistas, previews multimedia, me gusta, guardados, comentarios, seguidos y compras)
 * aplicando decaimiento temporal, afinidad de contenido (categorías, subcategorías,
 * etiquetas, creadores, banda de precio y tokens TF), filtrado colaborativo básico
 * y balanceo de exploración/diversidad.
 *
 * Estructura preparada para exportar vectores de características a RubixML cuando
 * el volumen histórico supere la fase de arranque en frío.
 */
class RecommendationService
{
    private const STOPWORDS = [
        'de', 'la', 'el', 'en', 'y', 'a', 'los', 'las', 'un', 'una', 'para', 'con', 'por', 'del', 'al', 'tu', 'tus',
        'the', 'and', 'for', 'with', 'from', 'pack', 'vol', 'pro', 'kit', 'bundle', 'library', 'libreria', 'item',
    ];

    /**
     * Construye el perfil de gustos dinámico del usuario o visitante actual.
     *
     * @return array<string, mixed>
     */
    public function buildTasteProfile(?User $user, ?string $sessionId = null): array
    {
        $categories = [];
        $subcategories = [];
        $typeLabels = [];
        $creators = [];
        $keywords = [];
        $prices = [];
        $followingIds = [];
        $purchasedProductIds = [];
        $purchasedItemIds = [];
        $interactedProductIds = [];
        $dislikedProductIds = [];
        $dislikedItemIds = [];
        $dislikedCreatorIds = [];
        $signalCount = 0;

        $addWeight = static function (array &$bucket, string|int|null $key, float $weight): void {
            if ($key === null || $key === '') {
                return;
            }
            $bucket[$key] = ($bucket[$key] ?? 0.0) + $weight;
        };

        // 1. Señales registradas en user_interactions con decaimiento exponencial (vida media ~30 días)
        if (($user || $sessionId) && Schema::hasTable('user_interactions')) {
            $interactions = UserInteraction::query()
                ->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->where('session_id', $sessionId))
                ->latest('created_at')
                ->limit(250)
                ->get();

            foreach ($interactions as $row) {
                $ageDays = max(0.0, (float) ($row->created_at?->diffInHours(now()) ?? 0) / 24.0);
                $decay = exp(-$ageDays / 30.0);
                $score = (float) $row->weight * $decay;

                $addWeight($categories, $row->category_id, $score);
                $addWeight($subcategories, $row->subcategory_id, $score * 1.15);
                $addWeight($creators, $row->creator_id, $score);
                if ($row->type_label) {
                    $addWeight($typeLabels, mb_strtolower(trim($row->type_label)), $score);
                }
                if ($row->event === UserInteraction::EVENT_DISLIKE) {
                    if ($row->interactable_type === Product::class) {
                        $dislikedProductIds[(int) $row->interactable_id] = true;
                    } elseif ($row->interactable_type === ProductItem::class) {
                        $dislikedItemIds[(int) $row->interactable_id] = true;
                    } elseif ($row->interactable_type === User::class) {
                        $dislikedCreatorIds[(int) $row->interactable_id] = true;
                    }
                } elseif ($row->interactable_type === Product::class) {
                    $interactedProductIds[(int) $row->interactable_id] = true;
                }
                $signalCount++;
            }
        }

        // 2. Bootstrap desde historial persistente del usuario autenticado (likes, guardados, compras, comentarios)
        if ($user) {
            // Sistema de seguir usuarios (Deshabilitado temporalmente)
            // $followingIds = $user->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            // foreach ($followingIds as $fid) {
            //     $addWeight($creators, $fid, 6.0);
            //     $signalCount++;
            // }

            $likedProductIds = Like::where('user_id', $user->id)
                ->where('likeable_type', Product::class)
                ->latest()
                ->limit(60)
                ->pluck('likeable_id')
                ->all();

            $savedProductIds = SavedProduct::where('user_id', $user->id)
                ->latest()
                ->limit(60)
                ->pluck('product_id')
                ->all();

            $purchases = Purchase::where('buyer_id', $user->id)
                ->latest()
                ->limit(60)
                ->get(['product_id', 'product_item_id', 'price_paid']);

            foreach ($purchases as $p) {
                if ($p->product_item_id) {
                    $purchasedItemIds[(int) $p->product_item_id] = true;
                } else {
                    $purchasedProductIds[(int) $p->product_id] = true;
                }
                $prices[] = (float) $p->price_paid;
            }

            $commentedProductIds = ProductComment::where('user_id', $user->id)
                ->latest()
                ->limit(40)
                ->pluck('product_id')
                ->all();

            $seedIds = array_values(array_unique(array_merge(
                $likedProductIds,
                $savedProductIds,
                array_keys($purchasedProductIds),
                $commentedProductIds,
                array_keys($interactedProductIds)
            )));

            if (! empty($seedIds)) {
                $seedProducts = Product::whereIn('id', $seedIds)
                    ->get(['id', 'user_id', 'category_id', 'subcategory_id', 'type_label', 'title', 'price']);

                $likedSet = array_flip($likedProductIds);
                $savedSet = array_flip($savedProductIds);
                $commentSet = array_flip($commentedProductIds);

                foreach ($seedProducts as $sp) {
                    $w = 0.0;
                    if (isset($likedSet[$sp->id])) {
                        $w += 4.0;
                    }
                    if (isset($savedSet[$sp->id])) {
                        $w += 5.0;
                    }
                    if (isset($purchasedProductIds[$sp->id])) {
                        $w += 8.0;
                    }
                    if (isset($commentSet[$sp->id])) {
                        $w += 3.5;
                    }
                    if ($w <= 0.0) {
                        $w = 1.5;
                    }

                    $addWeight($categories, $sp->category_id, $w);
                    $addWeight($subcategories, $sp->subcategory_id, $w * 1.15);
                    $addWeight($creators, $sp->user_id, $w * 0.85);
                    if ($sp->type_label) {
                        $addWeight($typeLabels, mb_strtolower(trim($sp->type_label)), $w);
                    }
                    foreach ($this->tokenize((string) $sp->title) as $tok) {
                        $addWeight($keywords, $tok, $w * 0.5);
                    }
                    $prices[] = (float) $sp->price;
                    $signalCount++;
                }
            }
        }

        // 3. Filtrado colaborativo ligero: productos que gustaron a usuarios con gustos similares
        $similarUserProductIds = [];
        if ($user && ! empty($interactedProductIds) || ($user && ! empty($purchasedProductIds))) {
            $mySeedProducts = array_slice(array_keys($interactedProductIds + $purchasedProductIds), 0, 25);
            if (! empty($mySeedProducts)) {
                $peerIds = Like::where('likeable_type', Product::class)
                    ->whereIn('likeable_id', $mySeedProducts)
                    ->where('user_id', '!=', $user->id)
                    ->distinct()
                    ->limit(30)
                    ->pluck('user_id')
                    ->all();

                if (! empty($peerIds)) {
                    $similarUserProductIds = Like::where('likeable_type', Product::class)
                        ->whereIn('user_id', $peerIds)
                        ->whereNotIn('likeable_id', $mySeedProducts)
                        ->select('likeable_id', DB::raw('COUNT(*) as peer_votes'))
                        ->groupBy('likeable_id')
                        ->orderByDesc('peer_votes')
                        ->limit(40)
                        ->pluck('peer_votes', 'likeable_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();
                }
            }
        }

        // Normalizar vectores entre 0 y 1 para puntuaciones estables
        $categoriesNorm = $this->normalizeMap($categories);
        $subcategoriesNorm = $this->normalizeMap($subcategories);
        $typeLabelsNorm = $this->normalizeMap($typeLabels);
        $creatorsNorm = $this->normalizeMap($creators);
        $keywordsNorm = $this->normalizeMap($keywords);

        arsort($categoriesNorm);
        $topCategoryIds = array_slice(
            array_keys(array_filter($categoriesNorm, fn (float $v) => $v > 0)),
            0,
            3
        );
        $topCategoryNames = ! empty($topCategoryIds)
            ? Category::whereIn('id', $topCategoryIds)->pluck('name', 'id')->all()
            : [];

        $orderedTopCategoryNames = [];
        foreach ($topCategoryIds as $cid) {
            if (isset($topCategoryNames[$cid])) {
                $orderedTopCategoryNames[] = $topCategoryNames[$cid];
            }
        }

        return [
            'has_signals' => $signalCount > 0,
            'signal_count' => $signalCount,
            'categories' => $categoriesNorm,
            'subcategories' => $subcategoriesNorm,
            'type_labels' => $typeLabelsNorm,
            'creators' => $creatorsNorm,
            'keywords' => $keywordsNorm,
            'avg_price' => ! empty($prices) ? round(array_sum($prices) / count($prices), 2) : null,
            'following_ids' => array_flip($followingIds),
            'purchased_product_ids' => $purchasedProductIds,
            'purchased_item_ids' => $purchasedItemIds,
            'disliked_product_ids' => $dislikedProductIds,
            'disliked_item_ids' => $dislikedItemIds,
            'disliked_creator_ids' => $dislikedCreatorIds,
            'similar_user_products' => $similarUserProductIds,
            'top_category_names' => $orderedTopCategoryNames,
        ];
    }

    /**
     * Genera una página del feed infinito personalizado de librerías, ítems y creadores.
     *
     * @param  array{type?: string, category?: string, price?: string, sort?: string, q?: string}  $filters
     * @return array{
     *     entries: array<int, array{kind: string, model: mixed, score: float, reason: string}>,
     *     has_more: bool,
     *     next_page: int,
     *     total: int,
     *     profile_summary: array{has_signals: bool, signal_count: int, top_categories: array<int, string>}
     * }
     */
    public function homeFeed(
        ?User $user,
        ?string $sessionId,
        array $filters = [],
        int $page = 1,
        int $perPage = 12
    ): array {
        $type = in_array($filters['type'] ?? 'all', ['all', 'libraries', 'items', 'creators'], true)
            ? ($filters['type'] ?? 'all')
            : 'all';
        $categorySlug = trim((string) ($filters['category'] ?? 'all'));
        $priceRange = trim((string) ($filters['price'] ?? 'all'));
        $sort = in_array($filters['sort'] ?? 'for_you', ['for_you', 'latest', 'popular'], true)
            ? ($filters['sort'] ?? 'for_you')
            : 'for_you';
        $search = trim((string) ($filters['q'] ?? ''));

        $page = max(1, $page);
        $perPage = max(6, min(24, $perPage));

        $profile = $this->buildTasteProfile($user, $sessionId);

        $libraryEntries = ($type === 'all' || $type === 'libraries')
            ? $this->rankLibraries($user, $profile, $categorySlug, $priceRange, $sort, $search)
            : collect();

        $itemEntries = ($type === 'all' || $type === 'items')
            ? $this->rankItems($user, $profile, $categorySlug, $priceRange, $sort, $search)
            : collect();

        $creatorEntries = ($type === 'all' || $type === 'creators')
            ? $this->rankCreators($user, $profile, $categorySlug, $sort, $search)
            : collect();

        $combined = match ($type) {
            'libraries' => $libraryEntries->values(),
            'items' => $itemEntries->values(),
            'creators' => $creatorEntries->values(),
            default => $this->interleaveFeed($libraryEntries, $itemEntries, $creatorEntries),
        };

        $total = $combined->count();
        $offset = ($page - 1) * $perPage;
        $slice = $combined->slice($offset, $perPage)->values()->all();

        return [
            'entries' => $slice,
            'has_more' => ($offset + count($slice)) < $total,
            'next_page' => $page + 1,
            'total' => $total,
            'profile_summary' => [
                'has_signals' => $profile['has_signals'],
                'signal_count' => $profile['signal_count'],
                'top_categories' => $profile['top_category_names'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return Collection<int, array{kind: string, model: Product, score: float, reason: string}>
     */
    private function rankLibraries(
        ?User $user,
        array $profile,
        string $categorySlug,
        string $priceRange,
        string $sort,
        string $search
    ): Collection {
        $query = Product::with(['user', 'category', 'subcategory'])
            ->withCount(['savedBy as saves_count'])
            ->where('status', 'published');

        if (! empty($profile['disliked_product_ids'])) {
            $query->whereNotIn('id', array_keys($profile['disliked_product_ids']));
        }
        if (! empty($profile['disliked_creator_ids'])) {
            $query->whereNotIn('user_id', array_keys($profile['disliked_creator_ids']));
        }

        $this->applyCategoryFilterToProduct($query, $categorySlug);
        $this->applyPriceFilter($query, $priceRange);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('type_label', 'like', "%{$search}%");
            });
        }

        $candidates = $query->latest()->limit(140)->get();

        $scored = $candidates->map(function (Product $product) use ($user, $profile, $sort): array {
            $reason = __('Recomendado para ti');

            if ($sort === 'latest') {
                $score = (float) ($product->created_at?->timestamp ?? 0);
                $reason = __('Recién publicado');
            } elseif ($sort === 'popular') {
                $score = ($product->sales_count * 4.0) + ($product->likes_count * 2.0) + ($product->saves_count * 1.5);
                $reason = __('Tendencia en edenti');
            } else {
                $catAffinity = (float) ($profile['categories'][$product->category_id] ?? 0.0);
                $subAffinity = (float) ($profile['subcategories'][$product->subcategory_id] ?? 0.0);
                $typeKey = mb_strtolower(trim((string) $product->type_label));
                $typeAffinity = (float) ($profile['type_labels'][$typeKey] ?? 0.0);
                $creatorAffinity = (float) ($profile['creators'][$product->user_id] ?? 0.0);
                $isFollowed = isset($profile['following_ids'][$product->user_id]);
                $peerVotes = (int) ($profile['similar_user_products'][$product->id] ?? 0);

                $keywordScore = $this->keywordAffinity((string) $product->title, $profile['keywords']);

                $priceScore = 0.0;
                if ($profile['avg_price'] !== null) {
                    $diff = abs((float) $product->price - (float) $profile['avg_price']);
                    $priceScore = max(0.0, 4.0 - ($diff / 15.0));
                }

                $popularityScore = log1p($product->sales_count) * 4.2
                    + log1p($product->likes_count) * 2.6
                    + log1p((int) $product->saves_count) * 2.0;

                $ageDays = max(0.0, (float) ($product->created_at?->diffInHours(now()) ?? 0) / 24.0);
                $freshnessScore = exp(-$ageDays / 16.0) * 8.0;
                $verifiedBoost = $product->user?->isVerified() ? 2.5 : 0.0;

                // Pequeña variación determinista por usuario/día para mantener frescura sin desordenar paginación
                $discoveryJitter = $this->deterministicJitter(($user?->id ?? 0), 'lib', $product->id) * 2.5;

                $score = ($catAffinity * 16.0)
                    + ($subAffinity * 18.0)
                    + ($typeAffinity * 10.0)
                    + ($creatorAffinity * 15.0)
                    + ($isFollowed ? 8.0 : 0.0)
                    + ($keywordScore * 9.0)
                    + (min(3, $peerVotes) * 5.0)
                    + $priceScore
                    + $popularityScore
                    + $freshnessScore
                    + $verifiedBoost
                    + $discoveryJitter;

                // Si ya lo compró o es propio, baja ligeramente para favorecer descubrimiento
                if (isset($profile['purchased_product_ids'][$product->id])) {
                    $score -= 12.0;
                }
                if ($user && $product->user_id === $user->id) {
                    $score -= 10.0;
                }

                // Explicabilidad del motivo de recomendación
                if ($isFollowed) {
                    $reason = __('De un creador que sigues');
                } elseif ($peerVotes > 0) {
                    $reason = __('Popular entre usuarios afines');
                } elseif ($catAffinity >= 0.45 && $product->category) {
                    $reason = __('Porque te gusta :category', ['category' => $product->category->name]);
                } elseif ($creatorAffinity >= 0.4) {
                    $reason = __('De un creador que exploraste');
                } elseif ($ageDays <= 7) {
                    $reason = __('Novedad en :category', ['category' => $product->category?->name ?? 'edenti']);
                } else {
                    $reason = __('Destacado en edenti');
                }
            }

            return [
                'kind' => 'library',
                'model' => $product,
                'score' => round($score, 4),
                'reason' => $reason,
            ];
        });

        return $scored->sortByDesc('score')->values();
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return Collection<int, array{kind: string, model: ProductItem, score: float, reason: string}>
     */
    private function rankItems(
        ?User $user,
        array $profile,
        string $categorySlug,
        string $priceRange,
        string $sort,
        string $search
    ): Collection {
        $query = ProductItem::with(['product.user', 'product.category', 'product.subcategory'])
            ->where('status', 'published')
            ->when(! empty($profile['disliked_item_ids']), fn ($q) => $q->whereNotIn('id', array_keys($profile['disliked_item_ids'])))
            ->whereHas('product', function (Builder $pq) use ($categorySlug, $profile) {
                $pq->where('status', 'published');
                if (! empty($profile['disliked_product_ids'])) {
                    $pq->whereNotIn('id', array_keys($profile['disliked_product_ids']));
                }
                if (! empty($profile['disliked_creator_ids'])) {
                    $pq->whereNotIn('user_id', array_keys($profile['disliked_creator_ids']));
                }
                $this->applyCategoryFilterToProduct($pq, $categorySlug);
            });

        $this->applyPriceFilter($query, $priceRange);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('type_label', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $candidates = $query->latest()->limit(120)->get();

        $scored = $candidates->map(function (ProductItem $item) use ($user, $profile, $sort): array {
            $product = $item->product;
            $reason = __('Ítem recomendado');

            if ($sort === 'latest') {
                $score = (float) ($item->created_at?->timestamp ?? 0);
                $reason = __('Ítem reciente');
            } elseif ($sort === 'popular') {
                $score = ($item->downloads_count * 2.5) + ($item->likes_count * 3.0);
                $reason = __('Ítem popular');
            } else {
                $catAffinity = (float) ($profile['categories'][$product?->category_id] ?? 0.0);
                $subAffinity = (float) ($profile['subcategories'][$product?->subcategory_id] ?? 0.0);
                $typeKey = mb_strtolower(trim((string) ($item->type_label ?: $product?->type_label)));
                $typeAffinity = (float) ($profile['type_labels'][$typeKey] ?? 0.0);
                $creatorAffinity = (float) ($profile['creators'][$product?->user_id] ?? 0.0);
                $isFollowed = $product && isset($profile['following_ids'][$product->user_id]);
                $keywordScore = $this->keywordAffinity($item->title.' '.($product?->title ?? ''), $profile['keywords']);

                $popularityScore = log1p($item->downloads_count) * 2.5 + log1p($item->likes_count) * 3.5;
                $previewBoost = $item->preview_file_path ? 4.0 : 0.0;
                $ageDays = max(0.0, (float) ($item->created_at?->diffInHours(now()) ?? 0) / 24.0);
                $freshnessScore = exp(-$ageDays / 20.0) * 6.0;
                $jitter = $this->deterministicJitter(($user?->id ?? 0), 'item', $item->id) * 2.5;

                $score = ($catAffinity * 14.0)
                    + ($subAffinity * 15.0)
                    + ($typeAffinity * 10.0)
                    + ($creatorAffinity * 13.0)
                    + ($isFollowed ? 7.0 : 0.0)
                    + ($keywordScore * 8.0)
                    + $popularityScore
                    + $previewBoost
                    + $freshnessScore
                    + $jitter;

                if (isset($profile['purchased_item_ids'][$item->id])) {
                    $score -= 10.0;
                }
                if ($user && $product && $product->user_id === $user->id) {
                    $score -= 8.0;
                }

                if ($isFollowed) {
                    $reason = __('Ítem de un creador que sigues');
                } elseif ($catAffinity >= 0.45 && $product?->category) {
                    $reason = __('Ítem en :category para ti', ['category' => $product->category->name]);
                } elseif ($item->preview_file_path) {
                    $reason = __('Con vista previa instantánea');
                } else {
                    $reason = __('Ítem destacado');
                }
            }

            return [
                'kind' => 'item',
                'model' => $item,
                'score' => round($score, 4),
                'reason' => $reason,
            ];
        });

        return $scored->sortByDesc('score')->values();
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return Collection<int, array{kind: string, model: User, score: float, reason: string}>
     */
    private function rankCreators(
        ?User $user,
        array $profile,
        string $categorySlug,
        string $sort,
        string $search
    ): Collection {
        $query = User::query()
            ->where('is_blocked', false)
            ->when($user, fn ($q) => $q->where('id', '!=', $user->id))
            ->when(! empty($profile['disliked_creator_ids']), fn ($q) => $q->whereNotIn('id', array_keys($profile['disliked_creator_ids'])))
            ->whereHas('products', function (Builder $pq) use ($categorySlug) {
                $pq->where('status', 'published');
                $this->applyCategoryFilterToProduct($pq, $categorySlug);
            })
            ->withCount([
                'followers',
                'products as published_products_count' => fn ($q) => $q->where('status', 'published'),
            ])
            ->with([
                'products' => fn ($q) => $q->where('status', 'published')
                    ->with('category')
                    ->latest()
                    ->limit(3),
            ]);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('headline', 'like', "%{$search}%");
            });
        }

        $candidates = $query->limit(60)->get();

        $scored = $candidates->map(function (User $creator) use ($user, $profile, $sort): array {
            $reason = __('Creador recomendado');

            if ($sort === 'latest') {
                $latestUpload = $creator->products->first()?->created_at?->timestamp ?? ($creator->created_at?->timestamp ?? 0);
                $score = (float) $latestUpload;
                $reason = __('Activo recientemente');
            } elseif ($sort === 'popular') {
                $score = ($creator->followers_count * 3.0) + ($creator->published_products_count * 2.0);
                $reason = __('Creador popular');
            } else {
                $catScore = 0.0;
                $matchedCategoryName = null;
                foreach ($creator->products as $p) {
                    $aff = (float) ($profile['categories'][$p->category_id] ?? 0.0);
                    if ($aff > $catScore) {
                        $catScore = $aff;
                        $matchedCategoryName = $p->category?->name;
                    }
                }

                $creatorAff = (float) ($profile['creators'][$creator->id] ?? 0.0);
                $isFollowed = isset($profile['following_ids'][$creator->id]);
                $popularity = log1p($creator->followers_count) * 4.0 + log1p($creator->published_products_count) * 3.0;
                $verifiedBoost = $creator->isVerified() ? 5.0 : 0.0;
                $jitter = $this->deterministicJitter(($user?->id ?? 0), 'user', $creator->id) * 2.5;

                // Favorecer descubrir creadores nuevos afines a tus categorías
                $noveltyBoost = $isFollowed ? -3.0 : 6.0;

                $score = ($catScore * 16.0)
                    + ($creatorAff * 8.0)
                    + $popularity
                    + $verifiedBoost
                    + $noveltyBoost
                    + $jitter;

                if ($matchedCategoryName && $catScore >= 0.4) {
                    $reason = __('Creador top en :category', ['category' => $matchedCategoryName]);
                } elseif ($creator->isVerified()) {
                    $reason = __('Creador verificado');
                } elseif ($isFollowed) {
                    $reason = __('Ya sigues a este creador');
                } else {
                    $reason = __('Descubre a este creador');
                }
            }

            return [
                'kind' => 'creator',
                'model' => $creator,
                'score' => round($score, 4),
                'reason' => $reason,
            ];
        });

        return $scored->sortByDesc('score')->values();
    }

    /**
     * Intercala librerías, ítems y creadores en un flujo variado y atractivo.
     *
     * @param  Collection<int, array<string, mixed>>  $libraries
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  Collection<int, array<string, mixed>>  $creators
     * @return Collection<int, array<string, mixed>>
     */
    private function interleaveFeed(Collection $libraries, Collection $items, Collection $creators): Collection
    {
        $libList = $libraries->values()->all();
        $itemList = $items->values()->all();
        $creatorList = $creators->values()->all();

        $result = [];
        $li = 0;
        $ii = 0;
        $ci = 0;

        // Patrón por bloque de 6 tarjetas: 2 librerías -> 1 ítem -> 1 librería -> 1 ítem -> 1 creador
        $pattern = ['library', 'library', 'item', 'library', 'item', 'creator'];

        while ($li < count($libList) || $ii < count($itemList) || $ci < count($creatorList)) {
            $progressed = false;

            foreach ($pattern as $slot) {
                if ($slot === 'library' && $li < count($libList)) {
                    $result[] = $libList[$li++];
                    $progressed = true;
                } elseif ($slot === 'item' && $ii < count($itemList)) {
                    $result[] = $itemList[$ii++];
                    $progressed = true;
                } elseif ($slot === 'creator' && $ci < count($creatorList)) {
                    $result[] = $creatorList[$ci++];
                    $progressed = true;
                }
            }

            if (! $progressed) {
                break;
            }
        }

        return collect($result);
    }

    private function applyCategoryFilterToProduct(Builder $query, string $categorySlug): void
    {
        if ($categorySlug === '' || $categorySlug === 'all') {
            return;
        }

        if ($categorySlug === 'sounds') {
            $query->where(function (Builder $q) {
                $q->whereIn('type_label', ['Sound', 'Music'])
                    ->orWhereHas('category', fn (Builder $cq) => $cq->whereIn('slug', ['sounds', 'music']));
            });

            return;
        }

        if ($categorySlug === 'image') {
            $query->where(function (Builder $q) {
                $q->where('type_label', 'like', '%image%')
                    ->orWhereHas('category', fn (Builder $cq) => $cq->where('slug', 'image'));
            });

            return;
        }

        if ($categorySlug === 'videos') {
            $query->where(function (Builder $q) {
                $q->where('type_label', 'like', '%video%')
                    ->orWhereHas('category', fn (Builder $cq) => $cq->where('slug', 'videos'));
            });

            return;
        }

        $query->whereHas('category', fn (Builder $cq) => $cq->where('slug', $categorySlug));
    }

    private function applyPriceFilter(Builder $query, string $priceRange): void
    {
        match ($priceRange) {
            'free' => $query->where('price', '<=', 0),
            'under_20' => $query->where('price', '>', 0)->where('price', '<', 20),
            '20_to_50' => $query->whereBetween('price', [20, 50]),
            'over_50' => $query->where('price', '>', 50),
            default => null,
        };
    }

    /**
     * @param  array<string|int, float>  $map
     * @return array<string|int, float>
     */
    private function normalizeMap(array $map): array
    {
        if (empty($map)) {
            return [];
        }

        $maxAbs = max(array_map('abs', $map));
        if ($maxAbs <= 0) {
            return [];
        }

        $out = [];
        foreach ($map as $k => $v) {
            $out[$k] = round($v / $maxAbs, 4);
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    private function tokenize(string $text): array
    {
        $clean = mb_strtolower(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? '');
        $parts = preg_split('/\s+/u', trim($clean)) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            fn (string $t) => mb_strlen($t) >= 3 && ! in_array($t, self::STOPWORDS, true)
        )));
    }

    /**
     * @param  array<string, float>  $keywordWeights
     */
    private function keywordAffinity(string $text, array $keywordWeights): float
    {
        if (empty($keywordWeights)) {
            return 0.0;
        }

        $tokens = $this->tokenize($text);
        if (empty($tokens)) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($tokens as $tok) {
            if (isset($keywordWeights[$tok])) {
                $sum += $keywordWeights[$tok];
            }
        }

        return min(1.5, $sum);
    }

    private function deterministicJitter(int $userId, string $kind, int $entityId): float
    {
        $seed = $userId.'|'.now()->format('Y-m-d').'|'.$kind.'|'.$entityId;
        $hash = crc32($seed);

        return ($hash % 1000) / 1000.0;
    }
}
