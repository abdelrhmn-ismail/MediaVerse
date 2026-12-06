<?php

declare(strict_types=1);

namespace Modules\Seo\Support;

use XMLWriter;

/**
 * Writes the XML of sitemaps and RSS feeds from plain arrays.
 *
 * An element is written from a value: a string/number is its text, null is skipped,
 * and an array holds children (['tag' => value, ...]), with two special keys:
 * '@attributes' (the element's attributes) and '@text' (its text, next to attributes).
 */
class Xml
{
    /**
     * @param  array<string, string>  $attributes  root attributes (namespaces)
     * @param  list<array{0: string, 1: mixed}>  $children  [tag, value] pairs, repeatable tags allowed
     */
    public static function document(string $root, array $attributes, array $children): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement($root);
        foreach ($attributes as $name => $value) {
            $xml->writeAttribute($name, $value);
        }
        foreach ($children as [$tag, $value]) {
            self::element($xml, $tag, $value);
        }
        $xml->endElement();

        $xml->endDocument();

        return $xml->outputMemory();
    }

    protected static function element(XMLWriter $xml, string $tag, mixed $value): void
    {
        if ($value === null) {
            return;
        }

        $xml->startElement($tag);

        if (is_array($value)) {
            foreach ($value['@attributes'] ?? [] as $name => $attribute) {
                $xml->writeAttribute($name, (string) $attribute);
            }
            if (isset($value['@text'])) {
                $xml->text(self::clean((string) $value['@text']));
            }
            unset($value['@attributes'], $value['@text']);

            foreach ($value as $childTag => $child) {
                // A list under one tag repeats that tag: ['category' => ['A', 'B']].
                if (is_array($child) && array_is_list($child)) {
                    foreach ($child as $item) {
                        self::element($xml, $childTag, $item);
                    }

                    continue;
                }

                self::element($xml, $childTag, $child);
            }
        } else {
            $xml->text(self::clean((string) $value));
        }

        $xml->endElement();
    }

    /** Drops characters that are not allowed in XML 1.0 (they make the whole feed invalid). */
    protected static function clean(string $text): string
    {
        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text);
    }
}
