<?php

declare(strict_types=1);

namespace App\Services\Prober;

use App\Enums\DeploymentStatus;
use App\Models\Deployment;
use App\Models\Server;
use Illuminate\Support\Facades\Cache;

class ServerHealthCheckService
{
    public const CACHE_KEY = 'server_health_check_results';

    /**
     * Cloudflare origin-down HTTP status codes that indicate the server is unreachable/down.
     *
     * @var array<int, int>
     */
    public const DOWN_STATUS_CODES = [521, 522, 523];

    /**
     * Monitored servers: runcloud server_id => display name.
     *
     * @var array<int, string>
     */
    public const MONITORED_SERVERS = [
        323570 => 'PBNLogin',
        323603 => 'PBNLogin2',
        345818 => 'PBNLogin3',
        325198 => 'Recovery',
        344845 => 'DEV SERVER',
    ];

    public function __construct(
        protected NameserverProbeService $nameserverProbeService,
        protected HttpStatusProbeService $httpStatusProbeService
    ) {}

    /**
     * Run health checks across all monitored servers by picking 1 random domain per server,
     * verifying its nameserver matches a configured pair, and probing its HTTP status.
     *
     * @return array{
     *     checked_at: string,
     *     has_down_servers: bool,
     *     down_servers: array<int, array<string, mixed>>,
     *     servers: array<int, array<string, mixed>>
     * }
     */
    public function checkAllServers(): array
    {
        $serverResults = [];
        $downServers = [];
        $checkedAt = now()->toIso8601String();

        foreach (self::MONITORED_SERVERS as $serverId => $defaultName) {
            $result = $this->checkServer($serverId, $defaultName, $checkedAt);
            $serverResults[] = $result;

            if ($result['is_down'] === true) {
                $downServers[] = $result;
            }
        }

        $payload = [
            'checked_at' => $checkedAt,
            'has_down_servers' => ! empty($downServers),
            'down_servers' => $downServers,
            'servers' => $serverResults,
        ];

        Cache::forever(self::CACHE_KEY, $payload);

        if (! empty($downServers)) {
            $guard = app(\App\Services\Deployment\DeploymentQueueGuardService::class);
            foreach ($downServers as $downServer) {
                $downServerId = (int) ($downServer['server_id'] ?? 0);
                $downServerName = (string) ($downServer['server_name'] ?? "Server #{$downServerId}");
                $downStatus = (string) ($downServer['down_status'] ?? 'down');
                $guard->freezeAffectedDeployments(
                    "Queue frozen: server {$downServerName} is currently down (HTTP {$downStatus}). Fix the server and manually redeploy from the logs page.",
                    $downServerId,
                );
            }
        }

        return $payload;
    }

