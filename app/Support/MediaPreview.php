<?php

namespace App\Support;

class MediaPreview
{
    public const AUDIO_EXTENSIONS = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus'];

    public const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v', 'ogv'];

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'];

    public const VALIDATION_MIMES = 'mp3,wav,ogg,m4a,aac,mp4,webm,mov,webp,jpg,jpeg,png,gif';

    /**
     * Detecta si una ruta o URL de preview corresponde a audio, video o imagen.
     */
    public static function detectType(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $cleanPath = parse_url($path, PHP_URL_PATH) ?: $path;
        $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

        if ($extension === '') {
            return null;
        }

        if (in_array($extension, self::AUDIO_EXTENSIONS, true)) {
            return 'audio';
        }

        if (in_array($extension, self::VIDEO_EXTENSIONS, true)) {
            return 'video';
        }

        if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
            return 'image';
        }

        return null;
    }

    /**
     * Etiqueta legible en español para el tipo de preview.
     */
    public static function label(?string $type): string
    {
        return match ($type) {
            'audio' => __('Audio Demo'),
            'video' => __('Video Preview'),
            'image' => __('Vista Previa'),
            default => __('Preview'),
        };
    }

    /**
     * Nombre del ícono de Lucide correspondiente al tipo de media.
     */
    public static function icon(?string $type): string
    {
        return match ($type) {
            'audio' => 'music',
            'video' => 'video',
            'image' => 'image',
            default => 'eye',
        };
    }

    /**
     * Serializa el payload para onclick='window.openMediaPreview(...)' escapando comillas y etiquetas.
     */
    public static function jsonPayload(
        string $src,
        ?string $type = null,
        string $title = 'Preview',
        string $subtitle = '',
        string $poster = '',
        string $href = ''
    ): string {
        return json_encode([
            'type' => $type ?: (self::detectType($src) ?? 'audio'),
            'src' => $src,
            'title' => $title,
            'subtitle' => $subtitle,
            'poster' => $poster,
            'href' => $href,
        ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
