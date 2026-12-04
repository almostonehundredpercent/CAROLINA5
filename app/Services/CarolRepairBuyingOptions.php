<?php

namespace App\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class CarolRepairBuyingOptions
{
    private const UNIT_SPECIFICATION = '/\b\d+(?:[.\/]\d+)? (?:amps|hp|mm|cm|kg|ml|kw|w|v|inch)\b/';

    private const DIMENSIONS = '/\b\d+(?:[.\/]\d+)? x \d+(?:[.\/]\d+)?(?: x \d+(?:[.\/]\d+)?)?\b/';

    public function __construct(
        private CitiHardwareRepairOffers $hardware,
        private WilconRepairOffers $wilcon,
        private ShopifyRepairOffers $appliances,
    ) {}

    public function search(string $query, ?string $category): array
    {
        $key = 'carol:buying-options:'.hash('sha256', $category.'|'.Str::lower(Str::squish($query)));
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        $sources = [
            'CitiHardware Legazpi' => fn () => $this->hardware->fetch($query),
            'Wilcon Legazpi' => fn () => $this->wilcon->fetch($query),
        ];
        if ($category === null || in_array($category, ['ac', 'tv', 'fan', 'refrigerator'], true)) {
            $sources['SM Appliance'] = fn () => $this->appliances->fetch('sm', $query);
            $sources['XTREME Appliances'] = fn () => $this->appliances->fetch('xtreme', $query);
        }

        $offers = collect();
        $unavailable = [];
        foreach ($sources as $name => $fetch) {
            try {
                $offers = $offers->concat($fetch());
            } catch (RuntimeException|HttpClientException) {
                $unavailable[] = $name;
            }
        }

        $matches = $offers->filter(fn (array $offer) => $this->matches($query, $offer))
            ->sortBy('price')->unique(fn (array $offer) => $offer['scope'].'|'.$offer['url']);
        $result = [
            'branch' => $matches->where('scope', 'branch')->take(5)->values()->all(),
            'online' => $matches->where('scope', 'online')->take(5)->values()->all(),
            'checked_at' => now('Asia/Manila')->toIso8601String(),
            'unavailable_sources' => $unavailable,
        ];

        if (count($unavailable) !== count($sources)) {
            Cache::put($key, $result, now()->addMinutes(2));
        }

        return $result;
    }

    private function matches(string $query, array $offer): bool
    {
        $normalized = $this->normalized($query);
        $definition = $this->normalized($offer['title']);
        $model = preg_replace('/[^a-z0-9]/i', '', $query);
        $sku = preg_replace('/[^a-z0-9]/i', '', $offer['sku'] ?? '');
        if ($sku !== '' && strcasecmp($model, $sku) === 0) {
            return true;
        }
        if (preg_match('/\binverter\b/', $normalized)) {
            $nonInverter = str_contains($normalized, 'non inverter');
            if ($nonInverter !== str_contains($definition, 'non inverter') || str_contains($definition, 'inverter grade')) {
                return false;
            }
        }

        foreach ([self::UNIT_SPECIFICATION, self::DIMENSIONS] as $pattern) {
            preg_match_all($pattern, $normalized, $specified);
            preg_match_all($pattern, $definition, $listed);
            if (array_diff($specified[0], $listed[0]) !== []) {
                return false;
            }
        }
        $required = array_diff(explode(' ', $normalized), ['a', 'for', 'in', 'inch', 'type', 'with']);

        return $required !== [] && array_diff($required, explode(' ', $definition)) === [];
    }

    private function normalized(string $value): string
    {
        $value = Str::lower(strtr($value, ['½' => ' 1/2 ', '¼' => ' 1/4 ', '¾' => ' 3/4 ', '×' => 'x']));
        $value = preg_replace('/(?<=\d)\s*(?:amperes?|amps?|a)\b/', ' amps', $value);
        $value = preg_replace('/(?<=\d)(hp|mm|cm|kg|ml|kw|w|v)\b/', ' $1', $value);
        $value = preg_replace('/(?<=\d)\s*watts?\b/', ' w', $value);
        $value = preg_replace('/(?<=\d)\s*volts?\b/', ' v', $value);
        $value = preg_replace('/\binches\b/', 'inch', $value);
        $value = preg_replace('/\s*(?<=\d)\/\s*(?=\d)/', '/', $value);
        $value = preg_replace('/(?<=\d)\s*x\s*(?=\d)/', ' x ', $value);
        $value = preg_replace('/\bair[ -]?(conditioner|conditioning|con)\b|\ba[. ]?c\b/', 'aircon', $value);
        $value = preg_replace('/\bwndw\b/', 'window', $value);
        $value = preg_replace('/\binv\b/', 'inverter', $value);
        $value = preg_replace('/[^\da-z.\/]+|(?<!\d)[.\/]|[.\/](?!\d)/', ' ', $value);

        return Str::squish($value);
    }
}
