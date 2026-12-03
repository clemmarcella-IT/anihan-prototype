<?php

namespace App\Models;

use CodeIgniter\Model;

class ListingModel extends Model
{
    protected $table = 'product_listings';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'farmer_id', 'barangay_price_id', 'category_id', 'barangay_id',
        'product_name', 'english_name', 'pricing_method', 'unit_label',
        'unit_price', 'livestock_weight_kg', 'total_qty', 'available_qty',
        'min_order_qty', 'max_order_qty', 'selling_start_date', 'selling_end_date',
        'pickup_address', 'photo_url', 'tag_label', 'details',
        'rating_avg', 'rating_count', 'status', 'closed_at',
    ];

    /**
     * Automatically closes any active listing whose selling_end_date has passed.
     */
    public function closeExpiredListings(): int
    {
        $today = date('Y-m-d');
        $this->db->table('product_listings')
            ->where('status', 'active')
            ->where('selling_end_date <', $today)
            ->update([
                'status'    => 'closed',
                'closed_at' => date('Y-m-d H:i:s'),
            ]);

        return (int) $this->db->affectedRows();
    }

    public function getActiveMarketplaceListings(array $filters = []): array
    {
        $this->closeExpiredListings();
        $today = date('Y-m-d');

        $builder = $this->baseListingQuery()
            ->where('pl.status', 'active')
            ->where('pl.available_qty >', 0)
            ->where('pl.selling_end_date >=', $today)
            ->where('u.status', 'active');

        if (! empty($filters['type']) && $filters['type'] !== 'all') {
            $builder->where('pc.product_type', $filters['type']);
        }
        if (! empty($filters['barangay_id'])) {
            $builder->where('pl.barangay_id', (int) $filters['barangay_id']);
        }
        if (! empty($filters['q'])) {
            $q = trim($filters['q']);
            $builder->groupStart()
                ->like('pl.product_name', $q)
                ->orLike('pl.english_name', $q)
                ->orLike('u.full_name', $q)
                ->orLike('b.name', $q)
                ->orLike('m.name', $q)
                ->orLike('pc.name', $q)
                ->groupEnd();
        }

        $sort = $filters['sort'] ?? 'default';
        if ($sort === 'price-asc') {
            $builder->orderBy('pl.unit_price', 'ASC');
        } elseif ($sort === 'price-desc') {
            $builder->orderBy('pl.unit_price', 'DESC');
        } elseif ($sort === 'rating') {
            $builder->orderBy('pl.rating_avg', 'DESC');
        } else {
            $builder->orderBy('pl.created_at', 'DESC');
        }

        return array_map([$this, 'hydrateListing'], $builder->get()->getResultArray());
    }

    public function getListingsByFarmer(int $farmerId, string $typeFilter = 'all'): array
    {
        $this->closeExpiredListings();

        $builder = $this->baseListingQuery()
            ->where('pl.farmer_id', $farmerId);

        if ($typeFilter !== 'all' && $typeFilter !== '') {
            $builder->where('pc.product_type', $typeFilter);
        }

        $rows = $builder->orderBy('pl.created_at', 'DESC')->get()->getResultArray();
        return array_map([$this, 'hydrateListing'], $rows);
    }

    public function getListingDetail(int $listingId): ?array
    {
        $this->closeExpiredListings();
        $row = $this->baseListingQuery()
            ->where('pl.id', $listingId)
            ->get()
            ->getRowArray();

        return $row ? $this->hydrateListing($row) : null;
    }

    public function getAllActiveListingsCount(): int
    {
        $this->closeExpiredListings();
        return (int) $this->db->table('product_listings')
            ->where('status', 'active')
            ->where('available_qty >', 0)
            ->where('selling_end_date >=', date('Y-m-d'))
            ->countAllResults();
    }

    /**
     * Determines Over-Supply, Low Supply, or Balanced status based on:
     * 1) All farmers' estimated harvest/selling date windows for that product, and
     * 2) Supplier buyer activity (number of suppliers & ordered volume vs. harvest supply).
     */
    public function getSupplyStatusAnalytics(string $supplyFilter = 'all'): array
    {
        $this->closeExpiredListings();
        $today = date('Y-m-d');

        $rows = $this->baseListingQuery()
            ->select("COALESCE(ord.ordered_qty, 0) AS ordered_qty, COALESCE(ord.supplier_ids, '') AS supplier_ids_csv", false)
            ->join(
                "(SELECT listing_id, SUM(quantity_ordered) AS ordered_qty, GROUP_CONCAT(DISTINCT supplier_id) AS supplier_ids FROM orders WHERE order_status IN ('pending', 'accepted', 'completed') GROUP BY listing_id) ord",
                'ord.listing_id = pl.id',
                'left',
                false
            )
            ->where('pl.status', 'active')
            ->where('pl.selling_end_date >=', $today)
            ->where('u.status', 'active')
            ->orderBy('pl.selling_end_date', 'ASC')
            ->get()
            ->getResultArray();

        $hydrated = [];
        foreach ($rows as $raw) {
            $item = $this->hydrateListing($raw);
            $baseName = strtolower(trim((string) preg_replace('/\s*\(.*?\)/', '', $item['product_name'])));
            $item['commodity_key'] = $baseName !== '' ? $baseName : strtolower(trim((string) $item['product_name']));
            $item['ordered_qty'] = (int) ($item['ordered_qty'] ?? 0);
            $supIds = array_filter(array_map('intval', explode(',', (string) ($item['supplier_ids_csv'] ?? ''))));
            $item['listing_supplier_ids'] = array_values(array_unique($supIds));
            $item['days_left'] = max(0, (int) floor((strtotime($item['selling_end_date']) - strtotime($today)) / 86400));
            $hydrated[] = $item;
        }

        $allItems = [];
        $oversupplyItems = [];
        $lowSupplyItems = [];
        $balancedItems = [];

        foreach ($hydrated as $item) {
            $farmerIds = [];
            $supplierIds = [];
            $concurrentAvail = 0;
            $concurrentTotal = 0;
            $concurrentOrdered = 0;

            foreach ($hydrated as $other) {
                $sameCommodity = $other['commodity_key'] === $item['commodity_key'];
                $datesOverlap = ($other['selling_start_date'] <= $item['selling_end_date'])
                    && ($other['selling_end_date'] >= $item['selling_start_date']);

                if ($sameCommodity && $datesOverlap) {
                    $farmerIds[(int) $other['farmer_id']] = true;
                    foreach ($other['listing_supplier_ids'] as $sid) {
                        $supplierIds[$sid] = true;
                    }
                    $concurrentAvail += (int) $other['available_qty'];
                    $concurrentTotal += (int) $other['total_qty'];
                    $concurrentOrdered += (int) $other['ordered_qty'];
                }
            }

            $concurrentFarmers = count($farmerIds);
            $concurrentSuppliers = count($supplierIds);
            $avail = (int) $item['available_qty'];
            $minOrder = (int) $item['min_order_qty'];
            $stockPct = (int) $item['stock_pct'];
            $concurrentRemainingPct = $concurrentTotal > 0 ? (int) round(($concurrentAvail / $concurrentTotal) * 100) : 0;

            if (
                ($concurrentSuppliers > $concurrentFarmers && $concurrentRemainingPct <= 40)
                || $avail <= $minOrder
                || $stockPct <= 25
                || ($concurrentOrdered > 0 && $concurrentOrdered >= $concurrentAvail)
            ) {
                $status = 'low_supply';
                $reason = "{$concurrentSuppliers} supplier(s) buying vs. {$concurrentFarmers} farmer(s) harvesting ({$item['selling_start_date']} to {$item['selling_end_date']}) — low stock ({$concurrentAvail} {$item['unit_label']} left, {$concurrentRemainingPct}%)";
            } elseif (
                ($concurrentSuppliers === 0 && $concurrentRemainingPct >= 50)
                || ($concurrentFarmers >= 2 && $concurrentFarmers > $concurrentSuppliers && $concurrentAvail > ($concurrentOrdered * 1.5))
                || ($concurrentFarmers >= 3 && $concurrentRemainingPct >= 50)
            ) {
                $status = 'oversupply';
                $reason = $concurrentSuppliers === 0
                    ? "{$concurrentFarmers} farmer(s) harvesting ({$item['selling_start_date']} to {$item['selling_end_date']}) with 0 supplier buyers yet — {$concurrentAvail} {$item['unit_label']} unsold"
                    : "{$concurrentFarmers} farmers harvesting in overlapping dates vs. only {$concurrentSuppliers} supplier(s) buying — {$concurrentAvail} {$item['unit_label']} unsold";
            } else {
                $status = 'balanced';
                $reason = "{$concurrentFarmers} farmer(s) harvesting vs. {$concurrentSuppliers} supplier(s) buying ({$item['selling_start_date']} to {$item['selling_end_date']}) — balanced supply & buyers";
            }

            $item['concurrent_farmers'] = $concurrentFarmers;
            $item['concurrent_suppliers'] = $concurrentSuppliers;
            $item['concurrent_available_qty'] = $concurrentAvail;
            $item['concurrent_ordered_qty'] = $concurrentOrdered;
            $item['supply_status'] = $status;
            $item['supply_reason'] = $reason;

            $allItems[] = $item;
            if ($status === 'oversupply') {
                $oversupplyItems[] = $item;
            } elseif ($status === 'low_supply') {
                $lowSupplyItems[] = $item;
            } else {
                $balancedItems[] = $item;
            }
        }

        usort($allItems, static function (array $a, array $b): int {
            $rank = ['oversupply' => 0, 'low_supply' => 1, 'balanced' => 2];
            $cmp = ($rank[$a['supply_status']] ?? 9) <=> ($rank[$b['supply_status']] ?? 9);
            return $cmp !== 0 ? $cmp : ($b['concurrent_farmers'] <=> $a['concurrent_farmers']);
        });

        $filteredItems = match ($supplyFilter) {
            'oversupply' => $oversupplyItems,
            'low_supply' => $lowSupplyItems,
            'balanced'   => $balancedItems,
            default      => $allItems,
        };

        $commoditySummary = [];
        foreach ($allItems as $ci) {
            $key = $ci['commodity_key'];
            if (! isset($commoditySummary[$key])) {
                $commoditySummary[$key] = [
                    'label'     => ucwords($key),
                    'farmers'   => [],
                    'suppliers' => [],
                    'available' => 0,
                    'ordered'   => 0,
                ];
            }
            $commoditySummary[$key]['farmers'][(int) $ci['farmer_id']] = true;
            foreach ($ci['listing_supplier_ids'] as $sid) {
                $commoditySummary[$key]['suppliers'][$sid] = true;
            }
            $commoditySummary[$key]['available'] += (int) $ci['available_qty'];
            $commoditySummary[$key]['ordered'] += (int) $ci['ordered_qty'];
        }

        $chartLabels = [];
        $chartFarmers = [];
        $chartSuppliers = [];
        $chartAvail = [];
        $chartOrdered = [];
        foreach (array_slice(array_values($commoditySummary), 0, 9) as $cs) {
            $chartLabels[] = $cs['label'];
            $chartFarmers[] = count($cs['farmers']);
            $chartSuppliers[] = count($cs['suppliers']);
            $chartAvail[] = $cs['available'];
            $chartOrdered[] = $cs['ordered'];
        }

        return [
            'allItems'        => $allItems,
            'items'           => $filteredItems,
            'oversupplyItems' => $oversupplyItems,
            'lowSupplyItems'  => $lowSupplyItems,
            'balancedItems'   => $balancedItems,
            'counts'          => [
                'all'        => count($allItems),
                'oversupply' => count($oversupplyItems),
                'low_supply' => count($lowSupplyItems),
                'balanced'   => count($balancedItems),
            ],
            'chartData' => [
                'labels'      => $chartLabels,
                'farmers'     => $chartFarmers,
                'suppliers'   => $chartSuppliers,
                'available'   => $chartAvail,
                'ordered'     => $chartOrdered,
                'statusSplit' => [count($oversupplyItems), count($lowSupplyItems), count($balancedItems)],
            ],
        ];
    }

    public function updateProductRating(int $listingId, int $newRating): void
    {
        $row = $this->find($listingId);
        if (! $row) {
            return;
        }
        $avg = (float) ($row['rating_avg'] ?? 0);
        $cnt = (int) ($row['rating_count'] ?? 0);
        $newCount = $cnt + 1;
        $newAvg = round((($avg * $cnt) + $newRating) / $newCount, 2);

        $this->update($listingId, [
            'rating_avg'   => $newAvg,
            'rating_count' => $newCount,
        ]);
    }

    private function baseListingQuery()
    {
        return $this->db->table('product_listings pl')
            ->select('pl.*, pc.product_type, pc.name AS category_name,
                      u.full_name AS farmer_name, u.mobile_number AS farmer_phone, u.user_code AS farmer_code,
                      fp.farm_name, fp.rating_avg AS farmer_rating_avg, fp.rating_count AS farmer_rating_count,
                      b.name AS barangay_name, m.name AS municipality_name, p.name AS province_name')
            ->join('product_categories pc', 'pc.id = pl.category_id')
            ->join('users u', 'u.id = pl.farmer_id')
            ->join('farmer_profiles fp', 'fp.user_id = u.id', 'left')
            ->join('barangays b', 'b.id = pl.barangay_id')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('provinces p', 'p.id = m.province_id');
    }

    private function hydrateListing(array $row): array
    {
        $row['photo_urls'] = product_photo_urls($row['photo_url'] ?? null);
        $row['photo_url'] = product_primary_photo($row['photo_url'] ?? null);
        $row['farmer_initials'] = user_initials($row['farmer_name'] ?? 'FM');
        $row['location_display'] = implode(', ', array_filter([
            $row['barangay_name'] ?? '',
            $row['municipality_name'] ?? '',
            $row['province_name'] ?? '',
        ]));
        $row['display_unit_price'] = calculate_per_unit_display_price(
            $row['pricing_method'],
            (float) $row['unit_price'],
            isset($row['livestock_weight_kg']) ? (float) $row['livestock_weight_kg'] : null
        );
        $row['stock_pct'] = $row['total_qty'] > 0
            ? (int) round(($row['available_qty'] / $row['total_qty']) * 100)
            : 0;
        return $row;
    }
}
