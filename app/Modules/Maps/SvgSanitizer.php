<?php

namespace App\Modules\Maps;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

/**
 * F-23: SVG bez skryptów, event handlerów, foreignObject i zewnętrznych odwołań.
 * Biała lista elementów i atrybutów; wszystko inne powoduje odrzucenie pliku
 * (nie „cichą naprawę”), aby wersja robocza odpowiadała dokładnie zatwierdzanemu plikowi.
 */
final class SvgSanitizer
{
    private const ELEMENTS = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'title', 'desc', 'defs', 'pattern', 'style', 'clipPath', 'linearGradient', 'radialGradient', 'stop', 'use'];

    private const ATTRS = ['id', 'class', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height',
        'points', 'fill', 'stroke', 'stroke-width', 'stroke-dasharray', 'stroke-linecap', 'stroke-linejoin', 'opacity',
        'fill-opacity', 'stroke-opacity', 'transform', 'viewbox', 'xmlns', 'font-family', 'font-size', 'font-weight',
        'text-anchor', 'dominant-baseline', 'pointer-events', 'patternunits', 'patterntransform', 'offset', 'stop-color',
        'tabindex', 'role', 'aria-label', 'aria-labelledby', 'aria-hidden', 'focusable', 'href', 'xlink:href', 'xmlns:xlink',
        'clip-path', 'gradientunits', 'preserveaspectratio', 'letter-spacing', 'font-style', 'style'];

    /** @return array{svg: string, objects: array<string, array{kind:?string, name:?string}>} */
    public function sanitize(string $svg): array
    {
        if (strlen($svg) > 2 * 1024 * 1024 || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            throw new InvalidArgumentException('Plik SVG jest zbyt duży lub zawiera deklaracje DTD.');
        }
        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_use_internal_errors($prev);
        if (! $ok || $dom->documentElement?->localName !== 'svg') {
            throw new InvalidArgumentException('Niepoprawny plik SVG.');
        }
        if (! $dom->documentElement->hasAttribute('viewBox')) {
            throw new InvalidArgumentException('SVG musi mieć atrybut viewBox.');
        }

        $objects = [];
        $ids = [];
        foreach ((new DOMXPath($dom))->query('//*') as $el) {
            /** @var DOMElement $el */
            if (! in_array($el->localName, self::ELEMENTS, true)) {
                throw new InvalidArgumentException("Niedozwolony element <{$el->localName}>.");
            }
            if ($el->localName === 'style') {
                $this->checkCss($el->textContent);
            }
            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                if (str_starts_with($name, 'on')) {
                    throw new InvalidArgumentException("Niedozwolony atrybut zdarzenia {$name}.");
                }
                if (! in_array($name, self::ATTRS, true) && ! str_starts_with($name, 'data-')) {
                    throw new InvalidArgumentException("Niedozwolony atrybut {$name}.");
                }
                if (in_array($name, ['href', 'xlink:href'], true) && ! str_starts_with($attr->value, '#')) {
                    throw new InvalidArgumentException('Zewnętrzne odwołania są niedozwolone.');
                }
                if ($name === 'style') {
                    $this->checkCss($attr->value);
                }
                if (preg_match('/url\(\s*[\'"]?(?!#)/i', $attr->value) || stripos($attr->value, 'javascript:') !== false) {
                    throw new InvalidArgumentException('Zewnętrzne odwołania są niedozwolone.');
                }
            }
            if ($el->hasAttribute('id')) {
                $id = $el->getAttribute('id');
                if (isset($ids[$id])) {
                    throw new InvalidArgumentException("Zduplikowany identyfikator „{$id}”.");
                }
                $ids[$id] = true;
                if (preg_match('/(^|\s)map-object(\s|$)/', $el->getAttribute('class'))) {
                    $objects[$id] = ['kind' => $el->getAttribute('data-kind') ?: null, 'name' => $el->getAttribute('data-name') ?: null];
                }
            }
        }

        // Usuń wymiary stałe – skalowanie przez viewBox.
        $dom->documentElement->removeAttribute('width');
        $dom->documentElement->removeAttribute('height');

        return ['svg' => $dom->saveXML($dom->documentElement), 'objects' => $objects];
    }

    private function checkCss(string $css): void
    {
        if (preg_match('/@import|expression\s*\(|javascript:|url\(\s*[\'"]?(?!#)/i', $css)) {
            throw new InvalidArgumentException('Styl SVG zawiera niedozwolone odwołania.');
        }
    }
}
