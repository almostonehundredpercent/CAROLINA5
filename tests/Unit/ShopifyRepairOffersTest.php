<?php

use App\Services\ShopifyRepairOffers;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class);

test('window ac lookup returns published variant prices, scope, and warranty without suggesting unavailable variants', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.smappliance.com/collections/inverter-window-type/products.json*' => Http::response(['products' => [[
            'handle' => 'ac-window',
            'title' => 'Brand 1.5 HP Window Inverter AC',
            'vendor' => 'Brand',
            'body_html' => '<div><strong>Warranty Term</strong></div><ul><li>Parts: 1 Year / 10 Years Compressor</li><li>Labor: 1 Year</li></ul><div>General Specification</div><ul><li>Power: 230 V</li></ul>',
            'variants' => [
                ['id' => 12, 'title' => 'White', 'available' => true, 'sku' => 'AC-12-W', 'price' => '19990.00', 'compare_at_price' => '26395.00'],
                ['id' => 13, 'title' => 'Black', 'available' => false, 'sku' => 'AC-12-B', 'price' => '18800.00'],
            ],
        ]]]),
    ]);

    $offers = (new ShopifyRepairOffers)->fetch('sm', '1.5 hp window inverter AC');

    expect($offers)->toBe([[
        'title' => 'Brand 1.5 HP Window Inverter AC · White',
        'merchant' => 'SM Appliance Center',
        'location' => 'Online',
        'url' => 'https://www.smappliance.com/products/ac-window?variant=12',
        'sku' => 'AC-12-W',
        'price' => 19990.0,
        'compare_at_price' => 26395.0,
        'brand' => 'Brand',
        'quality' => 'Parts: 1 Year / 10 Years Compressor · Labor: 1 Year',
        'scope' => 'online',
    ]]);
    Http::assertSentCount(1);
});

test('predictive hits are read from fixed product URLs and use the variant price in centavos', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.xtreme.com.ph/search/suggest.json*' => Http::response(['resources' => ['results' => ['products' => [
            ['available' => true, 'handle' => '32-basic-tv', 'url' => 'https://wrong.example/product', 'price' => '100'],
            ['available' => true, 'handle' => '../../wrong'],
            ['available' => false, 'handle' => 'out-of-stock-tv'],
        ]]]]),
        'https://www.xtreme.com.ph/products/32-basic-tv.js' => Http::response([
            'title' => 'XTREME 32-inch LED TV',
            'vendor' => 'XTREME',
            'description' => '<p>Warranty: 2 years on parts and labor</p>',
            'variants' => [['id' => 66, 'title' => 'Default Title', 'sku' => 'MF-3200', 'available' => true, 'price' => 799950]],
        ]),
    ]);

    $offers = (new ShopifyRepairOffers)->fetch('xtreme', 'MF-3200');

    expect($offers)->toHaveCount(1)
        ->and($offers[0]['sku'])->toBe('MF-3200')
        ->and($offers[0]['price'])->toBe(7999.5)
        ->and($offers[0]['url'])->toBe('https://www.xtreme.com.ph/products/32-basic-tv')
        ->and($offers[0]['quality'])->toBe('2 years on parts and labor');
    Http::assertSentCount(2);
});

test('finds priced online televisions through the public collection instead of multiple per-item requests', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.xtreme.com.ph/collections/television/products.json*' => Http::response(['products' => [[
            'handle' => '32-led-tv',
            'title' => 'XTREME 32-inch LED TV',
            'variants' => [['id' => 25, 'title' => 'Default Title', 'sku' => 'MF-3200', 'available' => true, 'price' => '7995.00']],
        ]]]),
    ]);

    $offers = (new ShopifyRepairOffers)->fetch('xtreme', '32 inch led tv');

    expect($offers)->toHaveCount(1)->and($offers[0]['price'])->toBe(7995.0);
    Http::assertSentCount(1);
});

test('an empty catalog result differs from a failed or malformed lookup', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.smappliance.com/search/suggest.json*' => Http::sequence()
            ->push(['resources' => ['results' => ['products' => []]]])
            ->pushStatus(503)
            ->push(['resources' => ['results' => []]]),
    ]);
    $adapter = new ShopifyRepairOffers;

    expect($adapter->fetch('sm', 'bad model number'))->toBe([]);
    expect(fn () => $adapter->fetch('sm', 'other model'))->toThrow(RuntimeException::class);
    expect(fn () => $adapter->fetch('sm', 'other model'))->toThrow(RuntimeException::class);
    Http::assertSentCount(3);
});
