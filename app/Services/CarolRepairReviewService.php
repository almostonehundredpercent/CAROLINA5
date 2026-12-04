<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CarolRepairReviewService
{
    public function review(int $roomId, string $problem, ?string $assetReference): array
    {
        $catalog = config('carol-repair-catalog');
        $categoryKey = $this->categoryKey($problem, $catalog['categories'])
            ?? $this->categoryKey($assetReference ?? '', $catalog['categories']);
        $category = $catalog['categories'][$categoryKey] ?? null;
        $suppliers = collect($category['supplier_keys'] ?? [])
            ->map(fn (string $key) => $catalog['suppliers'][$key])
            ->all();

        return [
            'category' => $category ? ['key' => $categoryKey, 'label' => $category['label']] : null,
            'materials' => $category['materials'] ?? [],
            'suppliers' => $suppliers,
            'history' => $this->history($roomId, $problem, $assetReference),
        ];
    }

    private function history(int $roomId, string $problem, ?string $assetReference): array
    {
        $problem = $this->normalized($problem);
        $asset = $this->normalized($assetReference ?? '');
        $now = now('UTC');
        $rows = DB::table('room_work_orders')
            ->where('room_id', $roomId)
            ->where('kind', 'repair')
            ->where('status', 'complete')
            ->whereBetween('completed_at', [$now->copy()->subDays(30), $now])
            ->when($asset === '', fn ($query) => $query->whereNull('asset_reference'),
                fn ($query) => $query->whereNotNull('asset_reference'))
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get(['id', 'problem', 'notes', 'asset_reference', 'verified_cause', 'actual_cost', 'repair_cost', 'completed_at'])
            ->filter(function ($order) use ($asset, $problem) {
                return $asset !== ''
                    ? $this->normalized($order->asset_reference) === $asset
                    : $this->normalized($order->problem ?: $order->notes) === $problem;
            })
            ->map(function ($order) {
                $cost = $order->actual_cost ?? $order->repair_cost;

                return [
                    'id' => (int) $order->id,
                    'problem' => $order->problem ?: $order->notes,
                    'cause' => $order->verified_cause,
                    'completed_at' => Carbon::parse($order->completed_at, 'UTC')->setTimezone('Asia/Manila')->toIso8601String(),
                    'cost' => $cost === null ? null : (float) $cost,
                ];
            })
            ->values();
        $priced = $rows->whereNotNull('cost');
        $comparable = $priced->filter(fn (array $order) => $this->normalized($order['problem']) === $problem);

        return [
            'match_basis' => $asset === '' ? 'exact_problem' : 'asset',
            'count' => $rows->count(),
            'priced_count' => $priced->count(),
            'comparable_count' => $comparable->count(),
            'total' => $priced->isEmpty() ? null : round($priced->sum('cost'), 2),
            'average' => $comparable->isEmpty() ? null : round($comparable->avg('cost'), 2),
            'rows' => $rows->all(),
        ];
    }

    private function categoryKey(string $description, array $categories): ?string
    {
        $text = ' '.$this->catalogPhrase($description).' ';
        $best = null;
        $longest = 0;
        foreach ($categories as $key => $category) {
            foreach ($category['match'] as $match) {
                $term = $this->catalogPhrase($match);
                $length = Str::length($term);
                if ($length > $longest && str_contains($text, ' '.$term.' ')) {
                    $best = $key;
                    $longest = $length;
                }
            }
        }

        return $best;
    }

    private function catalogPhrase(string $value): string
    {
        return $this->normalized(preg_replace('/[^\pL\pN]+/u', ' ', $value));
    }

    private function normalized(string $value): string
    {
        return Str::lower(Str::squish($value));
    }
}
