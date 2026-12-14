<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class GenericPricingCategories extends Seeder
{
    public function run()
    {
        $categories = [
            [
                'product_type' => 'livestock',
                'name' => 'Livestock',
                'default_pricing_method' => 'per_kg_liveweight',
            ],
            [
                'product_type' => 'crop',
                'name' => 'Crop',
                'default_pricing_method' => 'per_kg',
            ],
        ];

        foreach ($categories as $category) {
            $exists = $this->db->table('product_categories')
                ->where('product_type', $category['product_type'])
                ->where('name', $category['name'])
                ->countAllResults() > 0;

            if (! $exists) {
                $this->db->table('product_categories')->insert($category);
            }
        }
    }
}
