<?php

namespace App;

use JsonSerializable;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class Product implements JsonSerializable
{
    private const MB_PER_GB = 1000;

    // constructor, which declares and fills all output fields (readonly = they cannot change after creation)
    public function __construct(
        public readonly string $title,
        public readonly float $price,
        public readonly string $imageUrl,
        public readonly int $capacityMB,
        public readonly string $colour,
        public readonly string $availabilityText,
        public readonly bool $isAvailable,
        public readonly ?string $shippingText,
        public readonly ?string $shippingDate,
    ) {
    }

    /**
     * Build one Product per colour variant from a single product card.
     *
     * @return Product[]
     */
    public static function fromProductCard(Crawler $productNode): array
    {
        // extract the raw values from the product card HTML (by CSS class selectors)
        $name = trim($productNode->filter('.product-name')->text());
        $capacityText = str_replace(' ', '', trim($productNode->filter('.product-capacity')->text()));
        $title = trim($name . ' ' . $capacityText);
        $price = self::parsePrice($productNode->filter('.text-lg')->text());
        $imageUrl = $productNode->filter('img')->image()->getUri();
        $capacityMB = self::parseCapacityMB($capacityText);
        [$availabilityText, $shippingText] = self::parseInfoLines($productNode);

        $colours = $productNode->filter('[data-colour]')->each(static fn (Crawler $swatch): string => trim($swatch->attr('data-colour')));

        // for each unique colour create a separate Product object with the same card data
        return array_map(
            static fn (string $colour): Product => new Product(
                title: $title,
                price: $price,
                imageUrl: $imageUrl,
                capacityMB: $capacityMB,
                colour: $colour,
                availabilityText: $availabilityText,
                isAvailable: str_contains($availabilityText, 'In Stock'),
                shippingText: $shippingText,
                shippingDate: $shippingText === null ? null : self::parseShippingDate($shippingText),
            ),
            array_unique($colours)
        );
    }

    // method that returns "title|capacity|colour" - the fingerprint used for de-duplication
    public function getUniqueKey(): string
    {
        return implode('|', [$this->title, $this->capacityMB, $this->colour]);
    }

    // method which tells PHP how to convert this object to JSON (all fields, in declaration order)
    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }

    // parsing the price text ("£799.99") into a float using regex
    private static function parsePrice(string $text): float
    {
        if (!preg_match('/(\d+(?:\.\d+)?)/', $text, $matches)) {
            throw new RuntimeException(sprintf('Unrecognised price: "%s"', trim($text)));
        }

        return (float) $matches[1];
    }

    // parsing the capacity text ("64GB", "100MB") into megabytes using regex
    private static function parseCapacityMB(string $capacityText): int
    {
        if (!preg_match('/(\d+(?:\.\d+)?)\s*(GB|MB)/i', $capacityText, $matches)) {
            throw new RuntimeException(sprintf('Unrecognised capacity: "%s"', $capacityText));
        }

        $value = (float) $matches[1];

        if (strtoupper($matches[2]) === 'GB') {
            $value *= self::MB_PER_GB;
        }

        return (int) $value;
    }

    /**
     * The two ".text-sm" lines on a card are availability (always present,
     * prefixed with "Availability:") and an optional shipping note.
     *
     * @return array{0: string, 1: ?string}
     */
    private static function parseInfoLines(Crawler $productNode): array
    {
        $availabilityText = '';
        $shippingText = null;

        foreach ($productNode->filter('.text-sm') as $element) {
            $line = trim($element->textContent);

            if (str_starts_with($line, 'Availability:')) {
                $availabilityText = trim(substr($line, strlen('Availability:')));
            } else {
                $shippingText = $line;
            }
        }

        return [$availabilityText, $shippingText];
    }

    // parsing shipping date
    private static function parseShippingDate(string $shippingText): ?string
    {
        // ISO format - "Delivery by 2026-08-04"
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $shippingText, $matches)) {
            return $matches[1];
        }

        // verbal format - "Free Delivery 04 Aug 2026" or "Delivered from 25th March"
        if (preg_match('/(\d{1,2})(?:st|nd|rd|th)?\s+([A-Za-z]{3,9})(?:\s+(\d{4}))?/', $shippingText, $matches)) {
            $timestamp = strtotime(sprintf('%s %s %s', $matches[1], $matches[2], $matches[3] ?? date('Y')));

            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        }

        if (stripos($shippingText, 'tomorrow') !== false) {
            return date('Y-m-d', strtotime('tomorrow'));
        }

        return null;
    }
}
