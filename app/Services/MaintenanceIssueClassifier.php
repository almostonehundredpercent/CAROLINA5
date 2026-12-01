<?php

namespace App\Services;

class MaintenanceIssueClassifier
{
    public function classify(string $text): ?array
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text) ?? ''));
        if ($normalized === '') {
            return null;
        }

        if (preg_match('/\b(aircon|air con|air conditioner|a\/c|ac unit|condens)\b/u', $normalized)
            && preg_match('/\b(leak|leaking|drip|dripping|water|damp|wet)\b/u', $normalized)) {
            return [
                'key' => 'air_conditioner_leak',
                'label' => 'air-conditioner water leak',
                'title' => 'Recurring air-conditioner leak',
                'cause' => 'A blocked drain line or loose condensate connection may be letting water escape.',
                'inspection' => 'Inspect the air-conditioner drain line and nearby connections in each room. Check the wall and floor for moisture.',
            ];
        }

        if (preg_match('/\b(leak|leaking|drip|dripping|water under|water near|damp|wet floor|moisture|pipe|sink|faucet|tap|toilet|shower|drain)\b/u', $normalized)) {
            return [
                'key' => 'plumbing_leak',
                'label' => 'water leak',
                'title' => 'Recurring water leak',
                'cause' => 'A sink connection, drain seal, or nearby plumbing joint may be leaking.',
                'inspection' => 'Inspect sink and toilet supply lines, drain seals, and nearby pipe joints in each room. Check cabinets, walls, and floors for moisture.',
            ];
        }

        if (preg_match('/\b(breaker|outlet|socket|switch|wiring|electrical|power trip|sparks)\b/u', $normalized)) {
            return [
                'key' => 'electrical_fault',
                'label' => 'electrical fault',
                'title' => 'Recurring electrical issue',
                'cause' => 'A loose connection or a faulty outlet, switch, or breaker may be causing the repeated issue.',
                'inspection' => 'Inspect the reported outlet, switch, and breaker connections in each room before restoring use.',
            ];
        }

        return null;
    }
}
