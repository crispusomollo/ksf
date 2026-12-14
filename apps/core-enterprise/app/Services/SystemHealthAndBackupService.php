<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class SystemHealthAndBackupService
{
    public const DATABASES = [
        'core_enterprise_db',
        'church_db',
        'prayer_mtn_db',
        'media_db',
        'sacco_db',
        'school_db',
        'institute_db',
        'property_db',
    ];

    public function getTelemetry(): array
    {
        $pgVersion = DB::selectOne('SELECT version() as v')->v ?? 'PostgreSQL';
        preg_match('/PostgreSQL [\d.]+/', $pgVersion, $pgMatch);

        // Query sizes and active connection counts across all 8 isolated databases
        $dbStats = collect(self::DATABASES)->map(function (string $dbName) {
            $row = DB::selectOne(
                "SELECT pg_size_pretty(pg_database_size(?)) AS size,
                        pg_database_size(?) AS raw_bytes,
                        (SELECT count(*) FROM pg_stat_activity WHERE datname = ?) AS connections",
                [$dbName, $dbName, $dbName]
            );

            return [
                'name' => $dbName,
                'status' => $row ? 'online' : 'unreachable',
                'size' => $row->size ?? '0 bytes',
                'connections' => (int) ($row->connections ?? 0),
            ];
        })->all();

        // Server Disk & RAM metrics (Linux / WSL)
        $diskTotal = @disk_total_space('/') ?: 1;
        $diskFree = @disk_free_space('/') ?: 0;
        $diskUsedPct = round((($diskTotal - $diskFree) / $diskTotal) * 100, 1);

        $ramInfo = $this->getMemoryUsage();

        // Active logged-in users (from sessions table + Sanctum tokens)
        $activeSessions = DB::table('sessions')
            ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
            ->select('sessions.id', 'sessions.ip_address', 'sessions.last_activity', 'users.name', 'users.email')
            ->orderByDesc('sessions.last_activity')
            ->take(15)
            ->get()
            ->map(fn ($s) => [
                'user' => $s->name ?? 'Guest / Unauthenticated',
                'email' => $s->email ?? '-',
                'ip' => $s->ip_address,
                'last_seen' => date('Y-m-d H:i:s', $s->last_activity),
            ]);

        $backups = $this->listBackups();

        return [
            'stack' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'postgres_version' => $pgMatch[0] ?? 'PostgreSQL 19',
                'os' => php_uname('s') . ' ' . php_uname('r'),
                'queue_driver' => config('queue.default'),
                'cache_driver' => config('cache.default'),
            ],
            'server' => [
                'disk_free_gb' => round($diskFree / 1073741824, 2),
                'disk_total_gb' => round($diskTotal / 1073741824, 2),
                'disk_used_pct' => $diskUsedPct,
                'ram' => $ramInfo,
            ],
            'databases' => $dbStats,
            'active_sessions' => $activeSessions,
            'backups' => $backups,
            'latest_backup' => $backups[0] ?? null,
        ];
    }

    public function runBackup(string $targetDb): string
    {
        if (! in_array($targetDb, [...self::DATABASES, 'ALL'], true)) {
            throw new \InvalidArgumentException('Invalid database target.');
        }

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $dbsToDump = $targetDb === 'ALL' ? self::DATABASES : [$targetDb];
        $timestamp = now()->format('Ymd_His');
        $lastFile = '';

        foreach ($dbsToDump as $db) {
            $filename = "{$db}_{$timestamp}.sql";
            $fullPath = "{$backupDir}/{$filename}";

            $process = new Process([
                'pg_dump',
                '-h', config('database.connections.pgsql.host'),
                '-p', (string) config('database.connections.pgsql.port'),
                '-U', config('database.connections.pgsql.username'),
                '-F', 'p',
                '-f', $fullPath,
                $db,
            ], null, [
                'PGPASSWORD' => config('database.connections.pgsql.password'),
            ]);

            $process->setTimeout(120);
            $process->mustRun();
            $lastFile = $filename;
        }

        return $targetDb === 'ALL' ? "ALL_8_DATABASES_{$timestamp}.sql" : $lastFile;
    }

    public function listBackups(): array
    {
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            return [];
        }

        return collect(File::files($backupDir))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(20)
            ->map(fn ($file) => [
                'filename' => $file->getFilename(),
                'size_kb' => round($file->getSize() / 1024, 2),
                'created_at' => date('Y-m-d H:i:s', $file->getMTime()),
            ])
            ->values()
            ->all();
    }

    
    public function pruneOldBackups(int $retentionDays = 30): int
    {
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            return 0;
        }

        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }


    private function getMemoryUsage(): array
    {
        if (! is_readable('/proc/meminfo')) {
            return ['used_mb' => 0, 'total_mb' => 0, 'used_pct' => 0];
        }

        $meminfo = file_get_contents('/proc/meminfo');
        preg_match('/MemTotal:\s+(\d+)/', $meminfo, $totalMatch);
        preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $availMatch);

        $totalKb = (int) ($totalMatch[1] ?? 1);
        $availKb = (int) ($availMatch[1] ?? 0);
        $usedKb = max(0, $totalKb - $availKb);

        return [
            'used_mb' => round($usedKb / 1024),
            'total_mb' => round($totalKb / 1024),
            'used_pct' => round(($usedKb / $totalKb) * 100, 1),
        ];
    }
}

