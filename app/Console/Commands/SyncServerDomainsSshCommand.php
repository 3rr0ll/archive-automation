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
    protected $signature = 'servers:sync-domains-ssh
                            {--server= : RunCloud server ID to sync only one server}
                            {--link-runcloud : Match app IDs using the RunCloud web app listing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync domains from monitored RunCloud servers via SSH.';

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

        $linkRunCloud = (bool) $this->option('link-runcloud');
        $failed = false;

        foreach ($servers as $server) {
            $this->line("Syncing {$server->name} ({$server->ip_address}) via SSH...");

            try {
                $result = $syncService->sync($server, $user, $linkRunCloud);
                $this->info("  [OK] {$server->name}: {$result['imported']} imported, {$result['existing']} already existed.");
                if ($linkRunCloud) {
                    $this->line("  {$result['linked']} RunCloud web app IDs linked.");
                }
            } catch (Throwable $e) {
                $failed = true;
                $this->error("  [FAIL] {$server->name}: {$e->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
