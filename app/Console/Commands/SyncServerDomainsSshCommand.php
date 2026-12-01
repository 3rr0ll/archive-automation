<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Server;
use App\Models\User;
use App\Services\Prober\ServerHealthCheckService;
use App\Services\Servers\ServerWebsiteSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncServerDomainsSshCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'servers:sync-domains-ssh {--server= : Optional RunCloud server_id to sync only one server}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all domains from monitored RunCloud servers via SSH (0 RunCloud API calls).';

    public function handle(ServerWebsiteSyncService $syncService): int
    {
        $user = User::query()->where('role', 'admin')->first() ?? User::query()->first();

        if (! $user) {
            $this->error('No user found in the database to assign imported records.');

            return self::FAILURE;
        }

        $onlyServerId = $this->option('server');
        $targetServerIds = $onlyServerId
            ? [(int) $onlyServerId]
            : array_keys(ServerHealthCheckService::MONITORED_SERVERS);

        $servers = Server::query()
            ->whereIn('server_id', $targetServerIds)
            ->get();

        if ($servers->isEmpty()) {
            $this->warn('No matching servers found in the local database.');

            return self::SUCCESS;
        }

        foreach ($servers as $server) {
            $this->line("Syncing {$server->name} ({$server->ip_address}) via SSH...");

            try {
                $result = $syncService->sync($server, $user);
                $this->info("  [OK] {$server->name}: {$result['imported']} imported, {$result['existing']} already existed.");
            } catch (Throwable $e) {
                $this->error("  [FAIL] {$server->name}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
