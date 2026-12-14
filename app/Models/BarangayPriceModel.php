<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangayPriceModel extends Model
{
    protected $table = 'barangay_product_prices';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'barangay_id', 'category_id', 'product_name', 'english_name',
        'pricing_method', 'unit_label', 'unit_price', 'default_weight_kg',
        'set_by_worker_id', 'effective_date', 'is_active',
    ];

    public function getCategories(): array
    {
        return $this->db->table('product_categories')
            ->orderBy('product_type', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getPricingTypeCategories(): array
    {
        $categories = $this->getCategories();
        $categoriesByType = [];

        foreach (['livestock', 'crop', 'eggs'] as $productType) {
            foreach ($categories as $category) {
                if ($category['product_type'] === $productType
                    && $category['name'] === ucfirst($productType)) {
                    $categoriesByType[$productType] = $category;
                    break;
                }
            }
        }

        return array_values($categoriesByType);
    }

    public function findCategory(int $categoryId): ?array
    {
        $category = $this->db->table('product_categories')
            ->where('id', $categoryId)
            ->get()
            ->getRowArray();

        return $category ?: null;
    }

    public function getPricesWithDetails(?int $barangayId = null, ?string $productType = null, ?string $search = null): array
    {
        $builder = $this->db->table('barangay_product_prices bpp')
            ->select('bpp.*, b.name AS barangay_name, m.name AS municipality_name, p.name AS province_name,
                      pc.product_type, pc.name AS category_name, w.full_name AS worker_name')
            ->join('barangays b', 'b.id = bpp.barangay_id')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('provinces p', 'p.id = m.province_id')
            ->join('product_categories pc', 'pc.id = bpp.category_id')
            ->join('users w', 'w.id = bpp.set_by_worker_id');

        if ($barangayId !== null && $barangayId > 0) {
            $builder->where('bpp.barangay_id', $barangayId);
        }
        if ($productType !== null && $productType !== '' && $productType !== 'all') {
            $builder->where('pc.product_type', $productType);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('bpp.product_name', $search)
                ->orLike('bpp.english_name', $search)
                ->orLike('pc.name', $search)
                ->orLike('pc.product_type', $search)
                ->orLike('bpp.pricing_method', $search)
                ->orLike('bpp.effective_date', $search)
                ->groupEnd();
        }

        return $builder->orderBy('b.name', 'ASC')
            ->orderBy('pc.product_type', 'ASC')
            ->orderBy('bpp.product_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getActivePricesForBarangay(int $barangayId): array
    {
        return $this->db->table('barangay_product_prices bpp')
            ->select('bpp.*, pc.product_type, pc.name AS category_name, b.name AS barangay_name, m.name AS municipality_name')
            ->join('product_categories pc', 'pc.id = bpp.category_id')
            ->join('barangays b', 'b.id = bpp.barangay_id')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->where('bpp.barangay_id', $barangayId)
            ->where('bpp.is_active', 1)
            ->orderBy('pc.product_type', 'ASC')
            ->orderBy('bpp.product_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findPriceWithCategory(int $priceId): ?array
    {
        $row = $this->db->table('barangay_product_prices bpp')
            ->select('bpp.*, pc.product_type, pc.name AS category_name, b.name AS barangay_name')
            ->join('product_categories pc', 'pc.id = bpp.category_id')
            ->join('barangays b', 'b.id = bpp.barangay_id')
            ->where('bpp.id', $priceId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}
