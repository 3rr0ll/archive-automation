<?php

declare(strict_types=1);

namespace App\Services\Deployment;

use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Services\Cloudflare\CloudflareWorkerService;
use App\Services\GoogleSearchConsole\GoogleSearchConsoleService;
use App\Services\Prober\ServerHealthCheckService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeploymentQueueGuardService
{
    public function __construct(
        private ServerHealthCheckService $serverHealthCheckService,
        private GoogleSearchConsoleService $searchConsoleService,
        private CloudflareWorkerService $cloudflareWorkerService,
    ) {}

    /**
     * Check whether the given deployment is blocked by a down server, full GSC account,
     * or full Cloudflare Worker routes.
     */
    public function getBlockingReason(Deployment $deployment): ?string
    {
        // 1. Check if the deployment's target server is down
        if ($deployment->server_id !== null) {
            $health = $this->serverHealthCheckService->getLatestResults();
            $downServers = $health['down_servers'] ?? [];

            foreach ($downServers as $server) {
                if ((int) ($server['server_id'] ?? 0) === (int) $deployment->server_id) {
                    $name = (string) ($server['server_name'] ?? "Server #{$deployment->server_id}");
                    $status = (string) ($server['down_status'] ?? 'down');

                    return "Queue frozen: server {$name} is currently down (HTTP {$status}). Fix the server and manually redeploy from the logs page.";
                }
            }
        }

        // 2. Check if active Google Search Console account is full
        $gscStatus = $this->searchConsoleService->getCachedPropertyLimitStatus();
        if (! empty($gscStatus['is_full'])) {
            $account = (string) ($gscStatus['account_email'] ?? $gscStatus['account_name'] ?? 'Active GSC Account');
            $count = (int) ($gscStatus['property_count'] ?? 0);
            $limit = (int) ($gscStatus['property_limit'] ?? 1000);

            return "Queue frozen: Google Search Console account ({$account}) is full ({$count}/{$limit} properties). Switch or free up an account and manually redeploy from the logs page.";
        }

        // 3. Check if Cloudflare Worker routes are full
        $cfStatus = $this->cloudflareWorkerService->getCachedWorkerRouteLimitStatus();
        if (! empty($cfStatus['is_full'])) {
            $fullZones = is_array($cfStatus['full_zones'] ?? null) ? $cfStatus['full_zones'] : [];
            $zoneSummary = collect($fullZones)
                ->map(fn (array $z): string => sprintf('%s (%d/%d)', $z['zone_name'] ?? $z['zone_id'] ?? 'zone', $z['route_count'] ?? 0, $z['route_limit'] ?? 1000))
                ->implode(', ');

            return "Queue frozen: Cloudflare Worker routes limit reached ({$zoneSummary}). Free up routes and manually redeploy from the logs page.";
        }

        return null;
    }

    /**
     * If the deployment is blocked, mark it as cancelled/frozen so it stops immediately
     * and requires manual redeploy from the logs page.
     */
    public function freezeIfBlocked(Deployment $deployment, bool $allowCompleted = false): bool
    {
        $deployment->refresh();

        if ($allowCompleted && $deployment->status === DeploymentStatus::Completed) {
            return false;
        }

        if (
            in_array($deployment->status, [DeploymentStatus::Cancelled, DeploymentStatus::Completed, DeploymentStatus::Failed], true)
            || $deployment->current_step === 'frozen'
        ) {
            return true;
        }

        $reason = $this->getBlockingReason($deployment);
        if ($reason === null) {
            return false;
        }

        $this->freezeDeployment($deployment, $reason);

        return true;
    }

    /**
     * Proactively freeze all pending/processing deployments (for a specific server, or all servers if null).
     */
    public function freezeAffectedDeployments(string $reason, ?int $serverId = null): int
    {
        $query = Deployment::query()
            ->whereIn('status', [DeploymentStatus::Pending, DeploymentStatus::Processing])
            ->where(function ($q): void {
                $q->whereNull('current_step')
                    ->orWhere('current_step', '!=', 'frozen');
            });

        if ($serverId !== null) {
            $query->where('server_id', $serverId);
        }

        $deployments = $query->get();
        $frozenCount = 0;

        foreach ($deployments as $deployment) {
            $this->freezeDeployment($deployment, $reason);
            $frozenCount++;
        }

        return $frozenCount;
    }

    private function freezeDeployment(Deployment $deployment, string $reason): void
    {
        DB::transaction(function () use ($deployment, $reason): void {
            $deployment->update([
                'status' => DeploymentStatus::Pending,
                'current_step' => 'frozen',
            ]);

            $deployment->logs()->create([
                'step_name' => 'frozen',
                'status' => 'warning',
                'message' => $reason,
            ]);
        });

        Log::warning('Deployment frozen by queue guard.', [
            'deployment_id' => $deployment->id,
            'domain' => $deployment->domain,
            'server_id' => $deployment->server_id,
            'reason' => $reason,
        ]);
    }
}
