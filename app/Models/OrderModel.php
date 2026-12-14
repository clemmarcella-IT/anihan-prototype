<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'order_code', 'listing_id', 'supplier_id', 'quantity_ordered',
        'unit_price_snapshot', 'weight_kg_snapshot', 'total_amount',
        'preferred_pickup_date', 'pickup_notes', 'fulfillment_method',
        'order_status', 'current_step', 'farmer_decision_note',
        'decided_at', 'completed_at',
    ];

    public function generateOrderCode(): string
    {
        do {
            $code = 'ANH-' . random_int(1000, 9999);
            $exists = $this->where('order_code', $code)->countAllResults() > 0;
        } while ($exists);

        return $code;
    }

    public function getOrdersForSupplier(int $supplierId, string $statusFilter = 'all'): array
    {
        $builder = $this->baseOrderQuery()->where('o.supplier_id', $supplierId);
        $this->applyStatusFilter($builder, $statusFilter);
        $builder->orderBy("CASE WHEN o.order_status = 'rejected' THEN 1 ELSE 0 END", 'ASC', false);
        return $this->hydrateOrderRows($builder->orderBy('o.created_at', 'DESC')->get()->getResultArray());
    }

    public function getOrdersForFarmer(int $farmerId, string $statusFilter = 'all'): array
    {
        $builder = $this->baseOrderQuery()->where('pl.farmer_id', $farmerId);
        $this->applyStatusFilter($builder, $statusFilter);
        $builder->orderBy("CASE WHEN o.order_status = 'rejected' THEN 1 ELSE 0 END", 'ASC', false);
        return $this->hydrateOrderRows($builder->orderBy('o.created_at', 'DESC')->get()->getResultArray());
    }

    public function getOrdersForBarangay(int $barangayId, string $statusFilter = 'all', string $q = ''): array
    {
        $builder = $this->baseOrderQuery()
            ->where('f.barangay_id', $barangayId)
            ->where('f.is_low_tech', 1);

        $this->applyStatusFilter($builder, $statusFilter);
        $this->applySearch($builder, $q);
        $builder->orderBy("CASE WHEN o.order_status = 'rejected' THEN 1 ELSE 0 END", 'ASC', false);
        return $this->hydrateOrderRows($builder->orderBy('o.created_at', 'DESC')->get()->getResultArray());
    }

    public function getPendingOrderCountsForFarmers(array $farmerIds): array
    {
        $farmerIds = array_values(array_unique(array_filter(array_map('intval', $farmerIds), static fn ($id) => $id > 0)));
        if ($farmerIds === []) {
            return [];
        }

        $counts = array_fill_keys($farmerIds, 0);
        $rows = $this->db->table('orders o')
            ->select('pl.farmer_id, COUNT(*) AS pending_order_count', false)
            ->join('product_listings pl', 'pl.id = o.listing_id')
            ->whereIn('pl.farmer_id', $farmerIds)
            ->where('o.order_status', 'pending')
            ->groupBy('pl.farmer_id')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $counts[(int) $row['farmer_id']] = (int) $row['pending_order_count'];
        }

        return $counts;
    }

    public function getInProgressOrderCountForListing(int $listingId): int
    {
        return (int) $this->db->table('orders')
            ->where('listing_id', $listingId)
            ->whereIn('order_status', ['pending', 'accepted'])
            ->countAllResults();
    }

    public function getAllMunicipalOrders(string $statusFilter = 'all', string $q = '', ?int $barangayId = null): array
    {
        $builder = $this->baseOrderQuery();
        if ($barangayId !== null) {
            $builder->where('pl.barangay_id', $barangayId);
        }
        $this->applyStatusFilter($builder, $statusFilter);
        $this->applySearch($builder, $q);
        $builder->orderBy("CASE WHEN o.order_status = 'rejected' THEN 1 ELSE 0 END", 'ASC', false);
        return $this->hydrateOrderRows($builder->orderBy('o.created_at', 'DESC')->get()->getResultArray());
    }

    public function getOrderWithDetails(int $orderId): ?array
    {
        $row = $this->baseOrderQuery()->where('o.id', $orderId)->get()->getRowArray();
        return $row ? $this->hydrateOrderRows([$row])[0] : null;
    }

    public function getOrderMessages(int $orderId): array
    {
        return $this->db->table('order_messages om')
            ->select('om.*, u.full_name AS sender_name, u.mobile_number AS sender_phone, r.code AS sender_role')
            ->join('users u', 'u.id = om.sender_id')
            ->join('roles r', 'r.id = u.role_id')
            ->where('om.order_id', $orderId)
            ->orderBy('om.created_at', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function addMessage(int $orderId, int $senderId, string $message): void
    {
        $this->db->table('order_messages')->insert([
            'order_id'   => $orderId,
            'sender_id'  => $senderId,
            'message'    => trim($message),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getReviewsForListing(int $listingId, int $limit = 3): array
    {
        return $this->db->table('order_ratings r')
            ->select('r.product_rating AS rating, r.product_comment AS comment, r.created_at, s.full_name AS supplier_name')
            ->join('users s', 's.id = r.supplier_id')
            ->where('r.listing_id', $listingId)
            ->orderBy('r.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function getReviewsForFarmer(int $farmerId, int $limit = 5): array
    {
        return $this->db->table('order_ratings r')
            ->select('r.farmer_rating, r.product_rating, r.farmer_comment, r.product_comment, r.created_at, s.full_name AS supplier_name, pl.product_name')
            ->join('users s', 's.id = r.supplier_id')
            ->join('product_listings pl', 'pl.id = r.listing_id')
            ->where('r.farmer_id', $farmerId)
            ->orderBy('r.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    private function baseOrderQuery()
    {
        return $this->db->table('orders o')
            ->select('o.*,
                      pl.product_name, pl.english_name, pl.pricing_method, pl.unit_label, pl.photo_url, pl.pickup_address, pl.farmer_id,
                      pc.product_type,
                      f.full_name AS farmer_name, f.mobile_number AS farmer_phone, f.user_code AS farmer_code,
                      s.full_name AS supplier_name, s.mobile_number AS supplier_phone, s.user_code AS supplier_code,
                      sp.business_name AS supplier_business,
                      b.name AS barangay_name, m.name AS municipality_name,
                      rt.id AS rating_id, rt.product_rating, rt.farmer_rating, rt.product_comment, rt.farmer_comment')
            ->join('product_listings pl', 'pl.id = o.listing_id')
            ->join('product_categories pc', 'pc.id = pl.category_id')
            ->join('users f', 'f.id = pl.farmer_id')
            ->join('users s', 's.id = o.supplier_id')
            ->join('supplier_profiles sp', 'sp.user_id = s.id', 'left')
            ->join('barangays b', 'b.id = pl.barangay_id')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('order_ratings rt', 'rt.order_id = o.id', 'left');
    }

    private function hydrateOrderRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['photo_urls'] = product_photo_urls($row['photo_url'] ?? null);
            $row['photo_url'] = product_primary_photo($row['photo_url'] ?? null);
        }
        unset($row);

        return $rows;
    }

    private function applyStatusFilter($builder, string $statusFilter): void
    {
        if ($statusFilter === 'pending') {
            $builder->where('o.order_status', 'pending');
        } elseif ($statusFilter === 'accepted') {
            $builder->where('o.order_status', 'accepted');
        } elseif ($statusFilter === 'active') {
            $builder->whereIn('o.order_status', ['pending', 'accepted']);
        } elseif ($statusFilter === 'completed') {
            $builder->where('o.order_status', 'completed');
        } elseif ($statusFilter === 'rejected') {
            $builder->where('o.order_status', 'rejected');
        } elseif ($statusFilter === 'cancelled') {
            $builder->where('o.order_status', 'cancelled');
        }
    }

    private function applySearch($builder, string $q): void
    {
        $q = trim($q);
        if ($q === '') {
            return;
        }
        $builder->groupStart()
            ->like('o.order_code', $q)
            ->orLike('pl.product_name', $q)
            ->orLike('f.full_name', $q)
            ->orLike('s.full_name', $q)
            ->orLike('b.name', $q)
            ->groupEnd();
    }
}
