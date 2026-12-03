<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use App\Support\MediaPreview;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminLibraryController extends Controller
{
    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido a administradores.');
        }
    }

    /**
     * Listado general de todas las librerías con filtros de moderación
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();
        $status = $request->query('status');
        $search = $request->query('q');
        $categoryId = $request->query('category_id');

        $query = Product::with(['user', 'category', 'items'])->latest();

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($categoryId && $categoryId !== 'all') {
            $query->where('category_id', $categoryId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::all();

        $stats = [
            'total' => Product::count(),
            'published' => Product::where('status', 'published')->count(),
            'hidden' => Product::where('status', 'hidden')->count(),
            'blocked' => Product::where('status', 'blocked')->count(),
            'total_items' => ProductItem::count(),
        ];

        return view('admin.libraries.index', compact('products', 'categories', 'stats', 'status', 'search', 'categoryId'));
    }

    /**
     * Formulario de creación de una librería desde el panel de admin
     */
    public function create()
    {
        $this->ensureAdmin();
        $categories = Category::with('subcategories')->get();
        $users = User::orderBy('name')->get();

        return view('admin.libraries.create', compact('categories', 'users'));
    }

    /**
     * Guardar nueva librería creada por admin
     */
    public function store(Request $request)
    {
        $this->ensureAdmin();
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'exists:subcategories,id'],
            'type_label' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:published,hidden,blocked'],
            'cover_image' => ['required', 'image', 'max:10240'],
            'preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.title' => ['required', 'string', 'max:150'],
            'items.*.type_label' => ['required', 'string', 'max:50'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.file' => ['required', 'file', 'max:307200'],
            'items.*.preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
        ]);

        $disk = MediaStorage::privateDisk();

        return DB::transaction(function () use ($request, $disk) {
            $coverPath = MediaStorage::storePublic($request->file('cover_image'), 'products/covers');
            $previewPath = $request->hasFile('preview_file')
                ? MediaStorage::storePublic($request->file('preview_file'), 'products/previews')
                : null;

            $product = Product::create([
                'user_id' => $request->user_id,
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'title' => $request->title,
                'slug' => Str::slug($request->title).'-'.Str::random(5),
                'description' => $request->description,
                'price' => $request->price,
                'items_count' => count($request->items),
                'type_label' => $request->type_label,
                'cover_image_path' => $coverPath,
                'preview_file_path' => $previewPath,
                'disk' => $disk,
                'status' => $request->status,
                'moderation_reason' => $request->status === 'blocked' ? $request->moderation_reason : null,
                'moderated_by' => $request->status === 'blocked' ? auth()->id() : null,
            ]);

            $totalBytes = 0;
            foreach ($request->input('items') as $idx => $fields) {
                $file = $request->file("items.{$idx}.file");
                if (! $file) {
                    continue;
                }

                $stored = MediaStorage::storePrivate($file, 'products/items');
                $fileSize = $file->getSize();
                $totalBytes += $fileSize;

                $itemPreviewPath = $request->hasFile("items.{$idx}.preview_file")
                    ? MediaStorage::storePublic($request->file("items.{$idx}.preview_file"), 'products/item-previews')
                    : null;

                ProductItem::create([
                    'product_id' => $product->id,
                    'title' => $fields['title'],
                    'type_label' => $fields['type_label'],
                    'price' => isset($fields['price']) ? (float) $fields['price'] : 0.00,
                    'file_path' => $stored['path'],
                    'file_name' => $file->getClientOriginalName(),
                    'file_size_bytes' => $fileSize,
                    'disk' => $stored['disk'],
                    'preview_file_path' => $itemPreviewPath,
                    'order' => $idx + 1,
                    'status' => 'published',
                ]);
            }

            $product->update([
                'file_size_bytes' => $totalBytes,
                'items_count' => $product->items()->count(),
            ]);

            return redirect()->route('admin.libraries.show', $product)->with('status', "Librería '{$product->title}' creada correctamente.");
        });
    }

    /**
     * Detalle y administración de una librería y sus ítems
     */
    public function show(Product $product)
    {
        $this->ensureAdmin();
        // copyrightClaims deshabilitado temporalmente
        $product->load(['user', 'category', 'subcategory', 'items']);

        return view('admin.libraries.show', compact('product'));
    }

    /**
     * Cambiar estado de una librería (Publicar, Ocultar, Bloquear)
     */
    public function toggleStatus(Request $request, Product $product)
    {
        $this->ensureAdmin();
        $request->validate([
            'status' => ['required', 'in:published,hidden,blocked'],
            'moderation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $request->status;
        $reason = $status === 'blocked' ? ($request->moderation_reason ?: 'Bloqueado por moderación.') : null;

        $product->update([
            'status' => $status,
            'moderation_reason' => $reason,
            'moderated_by' => $status === 'blocked' ? auth()->id() : null,
        ]);

        $msg = match ($status) {
            'published' => "Librería '{$product->title}' ahora está PUBLICADA y visible en el marketplace.",
            'hidden' => "Librería '{$product->title}' ahora está OCULTA del catálogo público.",
            'blocked' => "Librería '{$product->title}' ha sido BLOQUEADA. El usuario no puede modificarla ni se mostrará a otros usuarios.",
        };

        return back()->with('status', $msg);
    }

    /**
     * Eliminar una librería
     */
    public function destroy(Product $product)
    {
        $this->ensureAdmin();
        $title = $product->title;

        if (! $product->purchases()->exists()) {
            $product->load('items');
            foreach ($product->items as $item) {
                MediaStorage::deletePrivate($item->file_path, $item->disk);
                MediaStorage::deletePublic($item->preview_file_path);
            }
            MediaStorage::deletePublic($product->cover_image_path);
            MediaStorage::deletePublic($product->preview_file_path);
            MediaStorage::deletePrivate($product->download_file_path, $product->disk);
        }

        $product->delete();

        return redirect()->route('admin.libraries.index')->with('status', "Librería '{$title}' eliminada exitosamente.");
    }

    /**
     * Agregar un ítem a la librería desde admin
     */
    public function storeItem(Request $request, Product $product)
    {
        $this->ensureAdmin();
        $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type_label' => ['required', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'file' => ['required', 'file', 'max:307200'],
            'preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
        ]);

        $file = $request->file('file');
        $stored = MediaStorage::storePrivate($file, 'products/items');
        $fileSize = $file->getSize();

        $previewPath = null;
        if ($request->hasFile('preview_file')) {
            $previewPath = MediaStorage::storePublic($request->file('preview_file'), 'products/item-previews');
        }

        ProductItem::create([
            'product_id' => $product->id,
            'title' => $request->title,
            'type_label' => $request->type_label,
            'price' => $request->price ? (float) $request->price : 0.00,
            'description' => $request->description,
            'file_path' => $stored['path'],
            'file_name' => $file->getClientOriginalName(),
            'file_size_bytes' => $fileSize,
            'disk' => $stored['disk'],
            'preview_file_path' => $previewPath,
            'order' => $product->items()->count() + 1,
            'status' => 'published',
        ]);

        $product->update([
            'items_count' => $product->items()->count(),
            'file_size_bytes' => $product->items()->sum('file_size_bytes'),
        ]);

        return back()->with('status', 'Ítem agregado con éxito a la librería.');
    }

    /**
     * Cambiar estado de un ítem individual (Publicar, Ocultar, Bloquear)
     */
    public function toggleItemStatus(Request $request, ProductItem $item)
    {
        $this->ensureAdmin();
        $request->validate([
            'status' => ['required', 'in:published,hidden,blocked'],
            'moderation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $request->status;
        $reason = $status === 'blocked' ? ($request->moderation_reason ?: 'Ítem bloqueado por moderación.') : null;

        $item->update([
            'status' => $status,
            'moderation_reason' => $reason,
        ]);

        $msg = match ($status) {
            'published' => "Ítem '{$item->title}' activado y visible.",
            'hidden' => "Ítem '{$item->title}' ocultado.",
            'blocked' => "Ítem '{$item->title}' BLOQUEADO. No podrá ser descargado ni previsualizado.",
        };

        return back()->with('status', $msg);
    }

    /**
     * Eliminar un ítem individual de una librería
     */
    public function destroyItem(ProductItem $item)
    {
        $this->ensureAdmin();
        $product = $item->product;
        $title = $item->title;
        if (! $item->purchases()->exists()) {
            MediaStorage::deletePrivate($item->file_path, $item->disk);
            MediaStorage::deletePublic($item->preview_file_path);
        }

        $item->delete();

        $product->update([
            'items_count' => $product->items()->count(),
            'file_size_bytes' => $product->items()->sum('file_size_bytes'),
        ]);

        return back()->with('status', "Ítem '{$title}' eliminado de la librería.");
    }
}
