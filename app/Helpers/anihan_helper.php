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

if (! function_exists('calculate_order_total')) {
    /**
     * Automatically calculates total order price based on product pricing method:
     * - per_kg / per_sack (Agricultural Products): qty * unit_price
     * - per_kg_liveweight (Livestock): qty * livestock_weight_kg * unit_price
     * - per_egg (Eggs): qty * unit_price (weight not required)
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
            'per_egg'           => 'Eggs (Per Egg — No Weight Required)',
            default             => ucfirst(str_replace('_', ' ', $pricingMethod)),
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
            'Harvested / Prepped',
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