    /**
     * Check a single server by picking random domains from the database until one matches
     * a configured nameserver pair, then probing its HTTP status.
     *
     * @param int $serverId
     * @param string $defaultName
     * @param string $checkedAt
     * @return array<string, mixed>
     */
    public function checkServer(int $serverId, string $defaultName, string $checkedAt): array
    {
        $server = Server::query()->where('server_id', $serverId)->first();
        $serverName = $server?->name ?: $defaultName;

        $domains = Deployment::query()
            ->where('server_id', $serverId)
            ->where('status', DeploymentStatus::Completed)
            ->where(function ($query): void {
                $query->whereNull('deployment_type')
                    ->orWhere('deployment_type', '!=', 'redirect');
            })
            ->where(function ($query): void {
                $query->whereNull('archive_source')
                    ->orWhere('archive_source', '!=', 'redirect');
            })
            ->whereNotNull('domain')
            ->where('domain', '!=', '')
            ->select('domain')
            ->distinct()
            ->inRandomOrder()
            ->pluck('domain')
            ->all();

        if (empty($domains)) {
            return [
                'server_id' => $serverId,
                'server_name' => $serverName,
                'domain' => null,
                'confirmed_domain' => null,
                'attempts' => 0,
                'nameserver_matched' => false,
                'matched_pair' => null,
                'http_status' => null,
                'http_statuses' => [],
                'is_down' => false,
                'down_status' => null,
                'message' => "No completed domains found in database for {$serverName}.",
                'checked_at' => $checkedAt,
            ];
        }

        $firstMatch = null;
        $attempts = 0;
        $lastNsError = null;
        $remainingDomains = [];

        foreach ($domains as $index => $candidateDomain) {
            $attempts++;
            $nsResult = $this->nameserverProbeService->probe((string) $candidateDomain);

            if ($nsResult['matched'] ?? false) {
                $firstMatch = [
                    'domain' => (string) $candidateDomain,
                    'pair' => $nsResult['matched_pair'] ?? null,
                ];
                $remainingDomains = array_slice($domains, $index + 1);
                break;
            }

            if (! empty($nsResult['error'])) {
                $lastNsError = $nsResult['error'];
            }
        }

        if ($firstMatch === null) {
            return [
                'server_id' => $serverId,
                'server_name' => $serverName,
                'domain' => null,
                'confirmed_domain' => null,
                'attempts' => $attempts,
                'nameserver_matched' => false,
                'matched_pair' => null,
                'http_status' => null,
                'http_statuses' => [],
                'is_down' => false,
                'down_status' => null,
                'message' => $lastNsError ?? "None of the {$attempts} completed domain(s) matched your nameservers for {$serverName}.",
                'checked_at' => $checkedAt,
            ];
        }

        $matchedDomain = $firstMatch['domain'];
        $matchedPair = $firstMatch['pair'];
        $httpResult = $this->httpStatusProbeService->probe($matchedDomain);
        $statuses = $httpResult['statuses'] ?? [];
        $downStatus = $this->detectDownStatusCode($httpResult['status'] ?? null, $statuses);

        // If first domain returned 521/522/523, confirm with a 2nd random matching domain before flagging the server down
        $confirmedDomain = null;
        $isDown = false;

        if ($downStatus !== null) {
            $secondMatchDomain = null;

            foreach ($remainingDomains as $candidateDomain) {
                $attempts++;
                $nsResult = $this->nameserverProbeService->probe((string) $candidateDomain);

                if ($nsResult['matched'] ?? false) {
                    $secondMatchDomain = (string) $candidateDomain;
                    break;
                }
            }

            if ($secondMatchDomain === null) {
                // Only 1 matching domain exists on this server; trust the down status
                $isDown = true;
            } else {
                $secondHttp = $this->httpStatusProbeService->probe($secondMatchDomain);
                $secondDownStatus = $this->detectDownStatusCode($secondHttp['status'] ?? null, $secondHttp['statuses'] ?? []);

                if ($secondDownStatus !== null) {
                    $isDown = true;
                    $confirmedDomain = $secondMatchDomain;
                } else {
                    // 2nd domain is healthy — 1st domain was an isolated issue, server is up
                    $isDown = false;
                    $downStatus = null;
                    $matchedDomain = $secondMatchDomain;
                    $httpResult = $secondHttp;
                    $statuses = $secondHttp['statuses'] ?? [];
                }
            }
        }

        $message = $isDown
            ? ($confirmedDomain
                ? "Server {$serverName} is down — HTTP {$downStatus} on {$matchedDomain} (confirmed on {$confirmedDomain})."
                : "Server {$serverName} is down — HTTP {$downStatus} on {$matchedDomain}.")
            : "Server {$serverName} is healthy (HTTP " . ($httpResult['status'] ?? 'N/A') . " on {$matchedDomain}).";

        return [
            'server_id' => $serverId,
            'server_name' => $serverName,
            'domain' => $matchedDomain,
            'confirmed_domain' => $confirmedDomain,
            'attempts' => $attempts,
            'nameserver_matched' => true,
            'matched_pair' => $matchedPair,
            'http_status' => $httpResult['status'] ?? null,
            'http_statuses' => $statuses,
            'is_down' => $isDown,
            'down_status' => $downStatus,
            'message' => $message,
            'checked_at' => $checkedAt,
        ];
    }

    /**
     * Retrieve the latest cached health check results.
     *
     * @return array{
     *     checked_at: ?string,
     *     has_down_servers: bool,
     *     down_servers: array<int, array<string, mixed>>,
     *     servers: array<int, array<string, mixed>>
     * }
     */
    public function getLatestResults(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        return [
            'checked_at' => null,
            'has_down_servers' => false,
            'down_servers' => [],
            'servers' => [],
        ];
    }

    /**
     * Detect if the primary status or any checked variant returned 521, 522, or 523.
     *
     * @param ?int $primaryStatus
     * @param array<string, ?int> $statuses
     * @return ?int
     */
    protected function detectDownStatusCode(?int $primaryStatus, array $statuses): ?int
    {
        if ($primaryStatus !== null && in_array($primaryStatus, self::DOWN_STATUS_CODES, true)) {
            return $primaryStatus;
        }

        foreach ($statuses as $code) {
            if ($code !== null && in_array($code, self::DOWN_STATUS_CODES, true)) {
                return $code;
            }
        }

        return null;
    }
}
