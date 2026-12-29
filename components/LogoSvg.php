<?php

namespace app\components;

use yii\base\InvalidArgumentException;

/**
 * Validates and normalises logo packages: single, self-contained SVG files.
 *
 * Packages are printed inline on public pages, so only an allowlist of drawing, style and
 * animation elements is accepted; scripts and external resources are rejected.
 * See resources/logos/README.md for the package format.
 */
class LogoSvg {
    public const MAX_BYTES = 1024 * 1024;

    private const SVG_NS = 'http://www.w3.org/2000/svg';
    private const XLINK_NS = 'http://www.w3.org/1999/xlink';

    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style', 'image',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textPath',
        'linearGradient', 'radialGradient', 'stop', 'pattern', 'clipPath', 'mask', 'marker', 'filter',
        'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feConvolveMatrix',
        'feDiffuseLighting', 'feDisplacementMap', 'feDistantLight', 'feDropShadow', 'feFlood',
        'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR', 'feGaussianBlur', 'feMerge', 'feMergeNode',
        'feMorphology', 'feOffset', 'fePointLight', 'feSpecularLighting', 'feSpotLight', 'feTile', 'feTurbulence',
        'animate', 'animateMotion', 'animateTransform', 'mpath', 'set',
    ];

    private const TEXT_ONLY_ELEMENTS = ['title', 'desc', 'style'];

    private const RASTER_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    private const DATA_IMAGE = '~^data:image/(png|jpe?g|webp|gif);base64,[A-Za-z0-9+/=\s]+$~i';

    /**
     * Turns an uploaded file (SVG or raster image) into a normalised package.
     * @throws InvalidArgumentException with a message that can be shown to the admin
     */
    public static function fromFile(string $path): string {
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false || $contents === '') {
            throw new InvalidArgumentException('The file is empty or cannot be read.');
        }

        $size = @getimagesizefromstring($contents);

        if ($size !== false && in_array($size['mime'], self::RASTER_TYPES, true)) {
            $contents = sprintf(
                '<svg xmlns="%s" viewBox="0 0 %2$d %3$d"><image width="%2$d" height="%3$d" href="data:%4$s;base64,%5$s"/></svg>',
                self::SVG_NS,
                $size[0],
                $size[1],
                $size['mime'],
                base64_encode($contents)
            );
        }

        return self::normalize($contents);
    }

    /**
     * @throws InvalidArgumentException with a message that can be shown to the admin
     */
    public static function normalize(string $svg): string {
        // Room for the base64 overhead of raster images.
        if (strlen($svg) > self::MAX_BYTES * 1.5) {
            throw new InvalidArgumentException('The file is too large.');
        }

        // Design tools often export the standard SVG doctype: drop it, but never accept entity definitions.
        $svg = (string) preg_replace('~<!DOCTYPE[^\[>]*>~i', '', $svg, 1);

        if (stripos($svg, '<!DOCTYPE') !== false || stripos($svg, '<!ENTITY') !== false) {
            throw new InvalidArgumentException('Document type definitions are not allowed.');
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $loaded ? $document->documentElement : null;

        if ($root === null || $root->localName !== 'svg' || $root->namespaceURI !== self::SVG_NS) {
            throw new InvalidArgumentException('The file is not a valid SVG, PNG, JPG or WebP image.');
        }

        self::cleanElement($root);
        self::ensureViewBox($root);

        return (string) $document->saveXML($root);
    }

    private static function cleanElement(\DOMElement $element): void {
        if ($element->prefix !== '' || ! in_array($element->localName, self::ELEMENTS, true)) {
            throw new InvalidArgumentException("The element <{$element->nodeName}> is not allowed.");
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            self::cleanAttribute($element, $attribute);
        }

        if ($element->localName === 'style') {
            self::assertSafeCss($element->textContent);
        }

        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                if (in_array($element->localName, self::TEXT_ONLY_ELEMENTS, true)) {
                    throw new InvalidArgumentException("<{$element->localName}> may only contain text.");
                }

                // Editor metadata (Inkscape, Illustrator, Affinity) is dropped.
                if ($child->namespaceURI !== self::SVG_NS || $child->localName === 'metadata') {
                    $element->removeChild($child);
                } else {
                    self::cleanElement($child);
                }
            } elseif (! $child instanceof \DOMText) {
                // Comments and processing instructions. CDATA sections are DOMText.
                $element->removeChild($child);
            }
        }
    }

    private static function cleanAttribute(\DOMElement $element, \DOMAttr $attribute): void {
        $name = $attribute->localName;
        $value = trim($attribute->value);

        if ($attribute->namespaceURI !== null && $attribute->namespaceURI !== self::XLINK_NS) {
            $element->removeAttributeNode($attribute);

            return;
        }

        if (stripos($name, 'on') === 0) {
            throw new InvalidArgumentException("The attribute \"{$name}\" is not allowed: packages cannot contain JavaScript.");
        }

        if (strtolower($name) === 'href') {
            $isImage = $element->localName === 'image' && preg_match(self::DATA_IMAGE, $value);

            if (! $isImage && ! preg_match('~^#[^\s]+$~', $value)) {
                throw new InvalidArgumentException('Links to other files are not allowed: images must be embedded.');
            }

            return;
        }

        if ($name === 'attributeName' && preg_match('~^(on|(xlink:)?href)~i', $value)) {
            throw new InvalidArgumentException("Animating \"{$value}\" is not allowed.");
        }

        self::assertSafeCss($value);
    }

    private static function assertSafeCss(string $css): void {
        if (strpos($css, '\\') !== false) {
            throw new InvalidArgumentException('Backslash escapes are not allowed in styles.');
        }

        if (preg_match('~@import|@font-face|image-set\s*\(|\bsrc\s*\(|javascript:~i', $css, $match)) {
            throw new InvalidArgumentException("\"{$match[0]}\" is not allowed in styles.");
        }

        preg_match_all('~url\(\s*(["\']?)(.*?)\1\s*\)~is', $css, $urls);

        // Every "url(" must have been understood by the expression above.
        if (count($urls[2]) !== preg_match_all('~url\s*\(~i', $css)) {
            throw new InvalidArgumentException('The styles contain an invalid url().');
        }

        foreach ($urls[2] as $url) {
            if (strpos($url, '#') !== 0 && ! preg_match(self::DATA_IMAGE, $url)) {
                throw new InvalidArgumentException('Styles cannot load other files.');
            }
        }
    }

    /** The page decides the size, so the package needs a viewBox instead of a width and height. */
    private static function ensureViewBox(\DOMElement $root): void {
        if (! $root->hasAttribute('viewBox')) {
            $width = (float) $root->getAttribute('width');
            $height = (float) $root->getAttribute('height');

            if ($width <= 0 || $height <= 0) {
                throw new InvalidArgumentException('The SVG needs a viewBox.');
            }
            $root->setAttribute('viewBox', "0 0 {$width} {$height}");
        }
        $root->removeAttribute('width');
        $root->removeAttribute('height');
    }
}
