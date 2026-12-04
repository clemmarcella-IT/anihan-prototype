<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSoftDeletesToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('deleted_at', 'users')) {
            $this->db->query('ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER status');
        }

        $index = $this->db->query(
            'SHOW INDEX FROM users WHERE Key_name = ?',
            ['idx_users_deleted_at']
        )->getRowArray();
        if (! $index) {
            $this->db->query('CREATE INDEX idx_users_deleted_at ON users (deleted_at)');
        }
    }

    public function down()
    {
        $index = $this->db->query(
            'SHOW INDEX FROM users WHERE Key_name = ?',
            ['idx_users_deleted_at']
        )->getRowArray();
        if ($index) {
            $this->db->query('DROP INDEX idx_users_deleted_at ON users');
        }
        if ($this->db->fieldExists('deleted_at', 'users')) {
            $this->db->query('ALTER TABLE users DROP COLUMN deleted_at');
        }
    }
}
