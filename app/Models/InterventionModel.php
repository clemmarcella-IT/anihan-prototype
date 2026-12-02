<?php

namespace App\Models;

use CodeIgniter\Model;

class InterventionModel extends Model
{
    protected $table = 'lgu_interventions';
    protected $primaryKey = 'id';
    protected $allowedFields = ['admin_id', 'barangay_id', 'commodity_name', 'alert_type', 'action_type', 'notes', 'created_at'];

    public function getRecent(int $limit = 10): array
    {
        return $this->db->table('lgu_interventions li')
            ->select('li.*, u.full_name AS admin_name, b.name AS barangay_name')
            ->join('users u', 'u.id = li.admin_id')
            ->join('barangays b', 'b.id = li.barangay_id', 'left')
            ->orderBy('li.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
