<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

class SvgSanitizerService
{
    /**
     * Maximum allowed SVG file size in bytes (64 KB).
     */
    public const MAX_SVG_SIZE_BYTES = 65536;

    /**
     * Whitelist of allowed SVG tags.
     */
    protected const ALLOWED_TAGS = [
        'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon',
        'ellipse', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clipPath', 'mask'
    ];

    /**
     * Whitelist of allowed SVG attributes.
     */
    protected const ALLOWED_ATTRIBUTES = [
        'viewbox', 'xmlns', 'fill', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'd', 'points', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
        'width', 'height', 'transform', 'opacity', 'fill-opacity', 'stroke-opacity',
        'id', 'class', 'style', 'offset', 'stop-color', 'stop-opacity', 'gradientunits',
        'clip-path', 'clip-rule', 'fill-rule'
    ];

    /**
     * Sanitize SVG markup string.
     *
     * @param string $rawSvg
     * @return array{inner_content: string, full_svg: string, viewbox: string}
     * @throws \InvalidArgumentException
     */
    public static function sanitize(string $rawSvg): array
    {
        $rawSvg = trim($rawSvg);

        if (empty($rawSvg)) {
            throw new \InvalidArgumentException('SVG markup cannot be empty.');
        }

        if (strlen($rawSvg) > self::MAX_SVG_SIZE_BYTES) {
            throw new \InvalidArgumentException('SVG file size exceeds the maximum permitted limit of 64 KB.');
        }

        // Quick check for obvious script / event injections before XML parse
        $lower = strtolower($rawSvg);
        if (preg_match('/<\s*(script|iframe|object|embed|foreignobject|applet)/i', $lower)) {
            throw new \InvalidArgumentException('SVG contains disallowed executable elements (<script>, <iframe>, <object>, etc.).');
        }

        if (preg_match('/\bon[a-z]+\s*=/i', $lower)) {
            throw new \InvalidArgumentException('SVG contains disallowed inline event handlers (e.g. onload, onclick).');
        }

        if (preg_match('/(javascript:|vbscript:|data:text\/html)/i', $lower)) {
            throw new \InvalidArgumentException('SVG contains disallowed script protocol references.');
        }

        // Clean out XML prolog, DOCTYPE and comments to prevent XXE
        $cleanedSvg = preg_replace('/<\?xml[^\?>]*\?>/i', '', $rawSvg);
        $cleanedSvg = preg_replace('/<!DOCTYPE[^>]*>/i', '', $cleanedSvg);
        $cleanedSvg = preg_replace('/<!--.*?-->/s', '', $cleanedSvg);
        $cleanedSvg = trim($cleanedSvg);

        if (!Str::contains(strtolower($cleanedSvg), '<svg')) {
            throw new \InvalidArgumentException('Invalid SVG: Missing root <svg> element.');
        }

        // Load into DOMDocument securely
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $previousLibxml = libxml_use_internal_errors(true);
        libxml_clear_errors();

        // Disallow external entity loading for XXE protection
        $loadFlags = LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR;
        if (defined('LIBXML_NOENT')) {
            // Do NOT substitute entities
        }

        $loaded = $dom->loadXML($cleanedSvg, $loadFlags);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxml);

        if (!$loaded || !$dom->documentElement) {
            throw new \InvalidArgumentException('Malformed SVG markup: XML parser could not process the content.');
        }

        $root = $dom->documentElement;
        if (strtolower($root->nodeName) !== 'svg') {
            throw new \InvalidArgumentException('Malformed SVG: Root element must be <svg>.');
        }

        // Inline CSS class styles (e.g. .cls-3 { fill: #25f4ee; }) into element attributes
        self::inlineStyleDeclarations($dom);

        // Extract or compute viewBox
        $viewBox = $root->getAttribute('viewBox') ?: $root->getAttribute('viewbox');
        $width = $root->getAttribute('width');
        $height = $root->getAttribute('height');

        if (empty($viewBox)) {
            $w = preg_replace('/[^\d\.]/', '', $width ?: '24') ?: '24';
            $h = preg_replace('/[^\d\.]/', '', $height ?: '24') ?: '24';
            $viewBox = "0 0 {$w} {$h}";
        }

        // Add default width & height only when missing
        if (empty($width) || empty($height)) {
            $width = '24';
            $height = '24';
        }

        // Deep sanitize all DOM nodes
        self::sanitizeNode($root);

        // Extract clean inner markup
        $innerHtml = '';
        foreach ($root->childNodes as $child) {
            $innerHtml .= $dom->saveXML($child);
        }
        $innerHtml = trim($innerHtml);

