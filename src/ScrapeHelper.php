<?php

namespace App;

use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

class ScrapeHelper
{
    // static method: takes a URL and gives us back a document ready for crawling
    public static function fetchDocument(string $url): Crawler
    {
        // create the HTTP client
        $client = new Client();

        // execute a GET request to the given URL
        $response = $client->get($url);

        // take the raw HTML from the response and wrap it into a Crawler object
        return new Crawler($response->getBody()->getContents(), $url);
    }
}
