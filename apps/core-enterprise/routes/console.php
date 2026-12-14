<?php

use App\Services\AuditService;
use App\Services\SystemHealthAndBackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('enterprise:backup-all {--retention=30}', function (SystemHealthAndBackupService $backupService) {
    $this->info('Starting full 8-database PostgreSQL backup...');

    try {
        $summaryFile = $backupService->runBackup('ALL');
        $pruned = $backupService->pruneOldBackups((int) $this->option('retention'));

        AuditService::log('system.auto_backup_completed', null, null, null, [
            'target' => 'ALL',
            'latest_snapshot' => $summaryFile,
            'pruned_old_files' => $pruned,
        ]);

        $this->info("Backup completed: {$summaryFile} (Pruned {$pruned} expired snapshots).");
    } catch (\Throwable $e) {
        Log::error('Automated enterprise backup failed: ' . $e->getMessage());

        AuditService::log('system.auto_backup_failed', null, null, null, [
            'error' => $e->getMessage(),
        ]);

        $this->error('Backup failed: ' . $e->getMessage());
        return 1;
    }

    return 0;
})->purpose('Run automated pg_dump across all 8 isolated PostgreSQL databases and prune old backups');

Schedule::command('enterprise:backup-all --retention=30')
    ->dailyAt('02:00')
    ->timezone('Africa/Nairobi')
    ->withoutOverlapping()
    ->runInBackground();
