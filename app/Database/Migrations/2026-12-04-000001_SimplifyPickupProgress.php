<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SimplifyPickupProgress extends Migration
{
    public function up()
    {
        $this->db->table('orders')
            ->where('order_status', 'accepted')
            ->update(['current_step' => 3]);

        $this->db->table('orders')
            ->where('order_status', 'completed')
            ->update(['current_step' => 4]);
    }

    public function down()
    {
        $this->db->table('orders')
            ->where('order_status', 'accepted')
            ->update(['current_step' => 2]);

        $this->db->table('orders')
            ->where('order_status', 'completed')
            ->update(['current_step' => 5]);
    }
}