        if (empty($innerHtml)) {
            throw new \InvalidArgumentException('SVG does not contain valid graphical vector elements.');
        }

        // Preserve original fill on root if present; do not force currentColor
        $rootFillAttr = $root->hasAttribute('fill') ? ' fill="' . htmlspecialchars($root->getAttribute('fill'), ENT_QUOTES, 'UTF-8') . '"' : '';

        $fullSvg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="%s" width="%s" height="%s"%s>%s</svg>',
            htmlspecialchars($viewBox, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($width, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($height, ENT_QUOTES, 'UTF-8'),
            $rootFillAttr,
            $innerHtml
        );

        return [
            'inner_content' => $innerHtml,
            'full_svg' => $fullSvg,
            'viewbox' => $viewBox,
        ];
    }

    /**
     * Inline simple CSS class declarations (e.g. fill, stroke) into explicit attributes
     * before stripping <style> tags, preventing silent loss of color information.
     */
    protected static function inlineStyleDeclarations(DOMDocument $dom): void
    {
        $xpath = new DOMXPath($dom);
        $styleNodes = $xpath->query("//*[local-name()='style']");
        if (!$styleNodes || $styleNodes->length === 0) {
            return;
        }

        $allowedCssProperties = [
            'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
            'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'opacity',
            'fill-opacity', 'stroke-opacity', 'fill-rule', 'clip-rule', 'color',
            'stop-color', 'stop-opacity'
        ];

        foreach ($styleNodes as $styleNode) {
            $cssContent = $styleNode->textContent;

            // Strip CSS comments
            $cssContent = preg_replace('/\/\*.*?\*\//s', '', $cssContent);

            // Match simple rules: selector { property: value; ... }
            if (preg_match_all('/([^{]+)\{([^}]+)\}/', $cssContent, $rules, PREG_SET_ORDER)) {
                foreach ($rules as $rule) {
                    $selectors = explode(',', $rule[1]);
                    $declarations = explode(';', $rule[2]);

                    $parsedProps = [];
                    foreach ($declarations as $decl) {
                        if (str_contains($decl, ':')) {
                            [$prop, $val] = explode(':', $decl, 2);
                            $prop = strtolower(trim($prop));
                            $val = trim($val);

                            // Disallow javascript/url/expression in CSS values
                            if (preg_match('/(javascript:|expression|url\s*\(|behavior)/i', $val)) {
                                continue;
                            }

                            if (in_array($prop, $allowedCssProperties, true)) {
                                $parsedProps[$prop] = $val;
                            }
                        }
                    }

                    if (empty($parsedProps)) {
                        continue;
                    }

                    foreach ($selectors as $sel) {
                        $sel = trim($sel);
                        // Process simple class selectors (.cls-3, .st0, etc.)
                        if (preg_match('/^\.([a-zA-Z0-9_-]+)$/', $sel, $classMatch)) {
                            $className = $classMatch[1];
                            $matchedElements = $xpath->query(
                                "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$className} ')]"
                            );

                            if ($matchedElements) {
                                foreach ($matchedElements as $matchedEl) {
                                    if ($matchedEl instanceof DOMElement) {
                                        foreach ($parsedProps as $prop => $val) {
                                            if (!$matchedEl->hasAttribute($prop)) {
                                                $matchedEl->setAttribute($prop, $val);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Remove the <style> element
            $styleNode->parentNode?->removeChild($styleNode);
        }
    }

    /**
     * Recursively inspect and sanitize DOM nodes.
     */
    protected static function sanitizeNode(DOMNode $node): void
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }

        $tagName = strtolower($node->nodeName);

        // If tag is not whitelisted, remove it
        if (!in_array($tagName, self::ALLOWED_TAGS, true)) {
            $node->parentNode?->removeChild($node);
            return;
        }

        // Sanitize attributes
        if ($node->hasAttributes()) {
            $attrsToRemove = [];
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->name);
                $attrValue = strtolower(trim($attr->value));

                // Disallow event handlers
                if (Str::startsWith($attrName, 'on')) {
                    $attrsToRemove[] = $attr->name;
                    continue;
                }

                // Check allowed attributes list
                if (!in_array($attrName, self::ALLOWED_ATTRIBUTES, true)) {
                    $attrsToRemove[] = $attr->name;
                    continue;
                }

                // Disallow dangerous URI schemes in attributes (href, xlink:href, style, etc.)
                if (preg_match('/(javascript:|data:|vbscript:|url\s*\([\'"]?http)/i', $attrValue)) {
                    $attrsToRemove[] = $attr->name;
                    continue;
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $node->removeAttribute($attrName);
            }
        }

        // Recurse children
        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            self::sanitizeNode($child);
        }
    }
}
