<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_code', 'role_id', 'full_name', 'email', 'mobile_number',
        'password_hash', 'pass_code', 'avatar_url', 'barangay_id',
        'purok_street', 'status', 'is_low_tech', 'registered_by_user_id', 'notes',
    ];

    public function getFullUserById(int $userId): ?array
    {
        $row = $this->baseUserQuery()
            ->where('u.id', $userId)
            ->get()
            ->getRowArray();

        return $row ? $this->hydrateUserRow($row) : null;
    }

    public function getDeletedAccounts(): array
    {
        return array_map(
            [$this, 'hydrateUserRow'],
            $this->baseUserQuery(true)
                ->where('r.code !=', 'lgu_admin')
                ->orderBy('u.deleted_at', 'DESC')
                ->get()
                ->getResultArray()
        );
    }

    public function isSoftDeletedAccount(int $userId): bool
    {
        $row = $this->db->table('users')
            ->select('deleted_at')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        return ! $row || $row['deleted_at'] !== null;
    }

    public function softDeleteAccount(int $userId): bool
    {
        $target = $this->db->table('users u')
            ->select('r.code AS role_code')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $userId)
            ->get()
            ->getRowArray();

        if (! $target || $target['role_code'] === 'lgu_admin') {
            return false;
        }

        $this->db->table('users')
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->update(['deleted_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0;
    }

    public function restoreAccount(int $userId): bool
    {
        $target = $this->db->table('users u')
            ->select('r.code AS role_code, u.barangay_id')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $userId)
            ->where('u.deleted_at IS NOT NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $target || $target['role_code'] === 'lgu_admin') {
            return false;
        }
        if ($target['role_code'] === 'ag_worker'
            && $this->hasAgWorkerInBarangay((int) $target['barangay_id'], $userId)) {
            return false;
        }

        $this->db->table('users')
            ->where('id', $userId)
            ->where('deleted_at IS NOT NULL', null, false)
            ->update(['deleted_at' => null]);

        return $this->db->affectedRows() > 0;
    }

    public function isEmailAvailable(string $email, int $exceptUserId): bool
    {
        return $this->where('email', $email)
            ->where('id !=', $exceptUserId)
            ->countAllResults() === 0;
    }

    public function hasAgWorkerInBarangay(int $barangayId, ?int $exceptUserId = null): bool
    {
        $builder = $this->db->table('users u')
            ->join('roles r', 'r.id = u.role_id')
            ->where('r.code', 'ag_worker')
            ->where('u.barangay_id', $barangayId)
            ->where('u.deleted_at', null);

        if ($exceptUserId !== null) {
            $builder->where('u.id !=', $exceptUserId);
        }

        return $builder->countAllResults() > 0;
    }

    public function getRegisteringAgWorker(int $farmerId): ?array
    {
        $worker = $this->db->table('users farmer')
            ->select('worker.full_name, worker.mobile_number, worker.avatar_url')
            ->join('users worker', 'worker.id = farmer.registered_by_user_id')
            ->join('roles worker_role', 'worker_role.id = worker.role_id')
            ->where('farmer.id', $farmerId)
            ->where('farmer.deleted_at', null)
            ->where('worker_role.code', 'ag_worker')
            ->where('worker.deleted_at', null)
            ->get()
            ->getRowArray();

        return $worker ?: null;
    }

    public function findForLogin(string $identifier, ?string $roleCode = null): ?array
    {
        $builder = $this->baseUserQuery();
        $builder->groupStart()
            ->where('u.email', $identifier)
            ->orWhere('u.mobile_number', $identifier)
            ->orWhere('u.user_code', $identifier)
            ->groupEnd();

        if ($roleCode !== null && $roleCode !== '') {
            $builder->where('r.code', $roleCode);
        }

        $row = $builder->get()->getRowArray();
        return $row ? $this->hydrateUserRow($row) : null;
    }

    public function getAllAccounts(array $filters = []): array
    {
        $builder = $this->baseUserQuery();

        if (! empty($filters['role_code'])) {
            $builder->where('r.code', $filters['role_code']);
        }
        if (! empty($filters['status'])) {
            $builder->where('u.status', $filters['status']);
        }
        if (! empty($filters['low_tech'])) {
            $builder->where('u.is_low_tech', 1);
        }
        if (! empty($filters['registered_by_user_id'])) {
            $builder->where('u.registered_by_user_id', (int) $filters['registered_by_user_id']);
        }
        if (array_key_exists('barangay_id', $filters)) {
            $builder->where('u.barangay_id', (int) $filters['barangay_id']);
        }
        if (! empty($filters['q'])) {
            $q = trim($filters['q']);
            $builder->groupStart()
                ->like('u.full_name', $q)
                ->orLike('u.user_code', $q)
                ->orLike('u.email', $q)
                ->orLike('u.mobile_number', $q)
                ->orLike('b.name', $q)
                ->orLike('m.name', $q)
                ->orLike('u.notes', $q)
                ->groupEnd();
        }

        $rows = $builder->orderBy('u.created_at', 'DESC')->get()->getResultArray();
        return array_map([$this, 'hydrateUserRow'], $rows);
    }

    public function getRoleIdByCode(string $code): ?int
    {
        $row = $this->db->table('roles')->where('code', $code)->get()->getRowArray();
        return $row ? (int) $row['id'] : null;
    }

    public function generateUserCode(string $roleCode): string
    {
        $prefix = match ($roleCode) {
            'farmer'    => 'F',
            'supplier'  => 'S',
            'ag_worker' => 'W',
            'lgu_admin' => 'ADM',
            default     => 'U',
        };
        do {
            $code = $prefix . random_int(100, 999);
            $exists = $this->where('user_code', $code)->countAllResults() > 0;
        } while ($exists);

        return $code;
    }

    public function createUserWithProfile(array $userData, array $profileData = []): int
    {
        $this->db->transStart();

        $this->insert($userData);
        $userId = (int) $this->getInsertID();
        $roleRow = $this->db->table('roles')->where('id', $userData['role_id'])->get()->getRowArray();
        $roleCode = $roleRow['code'] ?? 'farmer';

        if ($roleCode === 'farmer') {
            $this->db->table('farmer_profiles')->insert([
                'user_id'          => $userId,
                'farm_name'        => $profileData['farm_name'] ?? ($userData['full_name'] . "'s Farmstead"),
                'rsbsa_number'     => $profileData['rsbsa_number'] ?? null,
                'pickup_landmarks' => $profileData['pickup_landmarks'] ?? $userData['purok_street'],
                'rating_avg'       => 0.00,
                'rating_count'     => 0,
            ]);
        } elseif ($roleCode === 'supplier') {
            $this->db->table('supplier_profiles')->insert([
                'user_id'       => $userId,
                'business_name' => $profileData['business_name'] ?? ($userData['full_name'] . ' Supply'),
                'stall_address' => $profileData['stall_address'] ?? $userData['purok_street'],
            ]);
        } elseif (in_array($roleCode, ['ag_worker', 'lgu_admin'], true)) {
            $brgy = (new LocationModel())->getBarangayDetails((int) $userData['barangay_id']);
            $this->db->table('worker_profiles')->insert([
                'user_id'                  => $userId,
                'office_name'              => $profileData['office_name'] ?? 'Municipal Agriculture Office',
                'assigned_municipality_id' => $brgy['municipality_id'] ?? 1,
            ]);
        }

        $this->db->transComplete();
        return $userId;
    }

    public function updateProfileDetails(int $userId, array $userFields, array $subtypeFields = []): void
    {
        $this->db->transStart();
        if (! empty($userFields)) {
            $this->update($userId, $userFields);
        }
        $user = $this->getFullUserById($userId);
        if ($user && ! empty($subtypeFields)) {
            if ($user['role_code'] === 'farmer') {
                $exists = $this->db->table('farmer_profiles')->where('user_id', $userId)->countAllResults() > 0;
                if ($exists) {
                    $this->db->table('farmer_profiles')->where('user_id', $userId)->update($subtypeFields);
                } else {
                    $this->db->table('farmer_profiles')->insert(array_merge(['user_id' => $userId], $subtypeFields));
                }
            } elseif ($user['role_code'] === 'supplier') {
                $exists = $this->db->table('supplier_profiles')->where('user_id', $userId)->countAllResults() > 0;
                if ($exists) {
                    $this->db->table('supplier_profiles')->where('user_id', $userId)->update($subtypeFields);
                } else {
                    $this->db->table('supplier_profiles')->insert(array_merge(['user_id' => $userId], $subtypeFields));
                }
            }
        }
        $this->db->transComplete();
    }

    public function updateFarmerRating(int $farmerId, int $newRating): void
    {
        $fp = $this->db->table('farmer_profiles')->where('user_id', $farmerId)->get()->getRowArray();
        $avg = (float) ($fp['rating_avg'] ?? 0);
        $cnt = (int) ($fp['rating_count'] ?? 0);
        $newCount = $cnt + 1;
        $newAvg = round((($avg * $cnt) + $newRating) / $newCount, 2);

        if ($fp) {
            $this->db->table('farmer_profiles')->where('user_id', $farmerId)->update([
                'rating_avg'   => $newAvg,
                'rating_count' => $newCount,
            ]);
        } else {
            $this->db->table('farmer_profiles')->insert([
                'user_id'      => $farmerId,
                'farm_name'    => 'Farmstead',
                'rating_avg'   => $newAvg,
                'rating_count' => $newCount,
            ]);
        }
    }

    public function getContactsForSuppliers(int $limit = 5): array
    {
        return $this->baseUserQuery()
            ->where('r.code', 'farmer')
            ->where('u.status', 'active')
            ->orderBy('fp.rating_avg', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    private function baseUserQuery(bool $deletedOnly = false)
    {
        $builder = $this->db->table('users u')
            ->select('u.*, r.code AS role_code, r.display_name AS role_name,
                      b.name AS barangay_name, m.id AS municipality_id, m.name AS municipality_name, p.name AS province_name,
                      reg.full_name AS registered_by_name,
                      fp.farm_name, fp.rsbsa_number, fp.pickup_landmarks, fp.rating_avg AS farmer_rating_avg, fp.rating_count AS farmer_rating_count,
                      sp.business_name, sp.stall_address,
                      wp.office_name')
            ->join('roles r', 'r.id = u.role_id')
            ->join('barangays b', 'b.id = u.barangay_id')
            ->join('municipalities m', 'm.id = b.municipality_id')
            ->join('provinces p', 'p.id = m.province_id')
            ->join('users reg', 'reg.id = u.registered_by_user_id', 'left')
            ->join('farmer_profiles fp', 'fp.user_id = u.id', 'left')
            ->join('supplier_profiles sp', 'sp.user_id = u.id', 'left')
            ->join('worker_profiles wp', 'wp.user_id = u.id', 'left');

        if ($deletedOnly) {
            $builder->where('u.deleted_at IS NOT NULL', null, false);
        } else {
            $builder->where('u.deleted_at', null);
        }

        return $builder;
    }

    private function hydrateUserRow(array $row): array
    {
        if (($row['role_code'] ?? '') === 'supplier') {
            $row['role_name'] = 'Customer';
            $row['full_address'] = trim((string) ($row['stall_address'] ?? ''))
                ?: trim((string) ($row['purok_street'] ?? ''));
            $row['location_short'] = $row['full_address'];
            $row['initials'] = user_initials($row['full_name'] ?? 'AN');

            return $row;
        }

        $isAgWorker = ($row['role_code'] ?? '') === 'ag_worker';
        $parts = array_filter([
            $isAgWorker ? '' : ($row['purok_street'] ?? ''),
            $row['barangay_name'] ?? '',
            $row['municipality_name'] ?? '',
            $row['province_name'] ?? '',
        ]);
        $row['full_address'] = implode(', ', $parts);
        $row['location_short'] = trim(($row['barangay_name'] ?? '') . ', ' . ($row['municipality_name'] ?? ''), ', ');
        $row['initials'] = user_initials($row['full_name'] ?? 'AN');
        return $row;
    }
}
