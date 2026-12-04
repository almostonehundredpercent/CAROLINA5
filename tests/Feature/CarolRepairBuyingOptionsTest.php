<?php

use App\Models\User;
use App\Services\CitiHardwareRepairOffers;
use App\Services\ShopifyRepairOffers;
use App\Services\WilconRepairOffers;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('ranks only comparable available buying options with clear local and online scopes', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $offer = fn (string $title, float $price, string $scope) => [
        'title' => $title, 'merchant' => 'Retailer', 'location' => 'Legazpi',
        'url' => 'https://www.smappliance.com/products/test-'.(int) $price, 'sku' => '', 'price' => $price,
        'brand' => null, 'quality' => null, 'scope' => $scope,
    ];
    $this->mock(CitiHardwareRepairOffers::class, function ($mock) use ($offer) {
        $mock->shouldReceive('fetch')->once()->with('1.5 HP window inverter aircon')->andReturn([
            $offer('Window type 1.5HP inverter AC', 22000, 'branch'),
            $offer('Window type 1.5HP non-inverter AC', 11000, 'branch'),
            $offer('1.5 Year Warranty Window type 2 HP Inverter AC', 12000, 'branch'),
            $offer('Window type 1HP inverter AC', 13000, 'branch'),
        ]);
    });
    $this->mock(WilconRepairOffers::class, fn ($mock) => $mock->shouldReceive('fetch')->once()->with('1.5 HP window inverter aircon')->andReturn([]));
    $this->mock(ShopifyRepairOffers::class, function ($mock) use ($offer) {
        $mock->shouldReceive('fetch')->once()->with('sm', '1.5 HP window inverter aircon')->andReturn([
            $offer('1.5 HP AI WNDW INV AC', 19990, 'online'),
            $offer('1.5 HP Split Type Inverter Air Conditioner', 14000, 'online'),
        ]);
        $mock->shouldReceive('fetch')->once()->with('xtreme', '1.5 HP window inverter aircon')->andReturn([
            $offer('1.5 HP Window Type Inverter Aircon', 21000, 'online'),
        ]);
    });

    $this->actingAsStaff($staff)->postJson('/admin/room-operations/repair-buying-options', [
        'query' => '1.5 HP window inverter aircon', 'category' => 'ac',
    ])->assertOk()
        ->assertJsonCount(1, 'branch')
        ->assertJsonPath('branch.0.price', 22000)
        ->assertJsonCount(2, 'online')
        ->assertJsonPath('online.0.price', 19990)
        ->assertJsonPath('online.1.price', 21000);
});

it('includes non-inverter units and excludes inverter units when requested', function () {
    $offer = fn (string $title, int $price) => [
        'title' => $title, 'price' => $price, 'scope' => 'branch', 'url' => 'https://citihardware.com/'.$price,
    ];
    $this->mock(CitiHardwareRepairOffers::class, fn ($mock) => $mock->shouldReceive('fetch')->once()->andReturn([
        $offer('Window type 1.5 HP Inverter AC', 15000),
        $offer('Window type 1.5 HP Non-Inverter AC', 19000),
    ]));
    $this->mock(WilconRepairOffers::class, fn ($mock) => $mock->shouldReceive('fetch')->once()->andReturn([]));
    $this->mock(ShopifyRepairOffers::class, fn ($mock) => $mock->shouldReceive('fetch')->twice()->andReturn([]));
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->postJson('/admin/room-operations/repair-buying-options', [
            'query' => '1.5 HP window non-inverter aircon', 'category' => 'ac',
        ])->assertOk()->assertJsonCount(1, 'branch')->assertJsonPath('branch.0.price', 19000);
});

it('does not return a cheaper wrong pipe size or retry suppliers for cached results', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $this->mock(CitiHardwareRepairOffers::class, function ($mock) {
        $offer = fn (string $title, float $price) => [
            'title' => $title, 'merchant' => 'CitiHardware', 'location' => 'Legazpi',
            'url' => 'https://citihardware.com/products/elbow', 'sku' => '', 'price' => $price,
            'brand' => null, 'quality' => null, 'scope' => 'branch',
        ];
        $mock->shouldReceive('fetch')->once()->with('1/2 PPR elbow')->andReturn([
            $offer('PPR Elbow 2 inch', 8), $offer('PPR Elbow 1/2 inch', 20),
        ]);
    });
    $this->mock(WilconRepairOffers::class, function ($mock) {
        $mock->shouldReceive('fetch')->once()->with('1/2 PPR elbow')->andReturn([[
            'title' => 'PPR Elbow 1/2 inch', 'merchant' => 'Wilcon', 'location' => 'Legazpi',
            'url' => 'https://shop.wilcon.com.ph/elbow.html', 'sku' => '', 'price' => 19,
            'brand' => null, 'quality' => null, 'scope' => 'branch',
        ]]);
    });
    $this->actingAsStaff($staff);
    foreach (range(1, 2) as $attempt) {
        $this->postJson('/admin/room-operations/repair-buying-options', [
            'query' => '1/2 PPR elbow', 'category' => 'water_supply',
        ])->assertOk()->assertJsonCount(2, 'branch')
            ->assertJsonPath('branch.0.price', 19)->assertJsonPath('branch.1.price', 20);
    }
});
