<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Support\MediaPreview;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductUploadController extends Controller
{
    /**
     * Formulario de subida de librerías y sus ítems
     */
    public function create()
    {
        $categories = Category::with('subcategories')->get();

        return view('products.create', compact('categories'));
    }

    /**
     * Procesar y guardar la nueva librería con sus ítems
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'exists:subcategories,id'],
            'type_label' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover_image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.title' => ['required', 'string', 'max:150'],
            'items.*.type_label' => ['required', 'string', 'max:50'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.file' => ['required', 'file', 'max:307200'],
            'items.*.preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
        ]);

        $user = auth()->user();

        return DB::transaction(function () use ($request, $user) {
            $coverPath = MediaStorage::storePublic($request->file('cover_image'), 'products/covers');

            $previewPath = null;
            if ($request->hasFile('preview_file')) {
                $previewPath = MediaStorage::storePublic($request->file('preview_file'), 'products/previews');
            }

            $itemsInput = $request->input('items') ?? [];
            $itemsCount = count($itemsInput);
            $disk = MediaStorage::privateDisk();

            $product = Product::create([
                'user_id' => $user->id,
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'title' => $request->title,
                'slug' => Str::slug($request->title).'-'.Str::random(5),
                'description' => $request->description,
                'price' => $request->price,
                'items_count' => $itemsCount,
                'type_label' => $request->type_label,
                'cover_image_path' => $coverPath,
                'preview_file_path' => $previewPath,
                'download_file_path' => null,
                'disk' => $disk,
                'file_size_bytes' => 0,
                'status' => 'published',
            ]);

            $totalSizeBytes = 0;
            foreach ($itemsInput as $index => $itemFields) {
                $itemFile = $request->file("items.{$index}.file");
                if (! $itemFile) {
                    continue;
                }

                $stored = MediaStorage::storePrivate($itemFile, 'products/items');
                $fileSize = $itemFile->getSize();
                $totalSizeBytes += $fileSize;

                $itemPreviewPath = null;
                if ($request->hasFile("items.{$index}.preview_file")) {
                    $itemPreviewPath = MediaStorage::storePublic($request->file("items.{$index}.preview_file"), 'products/item-previews');
                }

                ProductItem::create([
                    'product_id' => $product->id,
                    'title' => $itemFields['title'],
                    'type_label' => $itemFields['type_label'] ?? 'Item',
                    'description' => $itemFields['description'] ?? null,
                    'price' => isset($itemFields['price']) ? (float) $itemFields['price'] : 0.00,
                    'file_path' => $stored['path'],
                    'file_name' => $itemFile->getClientOriginalName(),
                    'file_size_bytes' => $fileSize,
                    'disk' => $stored['disk'],
                    'preview_file_path' => $itemPreviewPath,
                    'order' => $index + 1,
                    'status' => 'published',
                ]);
            }

            $product->update([
                'file_size_bytes' => $totalSizeBytes,
                'items_count' => $product->items()->count(),
            ]);

            return redirect()->route('marketplace.show', $product)->with('status', '¡Librería publicada con éxito junto a todos sus ítems!');
        });
    }

    /**
     * Formulario de edición de una librería existente
     */
    public function edit(Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return redirect()->route('creator.libraries')->withErrors(['error' => 'Esta librería está bloqueada por moderación y no puede ser editada.']);
        }

        $categories = Category::with('subcategories')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Actualizar metadatos, precio, portada o preview de una librería existente
     */
    public function update(Request $request, Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return redirect()->route('creator.libraries')->withErrors(['error' => 'No puedes editar una librería bloqueada por moderación.']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'exists:subcategories,id'],
            'type_label' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
        ]);

        $updateData = [
            'title' => $validated['title'],
            'category_id' => $validated['category_id'],
            'subcategory_id' => $validated['subcategory_id'] ?? null,
            'type_label' => $validated['type_label'],
            'price' => $validated['price'],
            'description' => $validated['description'] ?? null,
        ];

        if ($request->hasFile('cover_image')) {
            MediaStorage::deletePublic($product->cover_image_path);
            $updateData['cover_image_path'] = MediaStorage::storePublic($request->file('cover_image'), 'products/covers');
        }

        if ($request->hasFile('preview_file')) {
            MediaStorage::deletePublic($product->preview_file_path);
            $updateData['preview_file_path'] = MediaStorage::storePublic($request->file('preview_file'), 'products/previews');
        }

        $product->update($updateData);

        return redirect()->route('creator.libraries')->with('status', "Librería '{$product->title}' actualizada correctamente.");
    }

    /**
     * Eliminar (soft-delete) una librería propia
     */
    public function destroy(Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return back()->withErrors(['error' => 'No puedes eliminar una librería bloqueada por moderación.']);
        }

        $title = $product->title;
        $hasPurchases = $product->purchases()->exists();

        if (! $hasPurchases) {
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

        return redirect()->route('creator.libraries')->with('status', "Librería '{$title}' eliminada correctamente.");
    }

    /**
     * Gestión de ítems para una librería existente por su creador
     */
    public function manageItems(Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return redirect()->route('products.my-uploads')->with('error', 'Esta librería está bloqueada por moderación y no puede ser modificada.');
        }

        $items = $product->items()->latest()->get();

        return view('products.manage-items', compact('product', 'items'));
    }

    /**
     * Agregar ítems adicionales a una librería existente
     */
    public function storeItem(Request $request, Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return back()->with('error', 'No puedes agregar ítems a una librería bloqueada.');
        }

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

        return back()->with('status', '¡Ítem agregado exitosamente a la librería!');
    }

    /**
     * Actualizar un ítem individual de una librería
     */
    public function updateItem(Request $request, ProductItem $item)
    {
        $user = auth()->user();
        $product = $item->product;

        if (! $product || ($product->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        if (($product->isBlocked() || $item->isBlocked()) && ! $user->isAdmin()) {
            return back()->with('error', 'No puedes modificar un ítem bloqueado.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type_label' => ['required', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'description' => ['nullable', 'string', 'max:500'],
            'preview_file' => ['nullable', 'file', 'mimes:'.MediaPreview::VALIDATION_MIMES, 'max:51200'],
        ]);

        $updateData = [
            'title' => $validated['title'],
            'type_label' => $validated['type_label'],
            'price' => isset($validated['price']) ? (float) $validated['price'] : 0.00,
            'description' => $validated['description'] ?? null,
        ];

        if ($request->hasFile('preview_file')) {
            MediaStorage::deletePublic($item->preview_file_path);
            $updateData['preview_file_path'] = MediaStorage::storePublic($request->file('preview_file'), 'products/item-previews');
        }

        $item->update($updateData);

        return back()->with('status', "Ítem '{$item->title}' actualizado correctamente.");
    }

    /**
     * Eliminar un ítem propio de una librería
     */
    public function destroyItem(ProductItem $item)
    {
        $user = auth()->user();
        $product = $item->product;

        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            return back()->with('error', 'No puedes modificar una librería bloqueada.');
        }

        if (! $item->purchases()->exists()) {
            MediaStorage::deletePrivate($item->file_path, $item->disk);
            MediaStorage::deletePublic($item->preview_file_path);
        }

        $item->delete();

        $product->update([
            'items_count' => $product->items()->count(),
            'file_size_bytes' => $product->items()->sum('file_size_bytes'),
        ]);

        return back()->with('status', 'Ítem eliminado de la librería.');
    }

    /**
     * Recursos que el usuario ha subido (redirige al Estudio de Creador)
     */
    public function myUploads()
    {
        return redirect()->route('creator.libraries');
    }
}
