<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Etiquetas HTML permitidas en artículos de noticias.
     *
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'hr',
        'a', 'img', 'span', 'div', 'figure', 'figcaption',
    ];

    /**
     * Atributos permitidos por etiqueta.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];

    /**
     * Limpia HTML potencialmente peligroso conservando únicamente formato seguro.
     */
    public static function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="__sanitizer_root__">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('__sanitizer_root__');
        if (! $root) {
            return e($html);
        }

        self::cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    private static function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                // Eliminar completamente etiquetas ejecutables o incrustadas peligrosas
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math'], true)) {
                    $node->removeChild($child);

                    continue;
                }

                // Limpiar hijos primero
                self::cleanNode($child);

                // Si la etiqueta no está permitida, desenvolver su contenido de texto/hijos seguros
                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }

                // Filtrar atributos
                $allowedAttrs = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
                $attrNames = [];
                foreach ($child->attributes as $attr) {
                    $attrNames[] = $attr->name;
                }

                foreach ($attrNames as $attrName) {
                    $lowerAttr = strtolower($attrName);
                    if (! in_array($lowerAttr, $allowedAttrs, true)) {
                        $child->removeAttribute($attrName);

                        continue;
                    }

                    $value = trim($child->getAttribute($attrName));
                    if (in_array($lowerAttr, ['href', 'src'], true) && ! self::isSafeUrl($value)) {
                        $child->removeAttribute($attrName);
                    }
                }

                if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
