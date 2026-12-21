<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Whitelist HTML cleaner for admin- and seller-written text. No package: PHP's
 * DOM parses the markup the way a browser would, then every node that is not
 * on the list goes.
 *
 *  - Allowed tags keep no attribute at all, except `href` on `<a>`.
 *  - `href` survives only as http(s), mailto, tel, a site path or an anchor;
 *    the check runs on the parsed (entity-decoded) value, so
 *    `jav&#x61;script:` is caught.
 *  - Dangerous containers (script, style, iframe, svg, form…) are dropped with
 *    their content; any other unknown tag is unwrapped and its text kept.
 *  - A caller may pass a shorter list of allowed tags, never a longer one.
 *  - Comments and processing instructions are dropped.
 *
 * Output is re-serialised by DOM, so text is always escaped.
 */
final class HtmlSanitizer
{
    private const ALLOWED = [
        'p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li', 'a', 'blockquote', 'hr',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'svg', 'math', 'template', 'noscript', 'form', 'textarea', 'select', 'button',
        'input', 'title', 'head', 'link', 'meta', 'base', 'video', 'audio',
    ];

    private const SAFE_HREF = '~^(https?://|mailto:|tel:|/(?![/\\\\])|#)~i';

    /** @param  list<string>  $allowed */
    public static function clean(string $html, array $allowed = self::ALLOWED): string
    {
        if (trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',
            LIBXML_NONET,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $doc->getElementsByTagName('body')->item(0);

        if ($body === null) {
            return '';
        }

        self::cleanChildren($body, array_values(array_intersect($allowed, self::ALLOWED)));

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** @param  list<string>  $allowed */
    private static function cleanChildren(DOMNode $node, array $allowed): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $node->removeChild($child);

                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanChildren($child, $allowed);

            if (in_array($tag, $allowed, true)) {
                self::cleanAttributes($child, $tag);

                continue;
            }

            // Unknown but harmless (div, span, img…): keep the cleaned text.
            while ($child->firstChild !== null) {
                $node->insertBefore($child->firstChild, $child);
            }
            $node->removeChild($child);
        }
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $href = $tag === 'a' ? trim($element->getAttribute('href')) : '';

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $element->removeAttribute($attribute->nodeName);
        }

        if ($tag !== 'a') {
            return;
        }

        // Browsers ignore control characters and spaces inside a scheme.
        $compact = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $href);

        if ($compact !== '' && preg_match(self::SAFE_HREF, $compact) === 1) {
            $element->setAttribute('href', $compact);
            $element->setAttribute('rel', 'nofollow noopener noreferrer');
        }
    }
}
