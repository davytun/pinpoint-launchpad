<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class CloseReportReviewWindows extends Command
{
    protected $signature = 'reports:close-review-windows';

    protected $description = 'Finalise reports whose founder review window has closed and have no open corrections';

    public function handle(ReportService $reports): int
    {
        $this->info("Finalised {$reports->closeDueWindows()} report(s).");

        return self::SUCCESS;
    }
}
