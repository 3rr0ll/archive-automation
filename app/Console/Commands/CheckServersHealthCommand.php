<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Prober\ServerHealthCheckService;
use Illuminate\Console\Command;

class CheckServersHealthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'servers:check-health';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pick 1 random domain per monitored server, verify nameserver match, and check HTTP status for 521/522/523.';

    public function handle(ServerHealthCheckService $healthCheckService): int
    {
        $this->info('Running server health checks...');

        $results = $healthCheckService->checkAllServers();

        foreach ($results['servers'] as $server) {
            $label = "{$server['server_name']} ({$server['server_id']})";

            if ($server['is_down']) {
                $this->error("[DOWN] {$label}: {$server['message']}");
            } else {
                $this->line("[OK] {$label}: {$server['message']}");
            }
        }

        return self::SUCCESS;
    }
}
