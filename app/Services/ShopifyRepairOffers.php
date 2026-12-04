<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ShopifyRepairOffers
{
    public const STORES = [
        'sm' => ['name' => 'SM Appliance Center', 'origin' => 'https://www.smappliance.com'],
        'xtreme' => ['name' => 'XTREME Appliances', 'origin' => 'https://www.xtreme.com.ph'],
    ];

    private const MAX_PREDICTED_PRODUCTS = 4;

    private const APPLIANCE_COLLECTIONS = [
        'sm' => ['tv' => 'tv', 'fridge' => 'refrigerators-and-freezers', 'fan' => 'fans'],
        'xtreme' => ['tv' => 'television', 'fridge' => 'refrigerator', 'fan' => 'electric-fan'],
    ];

    public function fetch(string $store, string $query): array
    {
        $merchant = self::STORES[$store] ?? throw new InvalidArgumentException('Unknown appliance retailer.');
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $collection = $this->airConditionerCollection($store, $query) ?? $this->applianceCollection($store, $query);
        if ($collection !== null) {
            $catalog = $this->request(Http::acceptJson())
                ->get($merchant['origin'].'/collections/'.$collection.'/products.json', ['limit' => 250]);
            $products = $this->productList($this->json($catalog)['products'] ?? null);

            return array_merge(...array_map(
                fn (array $product) => $this->offers($merchant, $product['handle'] ?? '', $product, false),
                $products,
            ));
        }

        $suggestions = $this->request(Http::acceptJson())->get($merchant['origin'].'/search/suggest.json', [
            'q' => Str::substr($query, 0, 160),
            'resources[type]' => 'product',
            'resources[limit]' => 10,
            'resources[options][unavailable_products]' => 'hide',
        ]);
        $hits = $this->productList($this->json($suggestions)['resources']['results']['products'] ?? null);
        $handles = [];
        foreach ($hits as $hit) {
            $handle = $hit['handle'] ?? '';
            if (($hit['available'] ?? null) === true && $this->validHandle($handle)) {
                $handles[$handle] = $handle;
            }
            if (count($handles) === self::MAX_PREDICTED_PRODUCTS) {
                break;
            }
        }

        if ($handles === []) {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $handle) => $this->request($pool->as($handle))->get($merchant['origin'].'/products/'.$handle.'.js'),
            array_values($handles),
        ));

        $offers = [];
        foreach ($responses as $handle => $response) {
            if ($response instanceof Throwable) {
                throw new RuntimeException('The retailer product lookup failed.', previous: $response);
            }
            $offers = array_merge($offers, $this->offers($merchant, $handle, $this->json($response), true));
        }

        return $offers;
    }

    private function airConditionerCollection(string $store, string $query): ?string
    {
        if (! preg_match('/\b\d+(?:[.,]\d+)?\s*hp\b/i', $query)) {
            return null;
        }

        $window = (bool) preg_match('/\b(?:window|wndw|wdw)\b/i', $query);
        $split = (bool) preg_match('/\bsplit\b/i', $query);
        if ($window === $split) {
            return null;
        }

        if ($store === 'xtreme') {
            return $window ? 'window-type-aircon' : 'split-type-aircon';
        }

        $inverter = preg_match('/\b(?:inv|inverter)\b/i', $query)
            && ! preg_match('/\bnon[\s-]+(?:inv|inverter)\b/i', $query);

        return $window && $inverter ? 'inverter-window-type' : 'air-conditioner';
    }

    private function applianceCollection(string $store, string $query): ?string
    {
        if (preg_match('/\b(?:remotes?|mounts?|gaskets?|motors?|blades?|parts?|panels?|brackets?|boards?)\b/i', $query)) {
            return null;
        }

        $category = match (true) {
            (bool) preg_match('/\b(?:tv|television)\b/i', $query) => 'tv',
            (bool) preg_match('/\b(?:fridge|refrigerator|freezer)\b/i', $query) => 'fridge',
            (bool) preg_match('/\bfan\b/i', $query) => 'fan',
            default => null,
        };

        return self::APPLIANCE_COLLECTIONS[$store][$category] ?? null;
    }

    private function request(PendingRequest $request): PendingRequest
    {
        return $request->acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(4);
    }

    private function json(Response $response): array
    {
        if (! $response->successful() || ! is_array($data = $response->json())) {
            throw new RuntimeException('The retailer catalog lookup failed.');
        }

        return $data;
    }

    private function productList(mixed $products): array
    {
        if (! is_array($products) || ! array_is_list($products)) {
            throw new RuntimeException('The retailer catalog did not return a product list.');
        }

        return array_values(array_filter($products, 'is_array'));
    }

    private function validHandle(mixed $handle): bool
    {
        return is_string($handle) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,199}\z/', $handle);
    }

    private function offers(array $merchant, mixed $handle, array $product, bool $centavos): array
    {
        if (! $this->validHandle($handle) || ! is_string($product['title'] ?? null)) {
            return [];
        }

        $variants = $this->productList($product['variants'] ?? null);
        $body = $product[$centavos ? 'description' : 'body_html'] ?? null;
        $quality = is_string($body) ? $this->warranty($body) : null;
        $brand = is_string($product['vendor'] ?? null) ? trim($product['vendor']) : null;
        $url = $merchant['origin'].'/products/'.$handle;
        $offers = [];

        foreach ($variants as $variant) {
            $sku = $variant['sku'] ?? null;
            $rawPrice = $variant['price'] ?? null;
            $variantPrice = is_numeric($rawPrice) ? (float) $rawPrice : 0.0;
            if (($variant['available'] ?? null) !== true || ! is_string($sku) || trim($sku) === ''
                || $variantPrice <= 0 || ! is_finite($variantPrice)) {
                continue;
            }

            $option = (string) ($variant['title'] ?? '');
            $hasOption = $option !== '' && $option !== 'Default Title';
            $variantId = (string) ($variant['id'] ?? '');
            if ($hasOption && ! ctype_digit($variantId)) {
                continue;
            }
            $regular = $variant['compare_at_price'] ?? null;
            $divisor = $centavos ? 100 : 1;

            $offers[] = [
                'title' => $product['title'].($hasOption ? ' · '.$option : ''),
                'merchant' => $merchant['name'],
                'location' => 'Online',
                'url' => $url.($hasOption ? '?variant='.$variantId : ''),
                'sku' => $sku,
                'price' => $variantPrice / $divisor,
                'compare_at_price' => is_numeric($regular) && is_finite((float) $regular) && (float) $regular > $variantPrice
                    ? (float) $regular / $divisor : null,
                'brand' => $brand === '' ? null : $brand,
                'quality' => $quality,
                'scope' => 'online',
            ];
        }

        return $offers;
    }

    private function warranty(string $body): ?string
    {
        $lines = preg_replace('/<\/(?:div|p|li|h[1-6]|td|tr|ul|ol)\s*>|<br\b[^>]*>/i', "\n", $body);
        $lines = html_entity_decode(strip_tags($lines), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_values(array_filter(array_map(Str::squish(...), preg_split('/\R/u', $lines) ?: [])));
        $termPattern = '/\b\d+\s*(?:years?|yrs?|months?|mos?)\b/i';

        foreach ($lines as $index => $line) {
            if (! preg_match('/^warranty(?:\s+(?:terms?|coverage))?(?:\s*:)?\s*(.*)$/i', $line, $match)) {
                continue;
            }
            if (preg_match($termPattern, $match[1])) {
                return Str::limit($match[1], 150);
            }

            $coverage = [];
            foreach (array_slice($lines, $index + 1, 4) as $term) {
                if (! preg_match($termPattern, $term)) {
                    break;
                }
                $coverage[] = $term;
            }

            if ($coverage !== []) {
                return Str::limit(implode(' · ', $coverage), 150);
            }
        }

        return null;
    }
}
