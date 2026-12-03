<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Like;
use App\Models\News;
use App\Models\Product;
use App\Models\ProductComment;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\SavedItem;
use App\Models\SavedProduct;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StressTestSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261201);

        // 0. Asegurar archivos locales de descarga de prueba
        Storage::disk('local')->put('products/sample_pack.zip', 'EDENTI DEMO PACK ARCHIVE - TEST DATA');
        Storage::disk('local')->put('items/sample_item.wav', 'RIFF....WAVEfmt EDENTI DEMO ITEM');

        $existingUsers = User::all();
        $admin = User::where('role', 'admin')->first() ?? $existingUsers->first();

        // 1. Asegurar categorías y subcategorías base
        $categories = Category::with('subcategories')->get()->keyBy('slug');
        if ($categories->isEmpty()) {
            $this->call(DatabaseSeeder::class);
            $categories = Category::with('subcategories')->get()->keyBy('slug');
        }

        // 2. Crear 30 creadores/compradores realistas
        $creatorProfiles = [
            ['name' => 'Mateo Vance', 'username' => 'mateovance', 'headline' => 'Sound Designer & Analog Synth Architect', 'location' => 'Bogotá, Colombia', 'verified' => true],
            ['name' => 'Valeria Solís', 'username' => 'valeriasolis', 'headline' => 'Directora de Arte & Brand Designer', 'location' => 'Ciudad de México, MX', 'verified' => true],
            ['name' => 'Kairo Beats', 'username' => 'kairobeats', 'headline' => 'Productor Musical Trap / Lo-Fi / Boom Bap', 'location' => 'Medellín, Colombia', 'verified' => true],
            ['name' => 'Nora Lindqvist', 'username' => 'noralindqvist', 'headline' => 'Motion Designer & After Effects Specialist', 'location' => 'Madrid, España', 'verified' => true],
            ['name' => 'Santi FX Studio', 'username' => 'santifx', 'headline' => 'Foley Artist & Cine SFX', 'location' => 'Buenos Aires, AR', 'verified' => true],
            ['name' => 'Luna Kroma', 'username' => 'lunakroma', 'headline' => 'Ilustradora Editorial & Cover Artist', 'location' => 'Barcelona, España', 'verified' => true],
            ['name' => 'Diego Roldán', 'username' => 'diegoroldan', 'headline' => '3D Generalist Blender & Octane Render', 'location' => 'Santiago, Chile', 'verified' => true],
            ['name' => 'Aether Audio Lab', 'username' => 'aetheraudio', 'headline' => 'Cinematic Textures & Modular Presets', 'location' => 'Montevideo, UY', 'verified' => true],
            ['name' => 'Camila Duarte', 'username' => 'camiladuarte', 'headline' => 'UI/UX Designer & Figma Systems', 'location' => 'Lima, Perú', 'verified' => true],
            ['name' => 'Renzo Visuals', 'username' => 'renzovisuals', 'headline' => 'Filmmaker, LUTs & VFX Overlays', 'location' => 'Caracas, Venezuela', 'verified' => false],
            ['name' => 'Sofía Márquez', 'username' => 'sofiamarquez', 'headline' => 'Social Media Templates & Carousels', 'location' => 'Valencia, España', 'verified' => true],
            ['name' => 'Bastián Orellana', 'username' => 'bastianorellana', 'headline' => 'Drum Loops & Percusión Latina', 'location' => 'Valparaíso, Chile', 'verified' => false],
            ['name' => 'Mikael Thorne', 'username' => 'mikaelthorne', 'headline' => 'Ambient & Film Score Composer', 'location' => 'Quito, Ecuador', 'verified' => true],
            ['name' => 'Elena Cordero', 'username' => 'elenacordero', 'headline' => 'Tipografía Experimental & Posters', 'location' => 'San José, CR', 'verified' => false],
            ['name' => 'Pulsewave Collective', 'username' => 'pulsewave', 'headline' => 'Synthwave, Retrowave & Serum Presets', 'location' => 'Monterrey, MX', 'verified' => true],
            ['name' => 'Tomás Herrera', 'username' => 'tomasherrera', 'headline' => 'Mockups Fotorealistas & Packaging 3D', 'location' => 'Córdoba, AR', 'verified' => true],
            ['name' => 'Isabela Neri', 'username' => 'isabelaneri', 'headline' => 'Vocal Chops & Acapellas Studio', 'location' => 'Panamá, PA', 'verified' => false],
            ['name' => 'Vortex Motion', 'username' => 'vortexmotion', 'headline' => 'Transiciones 4K & Reels Templates', 'location' => 'Santo Domingo, RD', 'verified' => true],
            ['name' => 'Nicolás Pardo', 'username' => 'nicolaspardo', 'headline' => 'UI Micro-interactions & App Sounds', 'location' => 'Cali, Colombia', 'verified' => false],
            ['name' => 'Clara Benítez', 'username' => 'clarabenitez', 'headline' => 'Pitch Decks & Identidad Corporativa', 'location' => 'Asunción, PY', 'verified' => true],
            ['name' => 'Óscar Montalvo', 'username' => 'oscarmontalvo', 'headline' => 'Texturas Analógicas & Film Grain', 'location' => 'Guadalajara, MX', 'verified' => false],
            ['name' => 'Zara Nova', 'username' => 'zaranova', 'headline' => 'Abstract 3D Shaders & Loops', 'location' => 'Miami, USA', 'verified' => true],
            ['name' => 'Gael Morales', 'username' => 'gaelmorales', 'headline' => 'Afrobeats & Reggaeton Drum Kits', 'location' => 'San Juan, PR', 'verified' => false],
            ['name' => 'Lucía Ferreyra', 'username' => 'luciaferreyra', 'headline' => 'Lottie Animations & Iconografía', 'location' => 'Rosario, AR', 'verified' => true],
            ['name' => 'Andrés Salgado', 'username' => 'andressalgado', 'headline' => 'Premiere Pro Toolkits & Titles', 'location' => 'Sevilla, España', 'verified' => false],
            ['name' => 'Paula Mendoza', 'username' => 'paulamendoza', 'headline' => 'Minimalist Wallpapers & Gradients', 'location' => 'Arequipa, Perú', 'verified' => false],
            ['name' => 'Kroma Labs', 'username' => 'kromalabs', 'headline' => 'Estudio Creativo Multidisciplinario', 'location' => 'CDMX, México', 'verified' => true],
            ['name' => 'Javier Ríos', 'username' => 'javierrios', 'headline' => 'Guitarra Acústica & Loops Orgánicos', 'location' => 'Barranquilla, CO', 'verified' => false],
            ['name' => 'Martina Silva', 'username' => 'martinasilva', 'headline' => 'Banners de Alto Rendimiento & Ads', 'location' => 'Bilbao, España', 'verified' => false],
            ['name' => 'NeoFrame Studio', 'username' => 'neoframe', 'headline' => 'Intros Cinematográficas & Openers', 'location' => 'Austin, USA', 'verified' => true],
        ];

        $demoUsers = collect();
        $passwordHash = Hash::make('password');

        foreach ($creatorProfiles as $idx => $profile) {
            $email = "demo.{$profile['username']}@edenti.test";
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $profile['name'],
                    'username' => $profile['username'],
                    'role' => 'user',
                    'password' => $passwordHash,
                    'avatar' => "https://picsum.photos/seed/avatar-{$profile['username']}/200/200",
                    'cover_photo' => "https://picsum.photos/seed/cover-{$profile['username']}/1400/420",
                    'headline' => $profile['headline'],
                    'bio' => "Creador digital en edenti especializado en {$profile['headline']}. Recursos listos para producción comercial con licencia completa.",
                    'location' => $profile['location'],
                    'website' => "https://{$profile['username']}.studio",
                    'instagram_handle' => $profile['username'],
                    'twitter_handle' => $profile['username'],
                    'is_verified' => $profile['verified'],
                    'verified_at' => $profile['verified'] ? now()->subDays(mt_rand(5, 90)) : null,
                    'email_verified_at' => now()->subDays(mt_rand(10, 120)),
                ]
            );

            $wallet = $user->getWallet();
            if ((float) $wallet->balance < 50) {
                $wallet->balance = mt_rand(120, 950);
                $wallet->earnings_balance = mt_rand(40, 1200);
                $wallet->save();
            }

            $demoUsers->push($user);
        }

        $allUsers = User::all();
        $creatorPool = $demoUsers->values();

        // 3. Catálogo masivo de 90 librerías realistas en todas las categorías
        $audioPreviews = [
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-6.mp3',
            'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-8.mp3',
        ];

        $videoPreviews = [
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
        ];

        $productBlueprints = [
            // SOUNDS (18)
            ['cat' => 'sounds', 'title' => 'Analog Tape Drums Vol. 1', 'type' => 'Sample Pack', 'price' => 29.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Cyberpunk UI Micro-Sounds', 'type' => 'Sound SFX', 'price' => 14.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Cinematic Impacts & Risers 4K Audio', 'type' => 'Sound SFX', 'price' => 45.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Midnight Lo-Fi Vinyl Foley', 'type' => 'Sample Pack', 'price' => 19.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Percusión Afro-Latina Orgánica', 'type' => 'Drum Loops', 'price' => 34.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Serum 2026 Melodic Techno Presets', 'type' => 'Synth Presets', 'price' => 39.00, 'ext' => 'fxp'],
            ['cat' => 'sounds', 'title' => 'Hyperpop Vocal Chops & Glitches', 'type' => 'Vocals', 'price' => 24.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Minimal App Clicks & Notifications', 'type' => 'UI Sounds', 'price' => 0.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Modular Sub-Bass Arsenal', 'type' => 'Sample Pack', 'price' => 27.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Horror & Thriller Tension Drones', 'type' => 'Sound SFX', 'price' => 54.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Boom Bap Dusty Breaks 90 BPM', 'type' => 'Drum Loops', 'price' => 22.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Ethereal Choir & Pad Textures', 'type' => 'Vocals', 'price' => 42.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Whooshes & Transitions Master Kit', 'type' => 'Sound SFX', 'price' => 18.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => '808 Heavy Distortion Lab', 'type' => 'Sample Pack', 'price' => 16.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Nature Ambience & Rain Stems', 'type' => 'Sound SFX', 'price' => 12.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Retro Arcade 8-Bit Soundboard', 'type' => 'UI Sounds', 'price' => 9.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Deep House Groove Construction', 'type' => 'Drum Loops', 'price' => 36.00, 'ext' => 'wav'],
            ['cat' => 'sounds', 'title' => 'Modular Eurorack Free Starter', 'type' => 'Sample Pack', 'price' => 0.00, 'ext' => 'wav'],

            // MUSIC (14)
            ['cat' => 'music', 'title' => 'Obsidian Trap Beats Collection', 'type' => 'Music Beats', 'price' => 49.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'YouTube Creator Intros & Stingers', 'type' => 'Music Intro', 'price' => 19.00, 'ext' => 'mp3'],
            ['cat' => 'music', 'title' => 'Epic Orchestral Trailer Scores', 'type' => 'Cinematic', 'price' => 79.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Tokyo Rain Lo-Fi Study Sessions', 'type' => 'Lo-Fi Chill', 'price' => 25.00, 'ext' => 'mp3'],
            ['cat' => 'music', 'title' => 'Neon Drive Synthwave Full Tracks', 'type' => 'Music Pack', 'price' => 58.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Acoustic Documentary Underscore', 'type' => 'Cinematic', 'price' => 38.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Reggaeton & Urbano Instrumental Vol. 3', 'type' => 'Music Beats', 'price' => 44.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Podcast Clean Background Loops', 'type' => 'Music Intro', 'price' => 15.00, 'ext' => 'mp3'],
            ['cat' => 'music', 'title' => 'Ambient Space Meditations', 'type' => 'Lo-Fi Chill', 'price' => 21.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Upbeat Commercial Brand Anthems', 'type' => 'Music Pack', 'price' => 65.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Dark Phonk & Drift Instrumentals', 'type' => 'Music Beats', 'price' => 32.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Jazzhop Coffeehouse Grooves', 'type' => 'Lo-Fi Chill', 'price' => 28.00, 'ext' => 'mp3'],
            ['cat' => 'music', 'title' => 'Tech Startup Launch Soundtracks', 'type' => 'Music Intro', 'price' => 35.00, 'ext' => 'wav'],
            ['cat' => 'music', 'title' => 'Chill Acoustic Guitar Royalty-Free', 'type' => 'Music Pack', 'price' => 0.00, 'ext' => 'mp3'],

            // IMAGE (18)
            ['cat' => 'image', 'title' => 'Brutalist Poster & Editorial Kit', 'type' => 'Image Pack', 'price' => 32.00, 'ext' => 'psd'],
            ['cat' => 'image', 'title' => 'Instagram Carousel Pro System (80 Slides)', 'type' => 'Plantillas', 'price' => 24.00, 'ext' => 'fig'],
            ['cat' => 'image', 'title' => 'Chrome & Acid Graphics Cover Art', 'type' => 'Image Pack', 'price' => 39.00, 'ext' => 'png'],
            ['cat' => 'image', 'title' => 'iPhone & MacBook Clay Dark Mockups', 'type' => 'Mockups', 'price' => 29.00, 'ext' => 'psd'],
            ['cat' => 'image', 'title' => '35mm Film Grain & Dust Overlays 8K', 'type' => 'Texturas', 'price' => 18.00, 'ext' => 'png'],
            ['cat' => 'image', 'title' => 'Neo-Grotesk Display Font Family', 'type' => 'Tipografía', 'price' => 45.00, 'ext' => 'otf'],
            ['cat' => 'image', 'title' => 'High-Converting Meta & Google Ads Kit', 'type' => 'Banners & Ads', 'price' => 22.00, 'ext' => 'fig'],
            ['cat' => 'image', 'title' => 'Iridescent Liquid Gradients 6K', 'type' => 'Wallpapers', 'price' => 15.00, 'ext' => 'png'],
            ['cat' => 'image', 'title' => 'Streetwear Apparel & Hoodie Mockups', 'type' => 'Mockups', 'price' => 36.00, 'ext' => 'psd'],
            ['cat' => 'image', 'title' => 'Vector Cyber Sigilism & Badges', 'type' => 'Ilustraciones', 'price' => 26.00, 'ext' => 'svg'],
            ['cat' => 'image', 'title' => 'Minimalist Skincare Packaging Mockups', 'type' => 'Mockups', 'price' => 42.00, 'ext' => 'psd'],
            ['cat' => 'image', 'title' => 'Album Art Vinyl Sleeve Templates', 'type' => 'Plantillas', 'price' => 27.00, 'ext' => 'psd'],
            ['cat' => 'image', 'title' => 'Paper Fold & Xerox Grunge Textures', 'type' => 'Texturas', 'price' => 14.00, 'ext' => 'png'],
            ['cat' => 'image', 'title' => 'LinkedIn Authority Carousel Pack', 'type' => 'Carrusel', 'price' => 19.00, 'ext' => 'fig'],
            ['cat' => 'image', 'title' => 'Isometric Tech Illustrations Vol. 2', 'type' => 'Ilustraciones', 'price' => 34.00, 'ext' => 'svg'],
            ['cat' => 'image', 'title' => 'Obsidian Abstract 5K Desktop Walls', 'type' => 'Wallpapers', 'price' => 0.00, 'ext' => 'png'],
            ['cat' => 'image', 'title' => 'Editorial Serif & Sans Font Duo', 'type' => 'Tipografía', 'price' => 52.00, 'ext' => 'otf'],
            ['cat' => 'image', 'title' => 'YouTube Thumbnail High-CTR Templates', 'type' => 'Banners & Ads', 'price' => 21.00, 'ext' => 'psd'],

            // VIDEOS (16)
            ['cat' => 'videos', 'title' => 'Kinetic Typography Reels Pack 4K', 'type' => 'Video Pack', 'price' => 38.00, 'ext' => 'mogrt'],
            ['cat' => 'videos', 'title' => 'Seamless Whip & Glitch Transitions', 'type' => 'Transiciones', 'price' => 29.00, 'ext' => 'mp4'],
            ['cat' => 'videos', 'title' => 'Modern Broadcast Lower Thirds', 'type' => 'Lower Thirds', 'price' => 24.00, 'ext' => 'aep'],
            ['cat' => 'videos', 'title' => 'Anamorphic Lens Flares & Light Leaks', 'type' => 'VFX Overlays', 'price' => 44.00, 'ext' => 'mov'],
            ['cat' => 'videos', 'title' => 'Minimalist SaaS Product Promo (AE)', 'type' => 'After Effects', 'price' => 59.00, 'ext' => 'aep'],
            ['cat' => 'videos', 'title' => 'Premiere Pro Creator Editing Suite', 'type' => 'Premiere Pro', 'price' => 68.00, 'ext' => 'prproj'],
            ['cat' => 'videos', 'title' => 'VHS Retro Burn & CRT Overlays 4K', 'type' => 'VFX Overlays', 'price' => 26.00, 'ext' => 'mp4'],
            ['cat' => 'videos', 'title' => 'Abstract Neon Stage VJ Loops', 'type' => 'Video Loops', 'price' => 35.00, 'ext' => 'mp4'],
            ['cat' => 'videos', 'title' => 'Bold Stomp Intro & Logo Opener', 'type' => 'Intros', 'price' => 22.00, 'ext' => 'aep'],
            ['cat' => 'videos', 'title' => 'TikTok Hook Captions & Motion Callouts', 'type' => 'Video Pack', 'price' => 19.00, 'ext' => 'mogrt'],
            ['cat' => 'videos', 'title' => 'Documentary Map & Timeline Toolkit', 'type' => 'After Effects', 'price' => 48.00, 'ext' => 'aep'],
            ['cat' => 'videos', 'title' => 'Film Matte Frames & Super 8 Borders', 'type' => 'VFX Overlays', 'price' => 16.00, 'ext' => 'mov'],
            ['cat' => 'videos', 'title' => 'Clean Split-Screen Slideshow (PR)', 'type' => 'Premiere Pro', 'price' => 27.00, 'ext' => 'prproj'],
            ['cat' => 'videos', 'title' => 'Liquid Chrome Motion Backgrounds', 'type' => 'Video Loops', 'price' => 33.00, 'ext' => 'mp4'],
            ['cat' => 'videos', 'title' => 'Cinematic Title Sequence Pack', 'type' => 'Intros', 'price' => 41.00, 'ext' => 'aep'],
            ['cat' => 'videos', 'title' => 'Free Motion Speed Ramps Presets', 'type' => 'Transiciones', 'price' => 0.00, 'ext' => 'prfpset'],

            // 3D & ANIMACIÓN (12)
            ['cat' => '3d', 'title' => 'Glassmorphism 3D Icon Set (120 Models)', 'type' => '3D Models', 'price' => 49.00, 'ext' => 'blend'],
            ['cat' => '3d', 'title' => 'Procedural Octane & Blender Shaders', 'type' => '3D Shaders', 'price' => 34.00, 'ext' => 'blend'],
            ['cat' => '3d', 'title' => 'Fintech Lottie Micro-Animations', 'type' => 'Lottie Pack', 'price' => 28.00, 'ext' => 'json'],
            ['cat' => '3d', 'title' => 'Abstract Metallic Sculptures 4K Renders', 'type' => '3D Renders', 'price' => 36.00, 'ext' => 'png'],
            ['cat' => '3d', 'title' => 'Sci-Fi Hard Surface Kitbash Pack', 'type' => '3D Models', 'price' => 89.00, 'ext' => 'fbx'],
            ['cat' => '3d', 'title' => 'Botanical & Studio Lighting Scenes', 'type' => '3D Models', 'price' => 55.00, 'ext' => 'blend'],
            ['cat' => '3d', 'title' => 'E-Commerce Interactive Lottie Icons', 'type' => 'Lottie Pack', 'price' => 22.00, 'ext' => 'json'],
            ['cat' => '3d', 'title' => 'Fabric & Leather PBR Materials 8K', 'type' => '3D Shaders', 'price' => 31.00, 'ext' => 'sbsar'],
            ['cat' => '3d', 'title' => 'Minimalist Product Podiums 3D', 'type' => '3D Models', 'price' => 26.00, 'ext' => 'blend'],
            ['cat' => '3d', 'title' => 'Holo & Iridescent Abstract Shapes', 'type' => '3D Renders', 'price' => 19.00, 'ext' => 'png'],
            ['cat' => '3d', 'title' => 'Character Avatar Builder Kit 3D', 'type' => '3D Models', 'price' => 74.00, 'ext' => 'glb'],
            ['cat' => '3d', 'title' => 'Starter Clay Shapes 3D Freebie', 'type' => '3D Models', 'price' => 0.00, 'ext' => 'blend'],

            // BRANDING & DOCS (12)
            ['cat' => 'branding', 'title' => 'Series-A Startup Pitch Deck Master', 'type' => 'Pitch Deck', 'price' => 39.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'Obsidian SaaS Design System & UI Kit', 'type' => 'UI Kit Figma', 'price' => 95.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'Complete Brand Guidelines Template', 'type' => 'Brand Guide', 'price' => 34.00, 'ext' => 'pdf'],
            ['cat' => 'branding', 'title' => '2,500 Minimalist Duotone Line Icons', 'type' => 'Icon Pack', 'price' => 29.00, 'ext' => 'svg'],
            ['cat' => 'branding', 'title' => 'Creative Agency Proposal & Contract Kit', 'type' => 'Pitch Deck', 'price' => 24.00, 'ext' => 'pdf'],
            ['cat' => 'branding', 'title' => 'Mobile Banking & Crypto App UI Kit', 'type' => 'UI Kit Figma', 'price' => 78.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'Luxury Fashion Identity System', 'type' => 'Brand Guide', 'price' => 46.00, 'ext' => 'indd'],
            ['cat' => 'branding', 'title' => 'Dashboard Analytics Components Pro', 'type' => 'UI Kit Figma', 'price' => 64.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'AI Product Landing Page Wireframes', 'type' => 'UI Kit Figma', 'price' => 32.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'Modern Startup Brand Book 48 Pages', 'type' => 'Brand Guide', 'price' => 28.00, 'ext' => 'pdf'],
            ['cat' => 'branding', 'title' => 'Creator Media Kit & Sponsorship Deck', 'type' => 'Pitch Deck', 'price' => 17.00, 'ext' => 'fig'],
            ['cat' => 'branding', 'title' => 'Essential Wireframe Icons (Free Pack)', 'type' => 'Icon Pack', 'price' => 0.00, 'ext' => 'svg'],
        ];

        $seededProducts = collect();

        foreach ($productBlueprints as $idx => $bp) {
            $category = $categories[$bp['cat']] ?? $categories->first();
            $subs = $category->subcategories;
            $subcategory = $subs->isNotEmpty() ? $subs[$idx % $subs->count()] : null;
            $creator = $creatorPool[$idx % $creatorPool->count()];
            $slug = 'demo-'.Str::slug($bp['title']);

            $previewUrl = null;
            if (in_array($bp['cat'], ['sounds', 'music'], true)) {
                $previewUrl = $audioPreviews[$idx % count($audioPreviews)];
            } elseif ($bp['cat'] === 'videos' && $idx % 2 === 0) {
                $previewUrl = $videoPreviews[0];
            }

            $createdAt = now()->subDays(mt_rand(0, 58))->subHours(mt_rand(0, 23));

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $creator->id,
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory?->id,
                    'title' => $bp['title'],
                    'description' => "Librería profesional '{$bp['title']}' creada por {$creator->name}. Incluye archivos organizados en alta calidad listos para proyectos comerciales, redes sociales, cine y producción digital. Compatible con los estándares de la industria.",
                    'price' => $bp['price'],
                    'items_count' => 0,
                    'type_label' => $bp['type'],
                    'cover_image_path' => "https://picsum.photos/seed/{$slug}/800/450",
                    'preview_file_path' => $previewUrl,
                    'download_file_path' => 'products/sample_pack.zip',
                    'disk' => 'local',
                    'file_size_bytes' => mt_rand(15_000_000, 950_000_000),
                    'status' => 'published',
                    'sales_count' => 0,
                    'likes_count' => 0,
                    'saves_count' => 0,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );

            $seededProducts->push(['product' => $product, 'ext' => $bp['ext'], 'cat' => $bp['cat']]);
        }

        // 4. Poblar ítems individuales en todas las librerías (incluidas las originales sin ítems)
        $itemNameTemplates = [
            'sounds' => ['Kick Punchy 01', 'Snare Analog Tape', 'HiHat Loop 124bpm', 'Sub Bass Drone C', 'Cinematic Riser Impact', 'Atmosphere Pad Dark', 'UI Click Crisp', 'Percussion Fill Latin', 'Vocal Chop Echo', 'Glitch Transition FX'],
            'music' => ['Main Track (Full Mix)', 'Instrumental Version', 'Radio Edit 60s', 'Intro Stinger 15s', 'Seamless Loop Version', 'Piano & Strings Stem', 'Drums Only Stem', 'Bassline Groove Stem'],
            'image' => ['Hero Poster Master', 'Story Vertical Layout', 'Carousel Slide Set A', 'Dark Mode Mockup', 'Transparent PNG Pack', 'High-Res Texture 6K', 'Editable Layer Template', 'Color Grading Presets'],
            'videos' => ['Opener 4K 60fps', 'Vertical Reel 9:16', 'Glitch Transition Alpha', 'Lower Third Clean', 'Light Leak Overlay', 'Seamless Loop Background', 'Title Animation Bold', 'Outro Subscribe Card'],
            '3d' => ['Main 3D Scene (.blend)', 'Hero Model Low-Poly', 'Hero Model High-Poly', '4K PBR Textures Set', 'Studio Lighting Rig', 'Turntable Render 4K', 'Glass Shader Preset'],
            'branding' => ['Master Deck Template', 'Typography Scale Sheet', 'Color Palette & Tokens', 'Component Library Core', 'Icon Set Vector Pack', 'Social Media Kit', 'Print Ready Export'],
        ];

        $allPublishedProducts = Product::with('category')->where('status', 'published')->get();
        $extBySlug = $seededProducts->mapWithKeys(fn ($row) => [$row['product']->slug => $row['ext']]);

        foreach ($allPublishedProducts as $product) {
            if ($product->items()->count() > 0) {
                continue;
            }

            $catSlug = strtolower((string) ($product->category?->slug ?? 'sounds'));
            $templates = $itemNameTemplates[$catSlug] ?? $itemNameTemplates['sounds'];
            $ext = $extBySlug[$product->slug] ?? match ($catSlug) {
                'sounds', 'music' => 'wav',
                'image' => 'png',
                'videos' => 'mp4',
                '3d' => 'blend',
                default => 'fig',
            };

            $itemTotal = mt_rand(5, min(8, count($templates)));
            $isAudio = in_array($catSlug, ['sounds', 'music'], true);
            $isVideo = $catSlug === 'videos';

            for ($i = 0; $i < $itemTotal; $i++) {
                $itemTitle = $templates[$i];
                $itemPrice = (float) $product->price <= 0
                    ? 0.00
                    : round(max(1.99, min(14.99, ((float) $product->price / $itemTotal) * 1.25)), 2);

                $itemPreview = null;
                if ($isAudio) {
                    $itemPreview = $audioPreviews[($product->id + $i) % count($audioPreviews)];
                } elseif ($isVideo && $i < 2) {
                    $itemPreview = $videoPreviews[0];
                } elseif (in_array($catSlug, ['image', '3d', 'branding'], true) && $i < 3) {
                    $itemPreview = "https://picsum.photos/seed/item-{$product->id}-{$i}/900/600";
                }

                ProductItem::create([
                    'product_id' => $product->id,
                    'title' => $itemTitle,
                    'type_label' => strtoupper($ext),
                    'description' => "Archivo individual '{$itemTitle}' perteneciente a la librería {$product->title}.",
                    'price' => $itemPrice,
                    'file_path' => 'items/sample_item.wav',
                    'file_name' => Str::slug($itemTitle).'.'.$ext,
                    'file_size_bytes' => mt_rand(1_200_000, 95_000_000),
                    'disk' => 'local',
                    'preview_file_path' => $itemPreview,
                    'duration_seconds' => ($isAudio || $isVideo) ? mt_rand(8, 195) : null,
                    'order' => $i + 1,
                    'status' => 'published',
                    'downloads_count' => 0,
                    'likes_count' => 0,
                    'saves_count' => 0,
                ]);
            }

            $product->forceFill(['items_count' => $itemTotal])->save();
        }

        $allProducts = Product::where('status', 'published')->get();
        $allItems = ProductItem::where('status', 'published')->get();

        // 5. Descuentos activos variados (porcentaje, monto fijo, por librería, categoría e ítem)
        if (Discount::count() < 12) {
            $paidProducts = $allProducts->filter(fn ($p) => (float) $p->price >= 15)->values();

            foreach ($paidProducts->take(12) as $dIdx => $p) {
                $isPct = $dIdx % 3 !== 0;
                $discountName = $isPct ? "Promo Flash -{$p->title}" : "Rebaja Directa {$p->title}";

                Discount::firstOrCreate(
                    ['user_id' => $p->user_id, 'product_id' => $p->id, 'name' => Str::limit($discountName, 80, '')],
                    [
                        'type' => $isPct ? 'percentage' : 'fixed',
                        'value' => $isPct ? [15, 20, 25, 30, 40][$dIdx % 5] : [5, 8, 10][$dIdx % 3],
                        'applies_to' => $dIdx % 4 === 0 ? 'library_only' : 'both',
                        'starts_at' => now()->subDays(2),
                        'expires_at' => now()->addDays(mt_rand(7, 45)),
                        'is_active' => true,
                    ]
                );
            }

            // Descuentos por categoría
            foreach (['videos', '3d'] as $catSlug) {
                if (isset($categories[$catSlug]) && $admin) {
                    Discount::firstOrCreate(
                        ['user_id' => $admin->id, 'category_id' => $categories[$catSlug]->id, 'name' => "Especial {$categories[$catSlug]->name} -15%"],
                        [
                            'type' => 'percentage',
                            'value' => 15,
                            'applies_to' => 'both',
                            'starts_at' => now()->subDay(),
                            'expires_at' => now()->addDays(20),
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // 6. Red social de seguidores (user_follows)
        $followRows = [];
        $now = now();

        // Asegurar que TODOS los usuarios originales sigan a 10 creadores nuevos para llenar "Siguiendo"
        foreach ($existingUsers as $eu) {
            foreach ($demoUsers->take(10) as $targetCreator) {
                if ($eu->id !== $targetCreator->id) {
                    $followRows[] = [
                        'follower_id' => $eu->id,
                        'following_id' => $targetCreator->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        // Seguidores cruzados entre creadores demo
        foreach ($demoUsers as $du) {
            $targets = $allUsers->where('id', '!=', $du->id)->random(min(8, $allUsers->count() - 1));
            foreach ($targets as $target) {
                $followRows[] = [
                    'follower_id' => $du->id,
                    'following_id' => $target->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 45)),
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($followRows, 200) as $chunk) {
            DB::table('user_follows')->insertOrIgnore($chunk);
        }

        // 7. Likes masivos en Librerías e Ítems
        $likeRows = [];

        foreach ($allProducts as $product) {
            $likerCount = mt_rand(2, min(14, $allUsers->count()));
            foreach ($allUsers->random($likerCount) as $u) {
                $likeRows[] = [
                    'user_id' => $u->id,
                    'likeable_type' => Product::class,
                    'likeable_id' => $product->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 30)),
                    'updated_at' => $now,
                ];
            }
        }

        foreach ($allItems->random(min(180, $allItems->count())) as $item) {
            $likerCount = mt_rand(1, min(6, $allUsers->count()));
            foreach ($allUsers->random($likerCount) as $u) {
                $likeRows[] = [
                    'user_id' => $u->id,
                    'likeable_type' => ProductItem::class,
                    'likeable_id' => $item->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 30)),
                    'updated_at' => $now,
                ];
            }
        }

        // Garantizar actividad de likes para usuarios existentes
        foreach ($existingUsers as $eu) {
            foreach ($allProducts->random(min(12, $allProducts->count())) as $p) {
                $likeRows[] = [
                    'user_id' => $eu->id,
                    'likeable_type' => Product::class,
                    'likeable_id' => $p->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 10)),
                    'updated_at' => $now,
                ];
            }
            foreach ($allItems->random(min(12, $allItems->count())) as $it) {
                $likeRows[] = [
                    'user_id' => $eu->id,
                    'likeable_type' => ProductItem::class,
                    'likeable_id' => $it->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 10)),
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($likeRows, 300) as $chunk) {
            DB::table('likes')->insertOrIgnore($chunk);
        }

        // 8. Guardados (Bookmarks) masivos en Librerías e Ítems
        $savedProductRows = [];
        $savedItemRows = [];

        foreach ($allProducts as $product) {
            $saverCount = mt_rand(1, min(8, $allUsers->count()));
            foreach ($allUsers->random($saverCount) as $u) {
                $savedProductRows[] = [
                    'user_id' => $u->id,
                    'product_id' => $product->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 25)),
                    'updated_at' => $now,
                ];
            }
        }

        foreach ($allItems->random(min(150, $allItems->count())) as $item) {
            $saverCount = mt_rand(1, min(4, $allUsers->count()));
            foreach ($allUsers->random($saverCount) as $u) {
                $savedItemRows[] = [
                    'user_id' => $u->id,
                    'product_item_id' => $item->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 25)),
                    'updated_at' => $now,
                ];
            }
        }

        // Garantizar guardados de librerías e ítems para los usuarios existentes
        foreach ($existingUsers as $eu) {
            foreach ($allProducts->random(min(10, $allProducts->count())) as $p) {
                $savedProductRows[] = [
                    'user_id' => $eu->id,
                    'product_id' => $p->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 7)),
                    'updated_at' => $now,
                ];
            }
            foreach ($allItems->random(min(10, $allItems->count())) as $it) {
                $savedItemRows[] = [
                    'user_id' => $eu->id,
                    'product_item_id' => $it->id,
                    'created_at' => $now->copy()->subDays(mt_rand(0, 7)),
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($savedProductRows, 300) as $chunk) {
            DB::table('saved_products')->insertOrIgnore($chunk);
        }
        foreach (array_chunk($savedItemRows, 300) as $chunk) {
            DB::table('saved_items')->insertOrIgnore($chunk);
        }

        // 9. Compras y transacciones de Wallet para poblar Tendencias, Ventas y Mi Librería
        if (Purchase::count() < 150) {
            $targetPurchases = 200;
            $createdPurchases = 0;

            for ($k = 0; $k < $targetPurchases; $k++) {
                $product = $allProducts->random();
                $buyerCandidates = $allUsers->where('id', '!=', $product->user_id);
                if ($buyerCandidates->isEmpty()) {
                    continue;
                }
                $buyer = ($k < 35 && $existingUsers->where('id', '!=', $product->user_id)->isNotEmpty())
                    ? $existingUsers->where('id', '!=', $product->user_id)->random()
                    : $buyerCandidates->random();

                $buyItemOnly = ($k % 3 === 0);
                $item = $buyItemOnly ? $product->items()->inRandomOrder()->first() : null;

                $alreadyBought = Purchase::where('buyer_id', $buyer->id)
                    ->where('product_id', $product->id)
                    ->when($item, fn ($q) => $q->where('product_item_id', $item->id), fn ($q) => $q->whereNull('product_item_id'))
                    ->exists();

                if ($alreadyBought) {
                    continue;
                }

                $price = $item ? (float) $item->price : (float) $product->price;
                $fee = round($price * 0.10, 2);
                $sellerEarnings = round($price - $fee, 2);
                $purchaseDate = $now->copy()->subDays(mt_rand(0, 45))->subHours(mt_rand(0, 23));

                $purchase = Purchase::create([
                    'buyer_id' => $buyer->id,
                    'seller_id' => $product->user_id,
                    'product_id' => $product->id,
                    'product_item_id' => $item?->id,
                    'price_paid' => $price,
                    'discount_amount' => 0.00,
                    'platform_fee' => $fee,
                    'seller_earnings' => $sellerEarnings,
                    'status' => 'completed',
                    'created_at' => $purchaseDate,
                    'updated_at' => $purchaseDate,
                ]);

                if ($price > 0) {
                    $buyerWallet = $buyer->getWallet();
                    $sellerWallet = $product->user?->getWallet();

                    WalletTransaction::create([
                        'wallet_id' => $buyerWallet->id,
                        'user_id' => $buyer->id,
                        'type' => 'purchase',
                        'amount' => -$price,
                        'balance_after' => max(0, (float) $buyerWallet->balance),
                        'status' => 'completed',
                        'reference_id' => "PUR-{$purchase->id}",
                        'description' => $item
                            ? "Compra de ítem '{$item->title}' ({$product->title})"
                            : "Compra de librería '{$product->title}'",
                        'created_at' => $purchaseDate,
                        'updated_at' => $purchaseDate,
                    ]);

                    if ($sellerWallet && $product->user) {
                        WalletTransaction::create([
                            'wallet_id' => $sellerWallet->id,
                            'user_id' => $product->user_id,
                            'type' => 'sale_earnings',
                            'amount' => $sellerEarnings,
                            'balance_after' => (float) $sellerWallet->balance,
                            'status' => 'completed',
                            'reference_id' => "SALE-{$purchase->id}",
                            'description' => "Venta de '{$product->title}' a {$buyer->name}",
                            'created_at' => $purchaseDate,
                            'updated_at' => $purchaseDate,
                        ]);
                    }
                }

                $createdPurchases++;
            }
        }

        // 10. Comentarios y reseñas con calificación de estrellas
        if (ProductComment::count() < 180) {
            $reviewTexts = [
                'Calidad brutal, los archivos vienen súper organizados y listos para arrastrar al proyecto.',
                'Me ahorró horas de producción en un proyecto de cliente. 100% recomendado.',
                'Excelente diseño sonoro y limpieza en cada archivo. Volveré a comprar a este creador.',
                'Muy buena relación calidad-precio, incluso los ítems individuales valen muchísimo la pena.',
                'Lo probé en mi último reel y el resultado se ve de agencia. Súper pulido.',
                'Gran nivel de detalle en las texturas y capas editables. Todo funciona sin problemas.',
                'Pack muy completo y versátil, encaja perfecto con producciones modernas.',
                'Súper útil para prototipar rápido. Ojalá saquen un volumen 2 pronto.',
                'Cumple totalmente con lo prometido en la vista previa. Descarga rápida y sin errores.',
                'Buen pack, aunque me gustaría ver un par de variantes adicionales en futuras actualizaciones.',
            ];

            foreach ($allProducts->random(min(70, $allProducts->count())) as $product) {
                $commentsToCreate = mt_rand(2, 5);
                $commenters = $allUsers->where('id', '!=', $product->user_id)->random(min($commentsToCreate, $allUsers->count() - 1));

                foreach ($commenters as $commenter) {
                    $commentDate = $now->copy()->subDays(mt_rand(0, 35))->subMinutes(mt_rand(0, 1440));
                    ProductComment::create([
                        'user_id' => $commenter->id,
                        'product_id' => $product->id,
                        'body' => $reviewTexts[array_rand($reviewTexts)],
                        'rating' => [5, 5, 5, 4, 4, 3][mt_rand(0, 5)],
                        'created_at' => $commentDate,
                        'updated_at' => $commentDate,
                    ]);
                }
            }
        }

        // 11. Noticias adicionales para poblar /news
        $newsBlueprints = [
            ['title' => 'Cómo maximizar tus ventas con packs modulares e ítems individuales', 'cat' => 'Tutorial', 'excerpt' => 'Aprende a estructurar tus librerías para captar tanto compradores de packs completos como usuarios que buscan un solo recurso clave.'],
            ['title' => 'Tendencias Visuales 2026: Estética Obsidian, Acid Graphics y 3D Minimal', 'cat' => 'Tendencias', 'excerpt' => 'Analizamos los estilos gráficos y sonoros más descargados durante el último trimestre en el marketplace de edenti.'],
            ['title' => 'Nuevo sistema de Guardados en tiempo real para librerías e ítems', 'cat' => 'Actualización', 'excerpt' => 'Ahora puedes marcar y organizar tus librerías e ítems favoritos desde cualquier sección con sincronización instantánea.'],
            ['title' => 'Creador Destacado del Mes: Mateo Vance y su laboratorio analógico', 'cat' => 'Comunidad', 'excerpt' => 'Entrevistamos a uno de los sound designers más populares de la comunidad sobre su flujo de trabajo y recomendaciones para nuevos creadores.'],
            ['title' => 'Guía completa de licencias comerciales para agencias y freelancers', 'cat' => 'Tutorial', 'excerpt' => 'Todo lo que necesitas saber sobre derechos de uso, certificados de compra y uso seguro en campañas publicitarias.'],
            ['title' => 'Programa de Creadores Verificados: beneficios y requisitos actualizados', 'cat' => 'Comunidad', 'excerpt' => 'Conoce cómo obtener la insignia verificada, ganar visibilidad en tendencias y acceder a herramientas exclusivas de promoción.'],
            ['title' => 'Optimiza tus previews de audio, video e imagen para duplicar conversiones', 'cat' => 'Tutorial', 'excerpt' => 'Las librerías con vista previa rápida convierten hasta un 2.4x más. Te mostramos las mejores prácticas de presentación.'],
            ['title' => 'Resumen del Trimestre: más de 500 nuevos recursos creativos en edenti', 'cat' => 'Lanzamiento', 'excerpt' => 'Celebramos el crecimiento de nuestra comunidad con nuevas categorías de 3D, UI Kits y paquetes cinematográficos 4K.'],
        ];

        foreach ($newsBlueprints as $nIdx => $nb) {
            $slug = 'demo-news-'.Str::slug($nb['title']);
            News::firstOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $admin?->id ?? $allUsers->first()->id,
                    'title' => $nb['title'],
                    'category' => $nb['cat'],
                    'excerpt' => $nb['excerpt'],
                    'content' => "{$nb['excerpt']}\n\nEn edenti seguimos impulsando herramientas pensadas para creadores digitales, productores musicales, diseñadores y estudios independientes.\n\n• Explora el catálogo filtrado por categoría, subcategoría y rango de precio.\n• Guarda librerías e ítems individuales para revisar más tarde desde tu panel personal.\n• Sigue a tus creadores favoritos para no perderte ningún lanzamiento.\n\n¡Nos vemos en el marketplace!",
                    'cover_image_path' => "https://picsum.photos/seed/{$slug}/1200/600",
                    'is_published' => true,
                    'published_at' => now()->subDays($nIdx * 3 + 1),
                    'views_count' => mt_rand(35, 640),
                ]
            );
        }

        // 12. Recalcular contadores denormalizados exactos en products y product_items
        DB::statement('
            UPDATE products p
            SET
                likes_count = (SELECT COUNT(*) FROM likes l WHERE l.likeable_type = ? AND l.likeable_id = p.id),
                saves_count = (SELECT COUNT(*) FROM saved_products sp WHERE sp.product_id = p.id),
                sales_count = (SELECT COUNT(*) FROM purchases pu WHERE pu.product_id = p.id AND pu.status = "completed"),
                items_count = (SELECT COUNT(*) FROM product_items pi WHERE pi.product_id = p.id AND pi.deleted_at IS NULL)
        ', [Product::class]);

        DB::statement('
            UPDATE product_items pi
            SET
                likes_count = (SELECT COUNT(*) FROM likes l WHERE l.likeable_type = ? AND l.likeable_id = pi.id),
                saves_count = (SELECT COUNT(*) FROM saved_items si WHERE si.product_item_id = pi.id),
                downloads_count = (SELECT COUNT(*) FROM purchases pu WHERE pu.product_item_id = pi.id AND pu.status = "completed")
        ', [ProductItem::class]);
    }
}
