<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\News;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Crear carpeta privada para descargas de prueba
        Storage::disk('local')->put('products/sample_pack.zip', 'CONTENIDO EXCLUSIVO DEL PACK EDENTI - RECURSOS DIGITALES');

        // 2. Crear Usuarios
        $admin = User::firstOrCreate(
            ['email' => 'admin@edenti.com'],
            [
                'name' => 'Admin Edenti',
                'username' => 'admin',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );
        $admin->getWallet()->balance = 250.00;
        $admin->getWallet()->save();

        $creator = User::firstOrCreate(
            ['email' => 'dayana@edenti.com'],
            [
                'name' => 'Dayana Edenti',
                'username' => 'dayana',
                'role' => 'user',
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80',
                'password' => Hash::make('password'),
            ]
        );
        $creator->getWallet()->balance = 60.00;
        $creator->getWallet()->save();

        // 3. Crear Categorías y Subcategorías
        $catalog = [
            'image' => [
                'name' => 'Image',
                'icon' => 'image',
                'subcategories' => [
                    'Plantillas',
                    'Carrusel',
                    'Post para Redes Sociales',
                    'Banners & Ads',
                    'Ilustraciones & Vectores',
                    'Wallpapers & Fondos',
                    'Mockups',
                    'Texturas & Overlays',
                    'Tipografías & Fuentes',
                ],
            ],
            'videos' => [
                'name' => 'Videos',
                'icon' => 'video',
                'subcategories' => [
                    'Video Posts / Reels / TikToks',
                    'Intros & Openers',
                    'Transiciones',
                    'Lower Thirds',
                    'Overlays & Efectos VFX',
                    'Plantillas After Effects',
                    'Plantillas Premiere Pro',
                    'Loops de Fondo',
                ],
            ],
            'sounds' => [
                'name' => 'Sounds',
                'icon' => 'sound',
                'subcategories' => [
                    'Sample Packs',
                    'Efectos de Sonido (SFX)',
                    'Loops de Batería',
                    'Voces & Acapellas',
                    'Presets de Sintetizadores',
                    'Sonidos para UI / Apps',
                ],
            ],
            'music' => [
                'name' => 'Music',
                'icon' => 'music',
                'subcategories' => [
                    'Beats & Instrumentales',
                    'Música para Intro / Outro',
                    'Bandas Sonoras Cinematográficas',
                    'Música Lo-Fi / Chill',
                    'Canciones Completas con Licencia',
                ],
            ],
            '3d' => [
                'name' => '3D & Animación',
                'icon' => 'cube',
                'subcategories' => [
                    'Modelos 3D',
                    'Texturas 3D & Shaders',
                    'Animaciones Lottie',
                    'Renders Abstractos',
                ],
            ],
            'branding' => [
                'name' => 'Branding & Docs',
                'icon' => 'document',
                'subcategories' => [
                    'Plantillas Pitch Deck',
                    'Guías de Marca / Brand Guidelines',
                    'Packs de Iconos',
                    'UI Kits & Figma',
                ],
            ],
        ];

        $createdCategories = [];
        $createdSubcategories = [];

        foreach ($catalog as $slug => $data) {
            $cat = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'icon' => $data['icon']]
            );
            $createdCategories[$slug] = $cat;

            foreach ($data['subcategories'] as $subName) {
                $subSlug = Str::slug($subName);
                $sub = Subcategory::firstOrCreate(
                    ['category_id' => $cat->id, 'slug' => $subSlug],
                    ['name' => $subName, 'description' => "Recursos de {$subName} en {$cat->name}"]
                );
                $createdSubcategories[$slug.'.'.$subSlug] = $sub;
            }
        }

        // 4. Portada de la corona dorada (como en el mockup)
        $crownImage = 'https://images.unsplash.com/photo-1579783902614-a3fb3927b675?w=800&auto=format&fit=crop&q=80';
        $tvImage = 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=300&auto=format&fit=crop&q=80';
        $art1 = 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=400&auto=format&fit=crop&q=80';
        $art2 = 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=400&auto=format&fit=crop&q=80';

        // 5. Crear Recurso Destacado
        Product::updateOrCreate(
            ['slug' => 'king-of-cover-art'],
            [
                'user_id' => $creator->id,
                'category_id' => $createdCategories['image']->id,
                'subcategory_id' => $createdSubcategories['image.plantillas']->id ?? null,
                'title' => 'king of cover art',
                'description' => 'Colección exclusiva de portadas vectoriales y 3D en alta resolución para álbumes y producciones creativas.',
                'price' => 35.00,
                'items_count' => 150,
                'type_label' => 'Image library',
                'cover_image_path' => $crownImage,
                'preview_file_path' => null,
                'download_file_path' => 'products/sample_pack.zip',
                'disk' => 'local',
                'status' => 'published',
            ]
        );

        // 6. Crear la lista de Sounds como en la imagen
        $soundPacks = [
            ['title' => 'tv sound pack', 'type' => 'Sound', 'items' => 200, 'price' => 50.00, 'cat' => $createdCategories['sounds'], 'sub' => $createdSubcategories['sounds.sample-packs'] ?? null],
            ['title' => 'tv sound pack', 'type' => 'Music', 'items' => 200, 'price' => 50.00, 'cat' => $createdCategories['music'], 'sub' => $createdSubcategories['music.beats-instrumentales'] ?? null],
            ['title' => 'tv sound pack', 'type' => 'Sound', 'items' => 200, 'price' => 50.00, 'cat' => $createdCategories['sounds'], 'sub' => $createdSubcategories['sounds.efectos-de-sonido-sfx'] ?? null],
            ['title' => 'tv sound pack', 'type' => 'Music', 'items' => 200, 'price' => 50.00, 'cat' => $createdCategories['music'], 'sub' => $createdSubcategories['music.musica-lo-fi-chill'] ?? null],
            ['title' => 'tv sound pack', 'type' => 'Sound', 'items' => 200, 'price' => 50.00, 'cat' => $createdCategories['sounds'], 'sub' => $createdSubcategories['sounds.loops-de-bateria'] ?? null],
        ];

        foreach ($soundPacks as $index => $sp) {
            Product::updateOrCreate(
                ['slug' => 'tv-sound-pack-'.($index + 1)],
                [
                    'user_id' => $creator->id,
                    'category_id' => $sp['cat']->id,
                    'subcategory_id' => $sp['sub']->id ?? null,
                    'title' => $sp['title'],
                    'description' => 'Pack profesional de efectos de sonido sintetizados y analógicos listos para producción.',
                    'price' => $sp['price'],
                    'items_count' => $sp['items'],
                    'type_label' => $sp['type'],
                    'cover_image_path' => $tvImage,
                    'preview_file_path' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
                    'download_file_path' => 'products/sample_pack.zip',
                    'disk' => 'local',
                    'status' => 'published',
                ]
            );
        }

        // 7. Crear items de Image tipo galería inferior
        $imageCards = [
            ['title' => 'demon angels art', 'cover' => $art1, 'sub' => $createdSubcategories['image.ilustraciones-vectores'] ?? null],
            ['title' => 'retro red monitor', 'cover' => $tvImage, 'sub' => $createdSubcategories['image.mockups'] ?? null],
            ['title' => 'golden crown 3d', 'cover' => $crownImage, 'sub' => $createdSubcategories['image.plantillas'] ?? null],
            ['title' => 'angelic poster pack', 'cover' => $art2, 'sub' => $createdSubcategories['image.carrusel'] ?? null],
        ];

        foreach ($imageCards as $ic) {
            Product::updateOrCreate(
                ['slug' => Str::slug($ic['title'])],
                [
                    'user_id' => $creator->id,
                    'category_id' => $createdCategories['image']->id,
                    'subcategory_id' => $ic['sub']->id ?? null,
                    'title' => $ic['title'],
                    'description' => 'Recursos visuales de alto impacto diseñados en capas editables.',
                    'price' => 25.00,
                    'items_count' => 12,
                    'type_label' => 'Image pack',
                    'cover_image_path' => $ic['cover'],
                    'download_file_path' => 'products/sample_pack.zip',
                    'disk' => 'local',
                    'status' => 'published',
                ]
            );
        }

        // 8. Crear Noticias de Lanzamiento
        News::firstOrCreate(
            ['slug' => 'lanzamiento-portal-creadores-y-notificaciones'],
            [
                'user_id' => $admin->id,
                'title' => '¡Nuevo Estudio de Creadores, Sistema de Créditos y Notificaciones!',
                'category' => 'Lanzamiento',
                'excerpt' => 'Presentamos el nuevo panel dedicado para creadores: monitorea tus ventas en tiempo real, gestiona colecciones e ítems y resuelve disputas con el sistema de apelaciones.',
                'content' => "Nos emociona anunciar una de las mayores actualizaciones en la historia de edenti.\n\nA partir de hoy, todos los usuarios creadores disponen de un Estudio de Creador completamente integrado, que separa la experiencia de compra del flujo de ventas y administración.\n\nPrincipales novedades:\n• Panel de Ventas en Vivo: Desglose de ingresos netos, comisiones y compras de packs vs ítems individuales.\n• Sistema Dinámico de Notificaciones: Recibe alertas instantáneas en la campana ante cada venta, recarga de créditos o novedad.\n• Protección y Apelaciones de Derechos: Si tu contenido recibe una reclamación de derechos, ahora puedes presentar tus alegatos formales y adjuntar licencias o pruebas desde tu panel de creador.\n• Centro de Noticias Oficiales: Mantente informado sobre las mejores prácticas y tendencias de la industria digital.\n\n¡Gracias por ser parte de edenti!",
                'cover_image_path' => 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?w=1200&auto=format&fit=crop&q=80',
                'is_published' => true,
                'published_at' => now(),
                'views_count' => 42,
            ]
        );

        News::firstOrCreate(
            ['slug' => 'precios-individuales-y-descuentos-por-item'],
            [
                'user_id' => $admin->id,
                'title' => 'Compras Individuales por Ítem y Descuentos Automáticos',
                'category' => 'Actualización',
                'excerpt' => 'Ahora los compradores pueden adquirir tanto la librería completa como cualquiera de sus ítems por separado, con descuentos automáticos visibles al instante.',
                'content' => "Diseñado pensando en la máxima flexibilidad tanto para creadores como para compradores.\n\nCada elemento dentro de una colección puede tener su propio precio asignado, permitiendo compras individuales con débito directo de créditos.\n\nAdemás, los descuentos ahora se aplican automáticamente y pueden configurarse con alcance específico: válidos solo para packs, solo para ítems unitarios, o dirigidos exactamente a un ítem en particular.\n\nComienza a crear tus promociones hoy mismo desde la sección de descuentos.",
                'cover_image_path' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=1200&auto=format&fit=crop&q=80',
                'is_published' => true,
                'published_at' => now()->subDay(),
                'views_count' => 88,
            ]
        );
    }
}
