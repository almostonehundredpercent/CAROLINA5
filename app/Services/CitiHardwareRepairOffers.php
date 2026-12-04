<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class CitiHardwareRepairOffers
{
    private const STORE = 'citihardware-legazpi';

    private const SEARCH = <<<'GRAPHQL'
        query ProductListsLite($channel: String!, $search: String!, $first: Int!) {
            products(channel: $channel, search: $search, first: $first) {
                edges {
                    node {
                        name
                        slug
                        metafields
                        isAvailable
                        isAvailableForPurchase
                        defaultVariant {
                            sku
                            quantityAvailable
                            attributes { attribute { slug } values { name } }
                            pricing {
                                onSale
                                price { gross { amount currency } }
                                priceUndiscounted { gross { amount currency } }
                            }
                        }
                    }
                }
            }
        }
        GRAPHQL;

    public function fetch(string $query): array
    {
        $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(4)
            ->post('https://api.citihardware.com/graphql/', [
                'operationName' => 'ProductListsLite',
                'query' => self::SEARCH,
                'variables' => ['channel' => self::STORE, 'search' => $query, 'first' => 12],
            ]);

        $edges = $response->json('data.products.edges');
        if (! $response->successful() || $response->json('errors') || ! is_array($edges) || ! array_is_list($edges)) {
            throw new RuntimeException('CitiHardware Legazpi catalog is unavailable.');
        }

        $offers = [];
        foreach (array_slice($edges, 0, 12) as $edge) {
            $product = $edge['node'] ?? null;
            if (! is_array($product)) {
                throw new RuntimeException('CitiHardware Legazpi returned an invalid product.');
            }
            $offer = $this->offer($product);
            if ($offer !== null) {
                $offers[$offer['sku']] = $offer;
            }
        }

        return array_values($offers);
    }

    private function offer(array $product): ?array
    {
        $slug = $product['slug'] ?? '';
        $title = $this->text($product['name'] ?? null, 180);
        $variant = $product['defaultVariant'] ?? [];
        $sku = $this->text($variant['sku'] ?? null, 80);
        $quantity = $variant['quantityAvailable'] ?? null;
        $price = $this->price(data_get($variant, 'pricing.price.gross'));

        if (($product['isAvailable'] ?? false) !== true || ($product['isAvailableForPurchase'] ?? false) !== true
            || ! is_int($quantity) || $quantity < 1 || $price === null || $title === null || $sku === null
            || ! is_string($slug) || preg_match('/\A[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*\z/', $slug) !== 1) {
            return null;
        }

        $metadata = $product['metafields'] ?? [];
        $model = $this->text($metadata['model_from_supplier'] ?? null);
        $dimensions = $this->text($metadata['dimensions'] ?? null);
        $warranty = $this->text($metadata['warranty'] ?? null);
        $specifications = array_filter([
            $model === null ? null : 'Model '.$model,
            $dimensions === null ? null : 'Listed dimensions '.$dimensions,
            $warranty === null ? null : 'Warranty '.$warranty,
        ]);

        foreach ($variant['attributes'] ?? [] as $attribute) {
            $key = data_get($attribute, 'attribute.slug');
            $value = $this->text(data_get($attribute, 'values.0.name'));
            if ($value !== null && in_array($key, ['material', 'finish-color', 'power-brightness-consumption'], true)) {
                $specifications[] = $value;
            }
        }

        $regular = data_get($variant, 'pricing.onSale') === true
            ? $this->price(data_get($variant, 'pricing.priceUndiscounted.gross'))
            : null;

        return [
            'title' => $title,
            'merchant' => 'CitiHardware',
            'location' => 'Legazpi',
            'url' => 'https://citihardware.com/products/'.$slug,
            'sku' => $sku,
            'price' => $price,
            'compare_at_price' => $regular !== null && $regular > $price ? $regular : null,
            'brand' => $this->text($metadata['brand'] ?? null),
            'quality' => $specifications === [] ? null : Str::limit(implode(' · ', array_unique($specifications)), 190),
            'scope' => 'branch',
        ];
    }

    private function price(mixed $money): ?float
    {
        $amount = data_get($money, 'amount');
        if (data_get($money, 'currency') !== 'PHP' || ! is_numeric($amount)) {
            return null;
        }

        $price = round((float) $amount, 2);

        return is_finite($price) && $price > 0 ? $price : null;
    }

    private function text(mixed $value, int $limit = 65): ?string
    {
        if (! is_string($value) || ($value = Str::squish(strip_tags($value))) === '') {
            return null;
        }

        return Str::limit($value, $limit, '');
    }
}
