<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CopyrightClaim;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ApinatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    /**
     * Dashboard general de administración
     */
    public function index()
    {
        $this->ensureAdmin();

        $totalUsers = User::count();
        $totalProducts = Product::count();

        // 1-3. Agregaciones globales de compras en una sola consulta SQL
        $totals = Purchase::query()
            ->selectRaw('COUNT(*) as total_purchases')
            ->selectRaw('COALESCE(SUM(platform_fee), 0) as total_platform_fees')
            ->selectRaw('COALESCE(SUM(price_paid), 0) as total_sales_volume')
            ->selectRaw('COALESCE(SUM(seller_earnings), 0) as total_seller_earnings')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) as total_discounts_given')
            ->selectRaw('SUM(CASE WHEN discount_amount > 0 THEN 1 ELSE 0 END) as purchases_with_discount_count')
            ->selectRaw('SUM(CASE WHEN product_item_id IS NULL THEN 1 ELSE 0 END) as library_sales_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NULL THEN platform_fee ELSE 0 END), 0) as library_platform_fees')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NULL THEN price_paid ELSE 0 END), 0) as library_volume')
            ->selectRaw('SUM(CASE WHEN product_item_id IS NOT NULL THEN 1 ELSE 0 END) as item_sales_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NOT NULL THEN platform_fee ELSE 0 END), 0) as item_platform_fees')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NOT NULL THEN price_paid ELSE 0 END), 0) as item_volume')
            ->first();

        $totalPurchases = (int) ($totals->total_purchases ?? 0);
        $totalPlatformFees = (float) ($totals->total_platform_fees ?? 0);
        $totalSalesVolume = (float) ($totals->total_sales_volume ?? 0);
        $totalSellerEarnings = (float) ($totals->total_seller_earnings ?? 0);
        $totalDiscountsGiven = (float) ($totals->total_discounts_given ?? 0);
        $purchasesWithDiscountCount = (int) ($totals->purchases_with_discount_count ?? 0);

        $librarySalesCount = (int) ($totals->library_sales_count ?? 0);
        $libraryPlatformFees = (float) ($totals->library_platform_fees ?? 0);
        $libraryVolume = (float) ($totals->library_volume ?? 0);

        $itemSalesCount = (int) ($totals->item_sales_count ?? 0);
        $itemPlatformFees = (float) ($totals->item_platform_fees ?? 0);
        $itemVolume = (float) ($totals->item_volume ?? 0);

        // 4. Ganancias Plataforma Este Mes vs Mes Anterior (agregación SQL)
        $now = now();
        $thisMonthStats = Purchase::whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(platform_fee), 0) as platform_fees, COALESCE(SUM(price_paid), 0) as volume')
            ->first();
        $thisMonthPlatformFees = (float) ($thisMonthStats->platform_fees ?? 0);
        $thisMonthVolume = (float) ($thisMonthStats->volume ?? 0);
        $thisMonthCount = (int) ($thisMonthStats->total_count ?? 0);

        $lastMonth = now()->subMonth();
        $lastMonthPlatformFees = (float) Purchase::whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->sum('platform_fee');

        // 5. Métricas de Promedio y Ticket
        $averageFeePerSale = $totalPurchases > 0 ? round($totalPlatformFees / $totalPurchases, 2) : 0.00;
        $averageOrderValue = $totalPurchases > 0 ? round($totalSalesVolume / $totalPurchases, 2) : 0.00;

        // 7. Pasivos / Saldos del Ecosistema
        $walletSums = Wallet::query()
            ->selectRaw('COALESCE(SUM(balance), 0) as circulation, COALESCE(SUM(earnings_balance), 0) as creator_earnings')
            ->first();
        $totalWalletCirculation = (float) ($walletSums->circulation ?? 0);
        $totalCreatorEarningsBalance = (float) ($walletSums->creator_earnings ?? 0);

        // 9. Top 5 Creadores que más comisiones generan a la plataforma (agregación SQL)
        $topSellerRows = Purchase::query()
            ->select('seller_id')
            ->selectRaw('COUNT(*) as sales_count')
            ->selectRaw('COALESCE(SUM(price_paid), 0) as gross_volume')
            ->selectRaw('COALESCE(SUM(platform_fee), 0) as platform_fees')
            ->selectRaw('COALESCE(SUM(seller_earnings), 0) as seller_earnings')
            ->groupBy('seller_id')
            ->orderByDesc('platform_fees')
            ->limit(5)
            ->get();

        $sellersById = User::whereIn('id', $topSellerRows->pluck('seller_id')->filter())->get()->keyBy('id');

        $topSellers = $topSellerRows->map(function ($row) use ($sellersById) {
            $seller = $sellersById->get($row->seller_id);

            return [
                'name' => $seller ? $seller->name : 'Usuario Desconocido',
                'email' => $seller ? $seller->email : '',
                'avatar' => $seller ? $seller->avatar : null,
                'sales_count' => (int) $row->sales_count,
                'gross_volume' => (float) $row->gross_volume,
                'platform_fees' => (float) $row->platform_fees,
                'seller_earnings' => (float) $row->seller_earnings,
            ];
        });

        // 10. Transacciones y Compras Recientes
        $recentTransactions = WalletTransaction::with('user')->latest()->take(10)->get();
        $recentPurchases = Purchase::with(['buyer', 'seller', 'product', 'productItem', 'discount'])->latest()->take(10)->get();

        // 11. Configuración activa de comisión, mínimo de retiro y tiempo real (Apinator)
        $commissionPercent = PlatformSetting::commissionPercent();
        $commissionPercentLabel = PlatformSetting::formattedCommissionPercent();
        $creatorSharePercentLabel = PlatformSetting::formattedCreatorSharePercent();
        $minWithdrawalAmount = PlatformSetting::minWithdrawalAmount();
        $realtimeEnabled = PlatformSetting::realtimeEnabled();
        $apinatorConfigured = ApinatorService::isConfigured();
        $onlineUsersCount = $realtimeEnabled ? ApinatorService::onlineUsersCount() : 0;

        // 12. Serie de ingresos últimos 7 días para el gráfico del panel
        $dailyRevenue = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = now()->subDays($daysAgo);
            $row = Purchase::whereDate('created_at', $date->toDateString())
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(price_paid), 0) as vol, COALESCE(SUM(platform_fee), 0) as fees')
                ->first();

            return [
                'label' => $date->translatedFormat('d M'),
                'count' => (int) ($row->cnt ?? 0),
                'volume' => (float) ($row->vol ?? 0),
                'fees' => (float) ($row->fees ?? 0),
            ];
        })->values();

        return view('admin.index', compact(
            'totalUsers',
            'totalProducts',
            'totalPurchases',
            'totalSalesVolume',
            'totalPlatformFees',
            'totalSellerEarnings',
            'thisMonthPlatformFees',
            'thisMonthVolume',
            'thisMonthCount',
            'lastMonthPlatformFees',
            'averageFeePerSale',
            'averageOrderValue',
            'librarySalesCount',
            'libraryPlatformFees',
            'libraryVolume',
            'itemSalesCount',
            'itemPlatformFees',
            'itemVolume',
            'totalWalletCirculation',
            'totalCreatorEarningsBalance',
            'totalDiscountsGiven',
            'purchasesWithDiscountCount',
            'topSellers',
            'recentTransactions',
            'recentPurchases',
            'commissionPercent',
            'commissionPercentLabel',
            'creatorSharePercentLabel',
            'minWithdrawalAmount',
            'realtimeEnabled',
            'apinatorConfigured',
            'onlineUsersCount',
            'dailyRevenue'
        ));
    }

    /**
     * Actualizar el porcentaje de comisión que cobra la plataforma por cada venta.
     */
    public function updateCommission(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'commission_percent.required' => 'Debes indicar un porcentaje de comisión.',
            'commission_percent.numeric' => 'El porcentaje de comisión debe ser un número válido.',
            'commission_percent.min' => 'La comisión no puede ser menor a 0%.',
            'commission_percent.max' => 'La comisión no puede superar el 100%.',
        ]);

        PlatformSetting::setCommissionPercent((float) $validated['commission_percent'], auth()->id());

        $commissionLabel = PlatformSetting::formattedCommissionPercent();
        $creatorLabel = PlatformSetting::formattedCreatorSharePercent();

        return back()->with('status', "Porcentaje de comisión actualizado a {$commissionLabel}% por venta ({$creatorLabel}% para creadores).");
    }

    /**
     * Gestión de Usuarios con Búsqueda y Filtros
     */
    public function users(Request $request)
    {
        $this->ensureAdmin();

        $query = User::with('wallet');

        if ($request->filled('q')) {
            $search = '%'.trim($request->input('q')).'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('username', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        if ($request->filled('role') && in_array($request->input('role'), ['admin', 'user'])) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'blocked') {
                $query->where('is_blocked', true);
            } elseif ($request->input('status') === 'active') {
                $query->where('is_blocked', false);
            }
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total_users' => User::count(),
            'admins_count' => User::where('role', 'admin')->count(),
            'blocked_count' => User::where('is_blocked', true)->count(),
            'active_count' => User::where('is_blocked', false)->count(),
        ];

        return view('admin.users', compact('users', 'stats'));
    }

    /**
     * Formulario para crear un nuevo usuario
     */
    public function createUser()
    {
        $this->ensureAdmin();

        return view('admin.user-create');
    }

    /**
     * Registrar un nuevo usuario desde el panel administrativo
     */
    public function storeUser(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:user,admin'],
            'bio' => ['nullable', 'string', 'max:500'],
            'initial_balance' => ['nullable', 'numeric', 'min:0'],
            'initial_earnings_balance' => ['nullable', 'numeric', 'min:0'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $username = $request->username;
        if (empty($username)) {
            $baseUsername = Str::slug(explode('@', $request->email)[0], '');
            $username = $baseUsername ?: 'usuario';
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername.$counter;
                $counter++;
            }
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'bio' => $request->bio,
            'email_verified_at' => $request->boolean('email_verified', true) ? now() : null,
        ]);

        // Ajustar balances iniciales si fueron especificados
        $initialBalance = (float) $request->input('initial_balance', 0);
        $initialEarnings = (float) $request->input('initial_earnings_balance', 0);

        if ($initialBalance > 0 || $initialEarnings > 0) {
            $wallet = $user->getWallet();
            $wallet->balance = $initialBalance;
            $wallet->earnings_balance = $initialEarnings;
            $wallet->save();

            if ($initialBalance > 0) {
                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $user->id,
                    'type' => 'admin_adjustment',
                    'amount' => $initialBalance,
                    'balance_after' => $initialBalance,
                    'status' => 'completed',
                    'reference_id' => 'INIT-CRED-'.uniqid(),
                    'description' => 'Créditos iniciales asignados por Administrador ('.auth()->user()->name.')',
                ]);
            }

            if ($initialEarnings > 0) {
                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $user->id,
                    'type' => 'admin_adjustment',
                    'amount' => $initialEarnings,
                    'balance_after' => $initialEarnings,
                    'status' => 'completed',
                    'reference_id' => 'INIT-EARN-'.uniqid(),
                    'description' => 'Ganancias iniciales asignadas por Administrador ('.auth()->user()->name.')',
                ]);
            }
        }

        return redirect()->route('admin.users.show', $user)->with('status', "Usuario '{$user->name}' (@{$user->username}) creado exitosamente.");
    }

    /**
     * Detalle completo del perfil de usuario ("Todo sobre el usuario")
     */
    public function showUser(User $user)
    {
        $this->ensureAdmin();

        $wallet = $user->getWallet();
        $products = $user->products()->with(['category', 'subcategory'])->withCount('items')->latest()->get();
        $purchases = $user->purchases()->with(['product', 'productItem', 'seller'])->latest()->paginate(15, ['*'], 'purchases_page');
        $sales = $user->sales()->with(['product', 'productItem', 'buyer'])->latest()->paginate(15, ['*'], 'sales_page');
        $transactions = WalletTransaction::where('wallet_id', $wallet->id)->latest()->take(30)->get();

        // Reclamaciones DMCA (Deshabilitado temporalmente)
        // $claims = CopyrightClaim::where('user_id', $user->id)
        //     ->orWhereIn('product_id', $user->products()->pluck('id'))
        //     ->with(['user', 'product', 'resolver'])
        //     ->latest()
        //     ->get();

        $stats = [
            'total_spent' => (float) $user->purchases()->sum('price_paid'),
            'total_earned' => (float) $user->sales()->sum('seller_earnings'),
            'purchases_count' => $user->purchases()->count(),
            'sales_count' => $user->sales()->count(),
            'products_count' => $user->products()->count(),
            'total_items_count' => $products->sum('items_count'),
            // 'claims_count' => $claims->count(),
        ];

        return view('admin.user-detail', compact(
            'user',
            'wallet',
            'products',
            'purchases',
            'sales',
            'transactions',
            // 'claims',
            'stats'
        ));
    }

    /**
     * Modificar datos y saldo del usuario
     */
    public function updateUser(Request $request, User $user)
    {
        $this->ensureAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:users,username,'.$user->id],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:user,admin'],
            'bio' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'earnings_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($user->id === auth()->id() && $request->role !== 'admin') {
            return back()->withErrors(['role' => 'No puedes quitarte a ti mismo el rol de administrador.']);
        }

        $user->name = $request->name;
        $user->username = $request->username;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->bio = $request->bio;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        // Ajuste de saldos si se especificaron
        $wallet = $user->getWallet();
        if ($request->filled('balance') && (float) $request->balance !== (float) $wallet->balance) {
            $diff = (float) $request->balance - (float) $wallet->balance;
            $wallet->balance = (float) $request->balance;
            $wallet->save();

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'admin_adjustment',
                'amount' => $diff,
                'balance_after' => $wallet->balance,
                'status' => 'completed',
                'reference_id' => 'ADMIN-ADJ-'.uniqid(),
                'description' => 'Ajuste manual de Créditos por Administrador ('.auth()->user()->name.')',
            ]);
        }

        if ($request->filled('earnings_balance') && (float) $request->earnings_balance !== (float) $wallet->earnings_balance) {
            $diff = (float) $request->earnings_balance - (float) $wallet->earnings_balance;
            $wallet->earnings_balance = (float) $request->earnings_balance;
            $wallet->save();

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'admin_adjustment',
                'amount' => $diff,
                'balance_after' => $wallet->earnings_balance,
                'status' => 'completed',
                'reference_id' => 'ADMIN-ADJ-EARN-'.uniqid(),
                'description' => 'Ajuste manual de Saldo de Ganancias por Administrador ('.auth()->user()->name.')',
            ]);
        }

        return back()->with('status', "Información del usuario '{$user->name}' actualizada correctamente.");
    }

    /**
     * Bloquear o desbloquear acceso del usuario
     */
    public function toggleBlockUser(Request $request, User $user)
    {
        $this->ensureAdmin();

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'No puedes bloquear tu propia cuenta de administrador.']);
        }

        if ($user->isBlocked()) {
            $user->unblock();

            return back()->with('status', "La cuenta de '{$user->name}' ha sido desbloqueada. El usuario ya puede iniciar sesión.");
        } else {
            $request->validate([
                'blocked_reason' => ['nullable', 'string', 'max:500'],
            ]);

            $reason = $request->input('blocked_reason') ?: 'Acceso suspendido temporalmente por el equipo de administración.';
            $user->block($reason);

            return back()->with('status', "La cuenta de '{$user->name}' ha sido bloqueada. Se ha revocado su acceso.");
        }
    }

    /**
     * Cambiar rol de usuario
     */
    public function toggleUserRole(User $user)
    {
        $this->ensureAdmin();

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'No puedes cambiar tu propio rol.']);
        }

        $user->role = $user->role === 'admin' ? 'user' : 'admin';
        $user->save();

        return back()->with('status', "El rol de {$user->name} fue actualizado a {$user->role}.");
    }

    /**
     * Moderación de recursos
     */
    public function products()
    {
        $this->ensureAdmin();

        $products = Product::with(['user', 'category', 'subcategory'])->latest()->paginate(20);

        return view('admin.products', compact('products'));
    }

    /**
     * Alternar estado de producto (published / hidden)
     */
    public function toggleProductStatus(Product $product)
    {
        $this->ensureAdmin();

        $product->status = $product->status === 'published' ? 'hidden' : 'published';
        $product->save();

        return back()->with('status', "El estado del recurso '{$product->title}' fue cambiado a {$product->status}.");
    }

    /**
     * Exportar historial completo de ventas a CSV (UTF-8)
     */
    public function exportSales(): StreamedResponse
    {
        $this->ensureAdmin();

        $filename = 'edenti-ventas-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Fecha', 'Tipo', 'Recurso', 'Comprador', 'Creador', 'Precio Pagado (USD)', 'Descuento (USD)', 'Comision Plataforma (USD)', 'Ganancia Creador (USD)', 'Estado']);

            Purchase::with(['buyer', 'seller', 'product', 'productItem'])
                ->latest()
                ->chunk(200, function ($purchases) use ($out) {
                    foreach ($purchases as $p) {
                        fputcsv($out, [
                            $p->id,
                            $p->created_at?->format('Y-m-d H:i:s'),
                            $p->product_item_id ? 'Item' : 'Libreria',
                            $p->product_item_id ? ($p->productItem?->title ?? 'Item') : ($p->product?->title ?? 'Libreria'),
                            $p->buyer?->email ?? 'N/A',
                            $p->seller?->email ?? 'N/A',
                            number_format((float) $p->price_paid, 2, '.', ''),
                            number_format((float) $p->discount_amount, 2, '.', ''),
                            number_format((float) $p->platform_fee, 2, '.', ''),
                            number_format((float) $p->seller_earnings, 2, '.', ''),
                            $p->status,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Gestión de Categorías y Subcategorías
     */
    public function categories()
    {
        $this->ensureAdmin();

        $categories = Category::with(['subcategories' => function ($q) {
            $q->withCount('products');
        }])->withCount('products')->get();

        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        Category::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon' => $request->icon ?? 'folder',
        ]);

        return back()->with('status', "Categoría '{$request->name}' creada exitosamente.");
    }

    public function updateCategory(Request $request, Category $category)
    {
        $this->ensureAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        $category->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon' => $request->icon ?? $category->icon,
        ]);

        return back()->with('status', "Categoría '{$category->name}' actualizada correctamente.");
    }

    public function destroyCategory(Category $category)
    {
        $this->ensureAdmin();

        $name = $category->name;
        $category->delete();

        return back()->with('status', "Categoría '{$name}' y sus subcategorías han sido eliminadas.");
    }

    public function storeSubcategory(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $slug = Str::slug($request->name);

        $exists = Subcategory::where('category_id', $request->category_id)
            ->where('slug', $slug)
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => 'Ya existe una subcategoría con este nombre en la categoría seleccionada.']);
        }

        Subcategory::create([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description,
        ]);

        return back()->with('status', "Subcategoría '{$request->name}' añadida con éxito.");
    }

    public function updateSubcategory(Request $request, Subcategory $subcategory)
    {
        $this->ensureAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $slug = Str::slug($request->name);

        $subcategory->update([
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description,
        ]);

        return back()->with('status', "Subcategoría '{$subcategory->name}' actualizada.");
    }

    public function destroySubcategory(Subcategory $subcategory)
    {
        $this->ensureAdmin();

        $name = $subcategory->name;
        $subcategory->delete();

        return back()->with('status', "Subcategoría '{$name}' eliminada correctamente.");
    }

    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido para administradores.');
        }
    }
}
