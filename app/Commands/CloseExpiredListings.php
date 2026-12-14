<?php

namespace App\Commands;

use App\Models\ListingModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CloseExpiredListings extends BaseCommand
{
    protected $group       = 'Anihan';
    protected $name        = 'listings:close-expired';
    protected $description = 'Automatically deactivates expired or out-of-stock listings with no orders in progress.';

    public function run(array $params)
    {
        $deactivated = (new ListingModel())->closeExpiredListings();
        CLI::write("Deactivated {$deactivated} expired or out-of-stock product listing(s).", 'green');
    }
}
