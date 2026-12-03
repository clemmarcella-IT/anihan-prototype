<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConvertEggListingsToTrays extends Migration
{
    private const EGGS_PER_TRAY = 30;
    private const TRACKING_TABLE = 'egg_tray_listing_migration';

    public function up()
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS ' . self::TRACKING_TABLE . ' (
                listing_id INT UNSIGNED NOT NULL PRIMARY KEY
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $listings = $this->db->table('product_listings')
            ->where('pricing_method', 'per_egg')
            ->where('unit_label', 'egg')
            ->get()
            ->getResultArray();

        foreach ($listings as $listing) {
            $listingId = (int) $listing['id'];
            if ($this->db->table(self::TRACKING_TABLE)->where('listing_id', $listingId)->countAllResults() > 0) {
                continue;
            }
            $convertible = true;
            foreach (['total_qty', 'available_qty', 'min_order_qty', 'max_order_qty'] as $field) {
                if ((int) $listing[$field] % self::EGGS_PER_TRAY !== 0) {
                    $convertible = false;
                    break;
                }
            }

            $orders = $this->db->table('orders')
                ->select('quantity_ordered')
                ->where('listing_id', $listingId)
                ->get()
                ->getResultArray();
            foreach ($orders as $order) {
                if ((int) $order['quantity_ordered'] % self::EGGS_PER_TRAY !== 0) {
                    $convertible = false;
                    break;
                }
            }

            if (! $convertible) {
                log_message('warning', "Egg listing {$listingId} was not converted because its stock or order quantities are not whole trays.");
                continue;
            }

            $this->db->transBegin();
            $this->db->table(self::TRACKING_TABLE)->insert(['listing_id' => $listingId]);
            $this->db->table('orders')
                ->set('quantity_ordered', 'quantity_ordered / ' . self::EGGS_PER_TRAY, false)
                ->set('unit_price_snapshot', 'unit_price_snapshot * ' . self::EGGS_PER_TRAY, false)
                ->where('listing_id', $listingId)
                ->update();

            $this->db->table('product_listings')
                ->set('unit_label', 'tray')
                ->set('unit_price', 'unit_price * ' . self::EGGS_PER_TRAY, false)
                ->set('total_qty', 'total_qty / ' . self::EGGS_PER_TRAY, false)
                ->set('available_qty', 'available_qty / ' . self::EGGS_PER_TRAY, false)
                ->set('min_order_qty', 'min_order_qty / ' . self::EGGS_PER_TRAY, false)
                ->set('max_order_qty', 'max_order_qty / ' . self::EGGS_PER_TRAY, false)
                ->where('id', $listingId)
                ->update();
            if (! $this->db->transComplete()) {
                throw new \RuntimeException("Could not convert egg listing {$listingId} to tray quantities.");
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists(self::TRACKING_TABLE)) {
            return;
        }

        $listingIds = $this->db->table(self::TRACKING_TABLE)
            ->select('listing_id')
            ->get()
            ->getResultArray();

        foreach ($listingIds as $row) {
            $listingId = (int) $row['listing_id'];
            $this->db->table('orders')
                ->set('quantity_ordered', 'quantity_ordered * ' . self::EGGS_PER_TRAY, false)
                ->set('unit_price_snapshot', 'unit_price_snapshot / ' . self::EGGS_PER_TRAY, false)
                ->where('listing_id', $listingId)
                ->update();
            $this->db->table('product_listings')
                ->set('unit_label', 'egg')
                ->set('unit_price', 'unit_price / ' . self::EGGS_PER_TRAY, false)
                ->set('total_qty', 'total_qty * ' . self::EGGS_PER_TRAY, false)
                ->set('available_qty', 'available_qty * ' . self::EGGS_PER_TRAY, false)
                ->set('min_order_qty', 'min_order_qty * ' . self::EGGS_PER_TRAY, false)
                ->set('max_order_qty', 'max_order_qty * ' . self::EGGS_PER_TRAY, false)
                ->where('id', $listingId)
                ->update();
        }

        $this->db->query('DROP TABLE ' . self::TRACKING_TABLE);
    }
}
