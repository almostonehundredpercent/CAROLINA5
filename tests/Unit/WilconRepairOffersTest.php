<?php

use App\Services\WilconRepairOffers;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class);

function wilconStorefront(string $main, string $branch = 'Legazpi.'): string
{
    return '<html lang="en"><head><meta charset="UTF-8"></head><body><span class="store-selection"><span class="switcher ">'
        .$branch.'</span></span><main id="maincontent">'.$main.'</main></body></html>';
}

function wilconProduct(string $sku, string $status = 'available', string $branch = 'Legazpi.'): string
{
    return wilconStorefront(<<<HTML
        <div class="product-info-main">
            <h1 class="page-title">Henkel Sista Sanitary Sealant 300ml Transparent</h1>
            <div class="stock {$status}" title="Availability">In stock</div>
            <div class="price-box"><span data-price-type="finalPrice" data-price-amount="458">₱458.00</span></div>
            <form id="product_addtocart_form" data-product-sku="{$sku}"></form>
        </div>
        <table id="product-attribute-specs-table">
            <tr><td>SKU</td><td>{$sku}</td></tr>
            <tr><td>Brand</td><td>Henkel</td></tr>
            <tr><td>Size</td><td>300ml</td></tr>
            <tr><td>Unit of Measurement</td><td>Pc</td></tr>
        </table>
        HTML, $branch);
}

test('it only publishes exact Wilcon Legazpi offers with verified detail-page price and stock', function () {
    $store = 'https://shop.wilcon.com.ph';
    $valid = '/henkel-staf101t-300ml-sista-788600001495.html';
    $out = '/henkel-staf101w-300ml-sista-788600001496.html';
    $different = '/henkel-staf109t-300ml-sista-788600001497.html';
    $fourth = '/henkel-staf109b-300ml-sista-788600001498.html';
    $search = <<<'HTML'
        <h1 class="page-title">Search results for 'Henkel Sista'</h1>
        <div class="search results">
            <a class="product name product-item-name" href="https://example.test/incorrect-788600001494.html">Wrong host</a>
            <a class="product name product-item-name" href="https://shop.wilcon.com.ph/henkel-staf101t-300ml-sista-788600001495.html">In stock</a>
            <a class="product name product-item-name" href="/henkel-staf101w-300ml-sista-788600001496.html">Out of stock</a>
            <a class="product name product-item-name" href="/henkel-staf109t-300ml-sista-788600001497.html">Mismatched SKU</a>
            <a class="product name product-item-name" href="/henkel-staf109b-300ml-sista-788600001498.html">Outside request limit</a>
        </div>
        HTML;
    Http::preventStrayRequests()->fake([
        $store.'/catalogsearch/result/*' => Http::response(wilconStorefront($search)),
        $store.$valid.'?___store=legazpi' => Http::response(wilconProduct('788600001495')),
        $store.$out.'?___store=legazpi' => Http::response(wilconProduct('788600001496', 'unavailable')),
        $store.$different.'?___store=legazpi' => Http::response(wilconProduct('788600001499')),
    ]);

    $offers = app(WilconRepairOffers::class)->fetch('Henkel Sista');

    expect($offers)->toHaveCount(1)
        ->and($offers[0])->toMatchArray([
            'title' => 'Henkel Sista Sanitary Sealant 300ml Transparent',
            'merchant' => 'Wilcon Depot',
            'location' => 'Legazpi',
            'url' => $store.$valid.'?___store=legazpi',
            'scope' => 'branch',
            'sku' => '788600001495',
            'price' => 458.0,
            'compare_at_price' => null,
            'brand' => 'Henkel',
        ]);
    expect($offers[0]['quality'])->toContain('300ml', 'Pc');
    Http::assertSentCount(4);
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'example.test') || str_contains($request->url(), $fourth));
    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && str_contains($request->url(), '/catalogsearch/result/')
        && str_contains($request->url(), '___store=legazpi')
        && urldecode($request->url()) === $store.'/catalogsearch/result/?___store=legazpi&q=Henkel Sista');
});

test('it distinguishes an empty Legazpi result from a wrong branch or retailer outage', function () {
    $search = '<h1>Search results for an old part</h1><div class="message notice">Your search returned no results.</div>';
    Http::preventStrayRequests()->fake([
        'https://shop.wilcon.com.ph/catalogsearch/result/*' => Http::sequence()
            ->push(wilconStorefront($search))
            ->push(wilconStorefront($search, 'Libis.'))
            ->push('Retailer unavailable', 503),
    ]);

    $catalog = app(WilconRepairOffers::class);
    expect($catalog->fetch('Old part'))->toBe([]);
    expect(fn () => $catalog->fetch('Old part'))->toThrow(RuntimeException::class);
    expect(fn () => $catalog->fetch('Old part'))->toThrow(RuntimeException::class);
});

test('it refuses a product detail that falls back to the unscoped storefront', function () {
    $store = 'https://shop.wilcon.com.ph';
    $path = '/henkel-staf101t-300ml-sista-788600001495.html';
    Http::preventStrayRequests()->fake([
        $store.'/catalogsearch/result/*' => Http::response(wilconStorefront(
            '<h1>Sealants</h1><a class="product-item-name" href="'.$path.'">Sealant</a>'
        )),
        $store.$path.'?___store=legazpi' => Http::response(wilconProduct('788600001495', 'available', 'Libis.')),
    ]);

    expect(fn () => app(WilconRepairOffers::class)->fetch('Sealant'))->toThrow(RuntimeException::class);
});
