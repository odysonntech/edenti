<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\UserInteraction;
use App\Models\VerificationRequest;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    /**
     * Muestra el perfil público del usuario con librerías y scroll infinito.
     */
    public function show(Request $request, string $username)
    {
        // Buscar por username o por id como alternativa
        $cleanUsername = ltrim($username, '@');
        $user = User::where('username', $cleanUsername)
            ->orWhere('id', is_numeric($cleanUsername) ? (int) $cleanUsername : 0)
            ->firstOrFail();

        if ($user->isBlocked() && (! auth()->check() || ! auth()->user()->isAdmin())) {
            abort(404);
        }

        if (! auth()->check() || auth()->id() !== $user->id) {
            UserInteraction::record(auth()->user(), $request->session()->getId(), UserInteraction::EVENT_VIEW, $user);
        }

        // Librerías publicadas del usuario con paginación
        $products = Product::where('user_id', $user->id)
            ->whereIn('status', ['published', 'active'])
            ->with(['category', 'subcategory'])
            ->latest()
            ->paginate(9);

        // Si es petición para Scroll Infinito (AJAX o header específico)
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Infinite-Scroll')) {
            $html = view('profile.partials.product-cards', ['products' => $products])->render();

            return response()->json([
                'html' => $html,
                'has_more' => $products->hasMorePages(),
                'next_page_url' => $products->nextPageUrl(),
                'current_page' => $products->currentPage(),
                'total' => $products->total(),
            ]);
        }

        $isOwner = auth()->check() && auth()->id() === $user->id;
        $isFollowing = auth()->check() ? auth()->user()->isFollowing($user) : false;

        $stats = [
            'followers_count' => $user->followers()->count(),
            'following_count' => $user->following()->count(),
            'libraries_count' => Product::where('user_id', $user->id)->whereIn('status', ['published', 'active'])->count(),
            'total_sales' => $user->sales()->count(),
        ];

        $latestVerification = $isOwner ? $user->latestVerificationRequest : null;

        return view('profile.show', compact('user', 'products', 'isOwner', 'isFollowing', 'stats', 'latestVerification'));
    }

    /**
     * Seguir o dejar de seguir a un usuario.
     */
    public function toggleFollow(Request $request, User $user): JsonResponse
    {
        $currentUser = auth()->user();

        if ($currentUser->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes seguirte a ti mismo.',
            ], 422);
        }

        if ($currentUser->isFollowing($user)) {
            $currentUser->unfollow($user);
            $following = false;
            $message = "Has dejado de seguir a {$user->name}.";
        } else {
            $currentUser->follow($user);
            $following = true;
            $message = "Ahora sigues a {$user->name}.";
            UserInteraction::record($currentUser, $request->session()->getId(), UserInteraction::EVENT_FOLLOW, $user);

            // Enviar notificación al creador seguido (evitar spam por follow/unfollow repetitivo)
            $alreadyNotifiedRecently = SystemNotification::where('user_id', $user->id)
                ->where('type', 'new_follower')
                ->where('action_url', $currentUser->profile_url)
                ->where('created_at', '>=', now()->subDay())
                ->exists();

            if (! $alreadyNotifiedRecently) {
                SystemNotification::create([
                    'user_id' => $user->id,
                    'type' => 'new_follower',
                    'title' => '¡Nuevo seguidor!',
                    'message' => "{$currentUser->name} ha comenzado a seguir tu perfil.",
                    'action_url' => $currentUser->profile_url,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'following' => $following,
            'message' => $message,
            'followers_count' => $user->followers()->count(),
        ]);
    }

    /**
     * Actualiza la información y fotos del perfil del usuario autenticado.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,'.$user->id],
            'headline' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'instagram_handle' => ['nullable', 'string', 'max:50'],
            'twitter_handle' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('avatar')) {
            MediaStorage::deletePublic($user->avatar);
            $validated['avatar'] = MediaStorage::storePublic($request->file('avatar'), 'avatars');
        }

        if ($request->hasFile('cover_photo')) {
            MediaStorage::deletePublic($user->cover_photo);
            $validated['cover_photo'] = MediaStorage::storePublic($request->file('cover_photo'), 'covers');
        }

        // Limpiar @ si el usuario lo ingresó en sus redes
        if (! empty($validated['instagram_handle'])) {
            $validated['instagram_handle'] = ltrim($validated['instagram_handle'], '@');
        }
        if (! empty($validated['twitter_handle'])) {
            $validated['twitter_handle'] = ltrim($validated['twitter_handle'], '@');
        }

        $user->update($validated);

        return redirect()->route('user.profile', $user->username)->with('status', '¡Tu perfil ha sido actualizado con éxito!');
    }

    /**
     * Procesa la solicitud de verificación oficial de cuenta.
     */
    public function requestVerification(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // Si ya está verificado
        if ($user->isVerified()) {
            return back()->with('status', 'Tu cuenta ya cuenta con la insignia oficial de verificación.');
        }

        // Si tiene una solicitud pendiente
        $pending = $user->verificationRequests()->where('status', 'pending')->first();
        if ($pending) {
            return back()->withErrors(['verification' => 'Ya tienes una solicitud de verificación en proceso de revisión por los administradores.']);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:content_creator,music_producer,designer,company_brand,developer,education,other'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:6144'],
            'website_or_social_links' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        $documentPath = null;
        if ($request->hasFile('document')) {
            $stored = MediaStorage::storePrivate($request->file('document'), 'verification_documents');
            $documentPath = $stored['path'];
        }

        $req = VerificationRequest::create([
            'user_id' => $user->id,
            'full_name' => $validated['full_name'],
            'category' => $validated['category'],
            'document_path' => $documentPath,
            'website_or_social_links' => $validated['website_or_social_links'] ?? null,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        // Notificar a administradores
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            SystemNotification::create([
                'user_id' => $admin->id,
                'type' => 'verification_request',
                'title' => 'Nueva Solicitud de Verificación',
                'message' => "El usuario {$user->name} (@{$user->username}) ha solicitado verificar su cuenta oficial.",
                'action_url' => route('admin.verifications.index'),
            ]);
        }

        return back()->with('status', '¡Solicitud de verificación enviada correctamente! El equipo administrativo la revisará a la brevedad.');
    }
}
