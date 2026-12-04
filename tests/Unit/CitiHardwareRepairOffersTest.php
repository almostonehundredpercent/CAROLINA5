<?php

use App\Services\CitiHardwareRepairOffers;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class);

test('it returns a PHP offer only when the exact Legazpi variant is purchasable and has stock', function () {
    $variant = [
        'name' => 'THOROSEAL SUPER GRAY',
        'sku' => '1080100003735',
        'quantityAvailable' => 8,
        'attributes' => [
            ['attribute' => ['slug' => 'finish-color'], 'values' => [['name' => 'Gray']]],
        ],
        'pricing' => [
            'onSale' => true,
            'price' => ['gross' => ['currency' => 'PHP', 'amount' => 743]],
            'priceUndiscounted' => ['gross' => ['currency' => 'PHP', 'amount' => 800]],
        ],
    ];
    $product = [
        'name' => 'THOROSEAL WATERPROOFING GRAY POWDER CEMENT',
        'slug' => 'r-waterproofing-thoroseal-super-gal-gray-1080100003735',
        'isAvailable' => true,
        'isAvailableForPurchase' => true,
        'metafields' => ['brand' => 'THOROSEAL', 'model_from_supplier' => 'SUPER'],
        'defaultVariant' => $variant,
    ];
    $unavailable = array_replace($product, ['isAvailable' => false, 'defaultVariant' => array_replace($variant, ['sku' => 'a2'])]);
    $emptyStock = array_replace($product, ['defaultVariant' => array_replace($variant, ['sku' => 'a3', 'quantityAvailable' => 0])]);
    $noBuy = array_replace($product, ['isAvailableForPurchase' => false, 'defaultVariant' => array_replace($variant, ['sku' => 'a4'])]);
    $wrongCurrency = array_replace($product, ['defaultVariant' => array_replace($variant, [
        'sku' => 'a5', 'pricing' => ['price' => ['gross' => ['currency' => 'USD', 'amount' => 4]]],
    ])]);
    $unsafeSlug = array_replace($product, ['slug' => '../stores', 'defaultVariant' => array_replace($variant, ['sku' => 'a6'])]);

    Http::preventStrayRequests()->fake([
        'https://api.citihardware.com/graphql/' => Http::response(['data' => ['products' => ['edges' => array_map(
            fn ($node) => ['node' => $node],
            [$product, $unavailable, $emptyStock, $noBuy, $wrongCurrency, $unsafeSlug],
        )]]]),
    ]);

    $offers = app(CitiHardwareRepairOffers::class)->fetch('THOROSEAL gray');

    expect($offers)->toHaveCount(1)
        ->and($offers[0])->toMatchArray([
            'title' => $product['name'],
            'merchant' => 'CitiHardware',
            'location' => 'Legazpi',
            'url' => 'https://citihardware.com/products/'.$product['slug'],
            'scope' => 'branch',
            'sku' => '1080100003735',
            'price' => 743.0,
            'compare_at_price' => 800.0,
            'brand' => 'THOROSEAL',
            'quality' => 'Model SUPER · Gray',
        ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.citihardware.com/graphql/'
        && $request->method() === 'POST'
        && $request['variables']['channel'] === 'citihardware-legazpi'
        && $request['variables']['search'] === 'THOROSEAL gray'
        && $request['variables']['first'] <= 12
        && ! str_contains($request['query'], 'THOROSEAL gray')
    );
});

test('it distinguishes an empty result from retailer errors', function () {
    Http::preventStrayRequests()->fake([
        'https://api.citihardware.com/graphql/' => Http::sequence()
            ->push(['data' => ['products' => ['edges' => []]]])
            ->push(['errors' => [['message' => 'Catalog temporarily unavailable']]]),
    ]);

    $offers = app(CitiHardwareRepairOffers::class);
    expect($offers->fetch('obsolete part'))->toBe([]);
    expect(fn () => $offers->fetch('door hinge'))->toThrow(RuntimeException::class);
});
