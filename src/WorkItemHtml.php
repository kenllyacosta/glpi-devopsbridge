<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use Glpi\RichText\RichText;
use InvalidArgumentException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Native GLPI normalization followed by a formatting-only outbound policy. No remote resource fetch. */
final class WorkItemHtml
{
    /** @param array<string, mixed> $catalog
     * @return list<string>
     */
    public static function references(array $catalog, string $type): array
    {
        $references = [];
        foreach ($catalog['selected_types'][$type]['fields'] ?? [] as $field) {
            if (($field['type'] ?? '') === 'html' && ($field['writable'] ?? false)) {
                if (!is_string($field['reference'] ?? null)) {
                    throw new InvalidArgumentException('Invalid HTML field metadata.');
                }
                $references[] = $field['reference'];
            }
        }
        return $references;
    }

    /** @param array<string, mixed> $catalog
     * @param array<string, scalar> $fields
     * @return array<string, scalar>
     */
    public static function normalize(array $catalog, string $type, array $fields): array
    {
        foreach (self::references($catalog, $type) as $reference) {
            if (!array_key_exists($reference, $fields) || $fields[$reference] === '') {
                continue;
            }
            if (!is_string($fields[$reference])) {
                throw new InvalidArgumentException('HTML fields require authored text.');
            }
            $fields[$reference] = self::sanitize($fields[$reference]);
        }
        return $fields;
    }

    /** Approved payloads cannot be silently transformed immediately before sending.
     * @param array<string, mixed> $catalog
     * @param array<string, scalar> $fields
     */
    public static function assertCanonical(array $catalog, string $type, array $fields): void
    {
        if (self::normalize($catalog, $type, $fields) !== $fields) {
            throw new InvalidArgumentException('Rich text changed after review; a fresh approval is required.');
        }
    }

    public static function sanitize(string $html): string
    {
        if (strlen($html) > 32768 || !mb_check_encoding($html, 'UTF-8')) {
            throw new InvalidArgumentException('Rich text exceeds its input budget or has invalid encoding.');
        }
        $normalized = RichText::getSafeHtml($html);
        if (strlen($normalized) > 262144) {
            throw new InvalidArgumentException('Native rich text normalization exceeds its budget.');
        }
        // This intermediate limit exceeds the checked input, preventing silent sanitizer truncation.
        $config = (new HtmlSanitizerConfig())->withMaxInputLength(262144)->allowLinkSchemes(['https', 'http', 'mailto']);
        foreach (
            ['p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
            'blockquote', 'pre', 'code', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody',
            'tfoot', 'tr', 'th', 'td', 'hr', 'a', 'sub', 'sup'] as $element
        ) {
            $config = $config->allowElement($element);
        }
        $config = $config->allowAttribute('href', ['a'])->allowAttribute('title', ['a'])
            ->allowAttribute('colspan', ['td', 'th'])->allowAttribute('rowspan', ['td', 'th']);
        foreach (
            ['script', 'style', 'iframe', 'img', 'picture', 'source', 'video', 'audio', 'object',
            'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select'] as $element
        ) {
            $config = $config->dropElement($element);
        }
        $safe = (new HtmlSanitizer($config))->sanitize($normalized);
        if (strlen($safe) > 32768) {
            throw new InvalidArgumentException('Sanitized rich text exceeds its output budget.');
        }
        return $safe;
    }
}
