<?php

namespace App\Commands;

use App\Models\ListingModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CloseExpiredListings extends BaseCommand
{
    protected $group       = 'Anihan';
    protected $name        = 'listings:close-expired';
    protected $description = 'Automatically closes product listings whose selling_end_date has passed.';

    public function run(array $params)
    {
        $closed = (new ListingModel())->closeExpiredListings();
        CLI::write("Closed {$closed} expired product listing(s).", 'green');
    }
}
