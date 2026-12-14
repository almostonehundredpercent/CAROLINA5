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
        $key = 'carol:buying-options:v2:'.hash('sha256', $category.'|'.Str::lower(Str::squish($query)));
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        $catalog = config('carol-repair-catalog');
        $component = $this->componentFor($query, $category, $catalog['components'] ?? []);
        $categories = $component['categories'] ?? ($category && isset($catalog['categories'][$category]) ? [$category] : []);
        $applianceCategory = $category && in_array($category, ['ac', 'tv', 'fan', 'refrigerator'], true)
            ? $category
            : (count($categories) === 1 && in_array($categories[0], ['ac', 'tv', 'fan', 'refrigerator'], true) ? $categories[0] : null);
        $sources = [
            'CitiHardware Legazpi' => fn () => $this->hardware->fetch($query),
            'Wilcon Legazpi' => fn () => $this->wilcon->fetch($query),
        ];
        if ($applianceCategory !== null || $category === null) {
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

        $matches = $offers->filter(fn (array $offer) => $this->matches($query, $offer)
                && $this->fitsEquipment($offer, $categories, $component))
            ->sortBy('price')->unique(fn (array $offer) => $offer['scope'].'|'.$offer['url']);
        $supplierKeys = collect($categories)
            ->flatMap(fn (string $key) => $catalog['categories'][$key]['supplier_keys'] ?? [])
            ->unique();
        $suppliers = $supplierKeys->map(fn (string $key) => $catalog['suppliers'][$key] ?? null)
            ->filter()->values()->all();
        $result = [
            'branch' => $matches->where('scope', 'branch')->take(5)->values()->all(),
            'online' => $matches->where('scope', 'online')->take(5)->values()->all(),
            'recognized_component' => $component ? ['name' => $component['name'], 'categories' => $component['categories']] : null,
            'suppliers' => $suppliers,
            'checked_at' => now('Asia/Manila')->toIso8601String(),
            'unavailable_sources' => $unavailable,
        ];

        if (count($unavailable) !== count($sources)) {
            Cache::put($key, $result, now()->addMinutes(2));
        }

        return $result;
    }

    private function componentFor(string $query, ?string $category, array $components): ?array
    {
        $text = ' '.$this->normalized($query).' ';
        $matches = [];
        foreach ($components as $categoryKey => $parts) {
            if ($category !== null && $category !== $categoryKey) {
                continue;
            }
            foreach ($parts as $name => $aliases) {
                foreach ($aliases as $alias) {
                    $phrase = $this->normalized($alias);
                    if ($phrase === '') {
                        continue;
                    }
                    $variants = [$phrase, $this->pluralPhrase($phrase)];
                    if (count(array_filter($variants, fn (string $variant) => str_contains($text, ' '.$variant.' '))) > 0) {
                        $matches[$name]['name'] = $name;
                        $matches[$name]['categories'][$categoryKey] = $categoryKey;
                        $matches[$name]['length'] = max($matches[$name]['length'] ?? 0, strlen($phrase));
                        $matches[$name]['terms'][$phrase] = $phrase;
                    }
                }
            }
        }
        if ($matches === []) {
            return null;
        }
        uasort($matches, fn (array $a, array $b) => $b['length'] <=> $a['length']);
        $best = reset($matches);
        $bestLength = $best['length'];
        $sameSpecificity = array_filter($matches, fn (array $match) => $match['length'] === $bestLength);
        $categories = collect($sameSpecificity)->flatMap(fn (array $match) => $match['categories'])->unique()->values()->all();

        $terms = collect($sameSpecificity)->flatMap(fn (array $match) => $match['terms'])->unique()->values()->all();

        return ['name' => $best['name'], 'categories' => $categories, 'terms' => $terms];
    }

    private function pluralPhrase(string $phrase): string
    {
        $parts = explode(' ', $phrase);
        $last = array_pop($parts);
        $plural = match (true) {
            preg_match('/[^aeiou]y$/', $last) === 1 => substr($last, 0, -1).'ies',
            preg_match('/(?:s|x|z|ch|sh)$/', $last) === 1 => $last.'es',
            default => $last.'s',
        };

        return implode(' ', [...$parts, $plural]);
    }

    private function fitsEquipment(array $offer, array $categories, ?array $component): bool
    {
        if ($component === null) {
            return true;
        }

        $title = $this->normalized($offer['title'] ?? '');
        $terms = array_merge([$this->normalized($component['name'])], $component['terms'] ?? []);
        $isPartListing = count(array_filter($terms, fn (string $term) => $term !== '' && str_contains($title, ' '.$term.' '))) > 0;
        if (! $isPartListing) {
            return false;
        }

        $isPortableAirCompressor = str_contains($title, ' air compressor ')
            && ! preg_match('/\b(?:aircon|air conditioning|air conditioner|refrigerator|fridge)\b/', $title);
        if ($isPortableAirCompressor) {
            return false;
        }

        $hasExplicitPartLanguage = (bool) preg_match('/\b(?:(?:replacement|spare|repair|service)\s+(?:part|component)|component|motor only|motor assembly|for (?:an? )?(?:aircon|air conditioner|fan|refrigerator|fridge|tv|television))\b/', $title);
        $wholeUnit = [
            'ac' => (bool) preg_match('/\b(?:aircon|air conditioner|air conditioning|window type|split type)\b/', $title)
                && (bool) preg_match('/\b(?:\d+(?:\.\d+)? hp|\d+ btu|complete unit|indoor and outdoor)\b/', $title),
            'fan' => (bool) preg_match('/\b(?:stand|desk|table|ceiling|wall|pedestal|tower|exhaust|electric) fan\b/', $title)
                && (bool) preg_match('/\b(?:\d+(?:\.\d+)? inch|\d+ w|\d+ speed|oscillat|with remote)\b/', $title),
            'refrigerator' => (bool) preg_match('/\b(?:refrigerator|fridge|freezer)\b/', $title)
                && (bool) preg_match('/\b(?:\d+(?:\.\d+)? cu ft|\d+ ltr|\d+ liter|two door|top freezer|no frost)\b/', $title),
            'tv' => (bool) preg_match('/\b(?:smart tv|television|tv)\b/', $title)
                && (bool) preg_match('/\b(?:\d+ inch|\d+k|oled|qled|uhd|4k)\b/', $title),
        ];
        foreach ($categories as $category) {
            if (($wholeUnit[$category] ?? false) && ! $hasExplicitPartLanguage) {
                return false;
            }
        }

        return true;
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
