<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class WilconRepairOffers
{
    private const ROOT = 'https://shop.wilcon.com.ph';

    private const STORE = ['___store' => 'legazpi'];

    public function fetch(string $query): array
    {
        $search = Http::accept('text/html')->withoutRedirecting()->connectTimeout(2)->timeout(8)
            ->get(self::ROOT.'/catalogsearch/result/?'.http_build_query(self::STORE + ['q' => $query]));
        $products = $this->candidates($this->storefront($search));

        if ($products === []) {
            return [];
        }

        $details = Http::pool(function (Pool $pool) use ($products) {
            foreach ($products as $sku => $path) {
                $pool->as($sku)->accept('text/html')->withoutRedirecting()->connectTimeout(2)->timeout(5)
                    ->get(self::ROOT.$path, self::STORE);
            }
        });

        $offers = [];
        $failed = false;
        foreach ($products as $sku => $path) {
            $response = $details[$sku] ?? null;
            if ($response instanceof Response && in_array($response->status(), [404, 410], true)) {
                continue;
            }
            try {
                $offer = $this->offer($this->storefront($response), (string) $sku, $path);
            } catch (RuntimeException) {
                $failed = true;

                continue;
            }
            if ($offer !== null) {
                $offers[] = $offer;
            }
        }

        if ($offers === [] && $failed) {
            throw new RuntimeException('Wilcon Legazpi product pages are unavailable.');
        }

        return $offers;
    }

    private function storefront(mixed $response): DOMXPath
    {
        if (! $response instanceof Response || ! $response->successful()
            || trim($response->body()) === '' || strlen($response->body()) > 4_000_000) {
            throw new RuntimeException('Wilcon Legazpi storefront is unavailable.');
        }

        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $branch = $xpath->evaluate('normalize-space(string(//*['.$this->className('store-selection').']//*['.$this->className('switcher').'][1]))');

        if (rtrim($branch, '.') !== 'Legazpi') {
            throw new RuntimeException('Wilcon did not return its Legazpi storefront.');
        }

        return $xpath;
    }

    private function candidates(DOMXPath $xpath): array
    {
        $products = [];
        $links = $xpath->query('//main//a[@href and '.$this->className('product-item-name').']');
        foreach ($links as $link) {
            $parts = parse_url($link->getAttribute('href'));
            if ($parts === false || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])
                || (isset($parts['host']) && (($parts['scheme'] ?? null) !== 'https' || $parts['host'] !== 'shop.wilcon.com.ph'))) {
                continue;
            }
            $path = $parts['path'] ?? '';
            if (preg_match('/\A\/[a-z0-9-]+-(\d{8,18})(?:\.html)?\z/', $path, $match) !== 1) {
                continue;
            }
            $products[$match[1]] = $path;
            if (count($products) === 3) {
                break;
            }
        }

        return $products;
    }

    private function offer(DOMXPath $xpath, string $sku, string $path): ?array
    {
        $main = $xpath->query('//*['.$this->className('product-info-main').']')->item(0);
        if (! $main instanceof DOMElement) {
            throw new RuntimeException('Wilcon product details are unavailable.');
        }

        $formSku = $xpath->evaluate('string(.//form[@data-product-sku]/@data-product-sku)', $main);
        $stock = $xpath->query('.//*[@title="Availability" and '.$this->className('stock').']', $main);
        if ($formSku !== $sku || $stock->length !== 1
            || ! $xpath->evaluate('boolean(.//*[@title="Availability" and '.$this->className('available').' and normalize-space(.) = "In stock"])', $main)
            || $xpath->evaluate('boolean(.//*[starts-with(@name, "super_attribute[") or @data-role="swatch-options"])', $main)) {
            return null;
        }

        $price = $this->price($xpath, $main, 'finalPrice');
        $title = $this->text($xpath->evaluate('string(.//h1)', $main));
        if ($price === null || $title === '') {
            return null;
        }

        $specifications = [];
        foreach ($xpath->query('//table[@id="product-attribute-specs-table"]//tr') as $row) {
            $label = Str::lower($this->text($xpath->evaluate('string(td[1])', $row)));
            $value = $this->text($xpath->evaluate('string(td[2])', $row), 65);
            if ($value !== '') {
                $specifications[$label] = $value;
            }
        }
        $quality = array_intersect_key($specifications, array_flip([
            'size', 'unit of measurement', 'material', 'model', 'series', 'warranty', 'finish',
        ]));
        $regular = $this->price($xpath, $main, 'oldPrice');

        return [
            'title' => $title,
            'merchant' => 'Wilcon Depot',
            'location' => 'Legazpi',
            'url' => self::ROOT.$path.'?'.http_build_query(self::STORE),
            'scope' => 'branch',
            'sku' => $sku,
            'price' => $price,
            'compare_at_price' => $regular !== null && $regular > $price ? $regular : null,
            'brand' => $specifications['brand'] ?? null,
            'quality' => $quality === [] ? null : $this->text(implode(' · ', array_unique($quality))),
        ];
    }

    private function price(DOMXPath $xpath, DOMElement $main, string $type): ?float
    {
        $nodes = $xpath->query('.//*[@data-price-type="'.$type.'" and @data-price-amount]', $main);
        $node = $nodes->item(0);
        if ($nodes->length !== 1 || ! str_contains($node->textContent, '₱')) {
            return null;
        }
        $amount = $node->getAttribute('data-price-amount');
        $price = is_numeric($amount) ? round((float) $amount, 2) : 0;

        return is_finite($price) && $price > 0 ? $price : null;
    }

    private function text(string $value, int $limit = 190): string
    {
        return Str::limit(Str::squish($value), $limit, '');
    }

    private function className(string $name): string
    {
        return 'contains(concat(" ", normalize-space(@class), " "), " '.$name.' ")';
    }
}
