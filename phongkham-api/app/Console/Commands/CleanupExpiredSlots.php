<?php

namespace App\Console\Commands;

use App\Services\SlotService;
use Illuminate\Console\Command;

class CleanupExpiredSlots extends Command
{
    protected $signature = 'slots:cleanup';
    protected $description = 'Giải phóng slot dang_giu hết TTL và đánh dấu slot trong đã qua giờ';

    public function handle(): int
    {
        $stats = SlotService::cleanupExpiredSlots();
        $this->info("Released locks: {$stats['released_locks']}, marked passed: {$stats['marked_passed']}");
        return self::SUCCESS;
    }
}
