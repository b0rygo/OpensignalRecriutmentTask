<?php

namespace App;

// load the Composer autoloader, so PHP can find library classes and our classes from src/
require __DIR__ . '/../vendor/autoload.php';

// import the DomCrawler class used for traversing HTML
use Symfony\Component\DomCrawler\Crawler;

class Scrape
{
    // base URL of the scraped site
    private const BASE_URL = 'https://www.magpiehq.com/developer-challenge/smartphones/';
    // path to the output file (relative to this script, not to the working directory)
    private const OUTPUT_FILE = __DIR__ . '/../output.json';

    /** @var array<string, Product> deduplicated products keyed by their unique key */
    private array $products = [];

    public function run(): void
    {
        // fetch the first page with products
        $firstPage = ScrapeHelper::fetchDocument(self::BASE_URL);
        // collect all its products into the array
        $this->collectProducts($firstPage);

        // loop over the remaining pages and collect their products too
        for ($page = 2, $lastPage = $this->getLastPageNumber($firstPage); $page <= $lastPage; $page++) {
            $this->collectProducts(ScrapeHelper::fetchDocument(self::BASE_URL . '?page=' . $page));
        }

        // convert the products into readable, formatted JSON and save it into output.json
        file_put_contents(
            self::OUTPUT_FILE,
            json_encode(array_values($this->products), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
        );

        echo sprintf('Scraped %d unique products into output.json%s', count($this->products), PHP_EOL);
    }

    // method that collects products from one page (the ??= operator keeps only the first occurrence = de-duplication)
    private function collectProducts(Crawler $document): void
    {
        $document->filter('#products .product')->each(function (Crawler $productNode): void {
            foreach (Product::fromProductCard($productNode) as $product) {
                $this->products[$product->getUniqueKey()] ??= $product;
            }
        });
    }

    // method that reads the last page number from the pagination links
    private function getLastPageNumber(Crawler $document): int
    {
        $pageNumbers = $document->filter('#pages a')->each(static fn (Crawler $link): int => (int) trim($link->text()));

        return $pageNumbers === [] ? 1 : max($pageNumbers);
    }
}

// create the Scrape object
$scrape = new Scrape();
// start the whole program (this is what runs on "php src/Scrape.php")
$scrape->run();
