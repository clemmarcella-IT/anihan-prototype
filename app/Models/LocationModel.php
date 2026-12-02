<?php

namespace App\Models;

use CodeIgniter\Model;

class LocationModel extends Model
{
    protected $table = 'barangays';
    protected $primaryKey = 'id';
    protected $allowedFields = ['municipality_id', 'name'];

    public function getAllBarangaysWithHierarchy(): array
    {
        return $this->db->table('barangays b')
            ->select('b.id, b.name AS barangay_name, m.id AS municipality_id, m.name AS municipality_name, p.id AS province_id, p.name AS province_name')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('provinces p', 'p.id = m.province_id')
            ->where('m.name', 'Isulan')
            ->where('p.name', 'Sultan Kudarat')
            ->orderBy('b.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getBarangayDetails(int $barangayId): ?array
    {
        $row = $this->db->table('barangays b')
            ->select('b.id, b.name AS barangay_name, m.id AS municipality_id, m.name AS municipality_name, p.id AS province_id, p.name AS province_name')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('provinces p', 'p.id = m.province_id')
            ->where('b.id', $barangayId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Strictly resolves a barangay within Isulan, Sultan Kudarat (the 17 official barangays).
     */
    public function findOrCreateBarangay(string $barangayName, string $municipalityName = 'Isulan', string $provinceName = 'Sultan Kudarat'): int
    {
        $all = $this->getAllBarangaysWithHierarchy();
        $clean = strtolower(trim((string) preg_replace('/^brgy\.?\s+/i', '', $barangayName)));

        foreach ($all as $b) {
            if (strtolower($b['barangay_name']) === $clean || strtolower($b['barangay_name']) === strtolower(trim($barangayName))) {
                return (int) $b['id'];
            }
        }

        // Default to Kalawag III (Poblacion) or first Isulan barangay if unmatched
        foreach ($all as $b) {
            if (stripos($b['barangay_name'], 'Kalawag III') !== false) {
                return (int) $b['id'];
            }
        }

        return ! empty($all) ? (int) $all[0]['id'] : 1;
    }
}
