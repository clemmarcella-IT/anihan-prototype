<?php

if (! function_exists('role_home_path')) {
    function role_home_path(string $roleCode): string
    {
        return match ($roleCode) {
            'farmer'    => 'farmer',
            'supplier'  => 'supplier',
            'ag_worker' => 'ag-worker',
            'lgu_admin' => 'admin',
            default     => '/',
        };
    }
}

if (! function_exists('eggs_per_tray')) {
    function eggs_per_tray(): int
    {
        return 30;
    }
}

if (! function_exists('product_photo_urls')) {
    function product_photo_urls(?string $photoValue): array
    {
        if ($photoValue === null || trim($photoValue) === '') {
            return [];
        }

        $decoded = json_decode($photoValue, true);
        $photos = json_last_error() === JSON_ERROR_NONE && is_array($decoded)
            ? $decoded
            : [$photoValue];
        $urls = [];

        foreach ($photos as $photo) {
            if (! is_string($photo) || trim($photo) === '') {
                continue;
            }
            $photo = trim($photo);
            $urls[] = preg_match('#^https?://#i', $photo)
                ? $photo
                : base_url(ltrim($photo, '/'));
        }

        return array_values($urls);
    }
}

if (! function_exists('product_primary_photo')) {
    function product_primary_photo(?string $photoValue): string
    {
        return product_photo_urls($photoValue)[0]
            ?? 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80';
    }
}

if (! function_exists('calculate_order_total')) {
    /**
     * Automatically calculates total order price based on product pricing method:
     * - per_kg / per_sack (Agricultural Products): qty * unit_price
     * - per_kg_liveweight (Livestock): qty * livestock_weight_kg * unit_price
     * - per_egg (Eggs): tray quantity * tray unit_price (weight not required)
     */
    function calculate_order_total(string $pricingMethod, float $unitPrice, ?float $weightKg, int $quantity): float
    {
        $qty = max(0, $quantity);
        if ($pricingMethod === 'per_kg_liveweight') {
            $w = max(0.0, (float) ($weightKg ?? 0));
            return round($qty * $w * $unitPrice, 2);
        }
        return round($qty * $unitPrice, 2);
    }
}

if (! function_exists('calculate_per_unit_display_price')) {
    function calculate_per_unit_display_price(string $pricingMethod, float $unitPrice, ?float $weightKg): float
    {
        if ($pricingMethod === 'per_kg_liveweight') {
            return round($unitPrice * max(0.0, (float) ($weightKg ?? 0)), 2);
        }
        return round($unitPrice, 2);
    }
}

if (! function_exists('pricing_method_label')) {
    function pricing_method_label(string $pricingMethod): string
    {
        return match ($pricingMethod) {
            'per_kg'            => 'Agricultural Product (Per Kilogram)',
            'per_sack'          => 'Agricultural Product (Per Sack)',
            'per_kg_liveweight' => 'Livestock (Weight kg × Price/kg)',
            'per_egg'           => 'Eggs (Sold by 30-egg tray)',
            default             => ucfirst(str_replace('_', ' ', $pricingMethod)),
        };
    }
}

if (! function_exists('resolve_pricing_method')) {
    function resolve_pricing_method(array $priceRule): string
    {
        $method = trim((string) ($priceRule['pricing_method'] ?? ''));
        if ($method === 'per_tray') {
            return 'per_egg';
        }
        if (in_array($method, ['per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg'], true)) {
            return $method;
        }

        return match ($priceRule['product_type'] ?? '') {
            'livestock' => 'per_kg_liveweight',
            'eggs'      => 'per_egg',
            'crop'      => ($priceRule['unit_label'] ?? '') === 'sack' ? 'per_sack' : 'per_kg',
            default     => '',
        };
    }
}

if (! function_exists('order_step_labels')) {
    /**
     * Supplier Pickup Only 5-step fulfillment pipeline
     * @return list<string>
     */
    function order_step_labels(): array
    {
        return [
            'Order Placed',
            'Farmer Accepted',
            'Ready for Pickup',
            'Collected & Completed',
        ];
    }
}

if (! function_exists('format_php')) {
    function format_php(float $amount): string
    {
        $decimals = (abs($amount - round($amount)) > 0.001) ? 2 : 0;
        return '₱' . number_format($amount, $decimals);
    }
}

if (! function_exists('user_initials')) {
    function user_initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';
        foreach ($parts as $p) {
            if ($p !== '') {
                $letters .= strtoupper(substr($p, 0, 1));
            }
        }
        return substr($letters ?: 'AN', 0, 2);
    }
}

if (! function_exists('render_stars_html')) {
    function render_stars_html(float $rating): string
    {
        $full = (int) floor($rating);
        $half = ($rating - $full) >= 0.5 ? 1 : 0;
        $empty = max(0, 5 - $full - $half);
        $html = '<span class="stars">';
        for ($i = 0; $i < $full; $i++) {
            $html .= '<span class="star full">&#9733;</span>';
        }
        if ($half) {
            $html .= '<span class="star half">&#9733;</span>';
        }
        for ($i = 0; $i < $empty; $i++) {
            $html .= '<span class="star empty">&#9734;</span>';
        }
        return $html . '<span class="rating-val">' . number_format($rating, 1) . '</span></span>';
    }
}
