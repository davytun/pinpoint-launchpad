<?php

namespace App\Console\Commands;

use App\Services\RelatedPartyDisclosure;
use Illuminate\Console\Command;

class ReleaseDueWorkOrders extends Command
{
    protected $signature = 'partner:release-due-orders';

    protected $description = 'Release held related-party Work Orders whose founder response window has passed';

    public function handle(RelatedPartyDisclosure $disclosure): int
    {
        $released = $disclosure->releaseDue();

        $this->info("Released {$released} held Work Order(s).");

        return self::SUCCESS;
    }
}
