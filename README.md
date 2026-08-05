# Magpie PHP Developer Challenge - Web Scraper

**Author:** Eryk Borycki
**email:** praca.borycki@gmail.com

### 1. What the task was about

The goal was to scrape product data from the smartphone listing at
https://www.magpiehq.com/developer-challenge/smartphones and output it as a structured JSON array in `output.json`.

Each product in the output is an object like this:

```json
{
    "title": "iPhone 11 Pro 64GB",
    "price": 799.99,
    "imageUrl": "https://www.magpiehq.com/developer-challenge/images/iphone-11-pro.png",
    "capacityMB": 64000,
    "colour": "Green",
    "availabilityText": "Out of Stock",
    "isAvailable": false,
    "shippingText": null,
    "shippingDate": null
}
```

Key requirements of the challenge:

- **Pagination** - products are spread across 3 pages; the scraper reads the page count dynamically from the pagination links (nothing is hard-coded)
- **Colour variants** - each colour of a phone is treated as a separate product (15 product cards on the site → 20 products in the output)
- **De-duplication** - the same product listed twice on the site (Samsung Galaxy S20 128GB Grey appears on page 1 and 2) is present only once in the output
- **Capacity in MB** - device capacity is converted from GB to MB (`64GB` → `64000`)
- **Shipping date** - parsed into `YYYY-MM-DD` from several text formats: ISO (`Delivery by 2026-08-04`), verbal (`Free Delivery 04 Aug 2026`, `Delivers Monday 3rd Aug 2026`) and relative (`Free Delivery tomorrow`)

### 2. Which libraries I used and why

- **guzzlehttp/guzzle** - HTTP client used to download the pages; it follows redirects automatically
- **symfony/dom-crawler** - parses the downloaded HTML and lets me traverse it; its `image()->getUri()` also resolves relative image paths into absolute URLs
- **symfony/css-selector** - allows `filter()` to use CSS selectors (`.product-name`, `[data-colour]`) instead of verbose XPath

All three were part of the starter template - no extra dependencies were added.

### 3. Code structure

The solution keeps the 3 files from the original template:

- `src/Scrape.php` - the orchestrator: fetches all pages, collects products, de-duplicates them (array keyed by a unique `title|capacity|colour` fingerprint + the `??=` operator) and writes `output.json`
- `src/Product.php` - the product model (readonly DTO, `JsonSerializable`) with a static factory `Product::fromProductCard()` that turns one HTML product card into one `Product` object per colour variant, plus all the parsing logic (price, capacity, availability, shipping date)
- `src/ScrapeHelper.php` - small helper from the template: downloads a URL and wraps the HTML into a `Crawler`

### 4. Running the scraper in the console

```
composer install
php src/Scrape.php
```

Expected console output:

```
Scraped 20 unique products into output.json
```

The result is written to `output.json` in the project root. Requirements: **PHP 8.3+** and **Composer**.

Note: the shipping texts on the site are generated relative to the current date, so `shippingText` / `shippingDate` values may differ between runs - this is expected.

### 5. My approach and a word from me

I treated this as a data-quality exercise, not just an HTML-parsing one: every value goes through a dedicated parser that either returns clean, typed data or throws a clear exception (no silent zeros), and the de-duplication is done with an associative array keyed by a product fingerprint, which keeps the logic to a single line. The page count, image URLs and date formats are all resolved dynamically, so the scraper keeps working if the site adds a page or shifts its delivery dates.
