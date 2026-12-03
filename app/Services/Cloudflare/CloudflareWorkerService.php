<?php

namespace App\Services\Cloudflare;

use App\Models\EnvironmentVariable;
use App\Services\Cache\ApplicationCache;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CloudflareWorkerService
{
    public const WORKER_ROUTE_LIMIT = 1000;

    public const WORKER_ROUTE_ALERT_CACHE_KEY = 'cloudflare_worker_route_limit_status';

    // Default Worker script names
    public const WORKER_WWW_MAIN = 'all-scripts-worker-www';

    public const WORKER_WWW_REDIRECT = 'domain-redirect-root-to-www';

    public const WORKER_ROOT_MAIN = 'all-scripts-worker-root';

    public const WORKER_ROOT_REDIRECT = 'domain-redirect-www-to-root';

    public function __construct(
        protected CloudflareClient $client,
        private ApplicationCache $cache,
    ) {}

    /**
     * Retrieve a setting from EnvironmentVariable model first, then env().
     */
    protected function getEnvValue(string $key, mixed $default = null): mixed
    {
        try {
            $record = EnvironmentVariable::where('key', $key)->latest('updated_at')->latest('id')->first();
            if ($record && ! empty($record->value)) {
                return $record->value;
            }
        } catch (Exception) {
            // DB not available or table not migrated yet
        }

        $envVal = env($key);
        if ($envVal !== null && $envVal !== '') {
            return $envVal;
        }

        return $default;
    }

    /**
     * Get the worker script name for www main route.
     *
     * @throws Exception
     */
    public function getWorkerWwwMain(): string
    {
        $val = $this->getEnvValue('CLOUDFLARE_WORKER_WWW_MAIN', self::WORKER_WWW_MAIN);
        if (empty($val)) {
            throw new Exception('Cloudflare worker script for WWW main route is not configured. Please supply CLOUDFLARE_WORKER_WWW_MAIN in Environment Variables.');
        }

        return (string) $val;
    }

    /**
     * Get the worker script name for root-to-www redirect route.
     *
     * @throws Exception
     */
    public function getWorkerWwwRedirect(): string
    {
        $val = $this->getEnvValue('CLOUDFLARE_WORKER_WWW_REDIRECT', self::WORKER_WWW_REDIRECT);
        if (empty($val)) {
            throw new Exception('Cloudflare worker script for WWW redirect route is not configured. Please supply CLOUDFLARE_WORKER_WWW_REDIRECT in Environment Variables.');
        }

        return (string) $val;
    }

    /**
     * Get the worker script name for non-www / root main route.
     *
     * @throws Exception
     */
    public function getWorkerRootMain(): string
    {
        $val = $this->getEnvValue('CLOUDFLARE_WORKER_ROOT_MAIN', self::WORKER_ROOT_MAIN);
        if (empty($val)) {
            throw new Exception('Cloudflare worker script for Root main route is not configured. Please supply CLOUDFLARE_WORKER_ROOT_MAIN in Environment Variables.');
        }

        return (string) $val;
    }

    /**
     * Get the worker script name for www-to-root redirect route.
     *
     * @throws Exception
     */
    public function getWorkerRootRedirect(): string
    {
        $val = $this->getEnvValue('CLOUDFLARE_WORKER_ROOT_REDIRECT', self::WORKER_ROOT_REDIRECT);
        if (empty($val)) {
            throw new Exception('Cloudflare worker script for Root redirect route is not configured. Please supply CLOUDFLARE_WORKER_ROOT_REDIRECT in Environment Variables.');
        }

        return (string) $val;
    }

    /**
     * Change Cloudflare Worker routes for a domain:
     * - www version:
     *     www.domain.com/* -> all-scripts-worker-www (or configured worker)
     *     domain.com/*     -> domain-redirect-root-to-www (or configured worker)
     * - nonwww version:
     *     domain.com/*     -> all-scripts-worker-root (or configured worker)
     *     www.domain.com/* -> domain-redirect-www-to-root (or configured worker)
     *
     * @param  string  $domain  The domain name
     * @param  string|null  $version  'www' or 'nonwww' (optional; inferred if omitted)
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function changeWorkers(string $domain, ?string $version = null): array
    {
        $normalized = $this->client->normalizeDomain($domain);
        $rootDomain = $this->client->getRootDomain($normalized);

        // Normalize version choice
        $versionClean = strtolower(trim((string) $version));
        if ($versionClean === '') {
            $versionClean = str_starts_with($normalized, 'www.') ? 'www' : 'nonwww';
        } elseif (in_array($versionClean, ['root', 'non-www', 'non_www'], true)) {
            $versionClean = 'nonwww';
        }

        if ($versionClean === 'www') {
            $targetRoutes = [
                [
                    'pattern' => "www.{$rootDomain}/*",
                    'script' => $this->getWorkerWwwMain(),
                ],
                [
                    'pattern' => "{$rootDomain}/*",
                    'script' => $this->getWorkerWwwRedirect(),
                ],
            ];
        } else {
            $targetRoutes = [
                [
                    'pattern' => "{$rootDomain}/*",
                    'script' => $this->getWorkerRootMain(),
                ],
                [
                    'pattern' => "www.{$rootDomain}/*",
                    'script' => $this->getWorkerRootRedirect(),
                ],
            ];
        }

        $zoneId = $this->client->getZoneId($rootDomain);
        $existingRoutes = $this->getWorkerRoutes($zoneId);

        $results = [];

        foreach ($targetRoutes as $target) {
            $pattern = $target['pattern'];
            $script = $target['script'];

            // Find all matching routes for this pattern
            $matches = array_values(array_filter(
                $existingRoutes,
                fn (array $route) => strtolower($route['pattern'] ?? '') === strtolower($pattern)
            ));

            if (! empty($matches)) {
                $primary = $matches[0];
                $primaryId = $primary['id'] ?? '';

                if (($primary['script'] ?? '') === $script) {
                    $results[] = [
                        'id' => $primaryId,
                        'pattern' => $pattern,
                        'script' => $script,
                        'action' => 'unchanged',
                    ];
                } else {
                    $updated = $this->updateWorkerRoute($zoneId, $primaryId, $pattern, $script);
                    $results[] = [
                        'id' => $updated['id'] ?? $primaryId,
                        'pattern' => $pattern,
                        'script' => $script,
                        'action' => 'updated',
                    ];
                }

                // Delete any duplicate routes matching the same pattern
                for ($i = 1; $i < count($matches); $i++) {
                    if (! empty($matches[$i]['id'])) {
                        $this->deleteWorkerRoute($zoneId, (string) $matches[$i]['id']);
                    }
                }
            } else {
                $created = $this->createWorkerRoute($zoneId, $pattern, $script);
                $results[] = [
                    'id' => $created['id'] ?? null,
                    'pattern' => $pattern,
                    'script' => $script,
                    'action' => 'created',
                ];
            }
        }

        // Purge cache after assigning worker routes so changes take effect immediately
        $cachePurged = false;
        try {
            $this->client->purgeCache($zoneId, true);
            $cachePurged = true;
            Log::info("Cloudflare cache purged successfully for zone {$zoneId} after assigning worker routes.");
        } catch (Exception $e) {
            Log::warning("Failed to purge cache for zone {$zoneId} after assigning worker routes: ".$e->getMessage());
        }

        Log::info('Cloudflare worker routes updated successfully', [
            'domain' => $domain,
            'root_domain' => $rootDomain,
            'version' => $versionClean,
            'zone_id' => $zoneId,
            'routes' => $results,
            'cache_purged' => $cachePurged,
        ]);

        return [
            'domain' => $domain,
            'root_domain' => $rootDomain,
            'version' => $versionClean,
            'zone_id' => $zoneId,
            'routes' => $results,
            'cache_purged' => $cachePurged,
        ];
    }

    /**
     * Change Cloudflare Worker routes for redirect-only deployment:
     * - www version:
     *     both www.domain.com/* and domain.com/* -> CLOUDFLARE_WORKER_WWW_REDIRECT
     * - nonwww version:
     *     both domain.com/* and www.domain.com/* -> CLOUDFLARE_WORKER_ROOT_REDIRECT
     *
     * @param  string  $domain  The domain name
     * @param  string|null  $version  'www' or 'nonwww' (optional; inferred if omitted)
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function changeRedirectOnlyWorkers(string $domain, ?string $version = null): array
    {
        $normalized = $this->client->normalizeDomain($domain);
        $rootDomain = $this->client->getRootDomain($normalized);

        // Normalize version choice
        $versionClean = strtolower(trim((string) $version));
        if ($versionClean === '') {
            $versionClean = str_starts_with($normalized, 'www.') ? 'www' : 'nonwww';
        } elseif (in_array($versionClean, ['root', 'non-www', 'non_www'], true)) {
            $versionClean = 'nonwww';
        }

        if ($versionClean === 'www') {
            $redirectWorker = $this->getWorkerWwwRedirect();
            $targetRoutes = [
                [
                    'pattern' => "www.{$rootDomain}/*",
                    'script' => $redirectWorker,
                ],
                [
                    'pattern' => "{$rootDomain}/*",
                    'script' => $redirectWorker,
                ],
            ];
        } else {
            $redirectWorker = $this->getWorkerRootRedirect();
            $targetRoutes = [
                [
                    'pattern' => "{$rootDomain}/*",
                    'script' => $redirectWorker,
                ],
                [
                    'pattern' => "www.{$rootDomain}/*",
                    'script' => $redirectWorker,
                ],
            ];
        }

        $zoneId = $this->client->getZoneId($rootDomain);
        $existingRoutes = $this->getWorkerRoutes($zoneId);

        $results = [];

        foreach ($targetRoutes as $target) {
            $pattern = $target['pattern'];
            $script = $target['script'];

            // Find all matching routes for this pattern
            $matches = array_values(array_filter(
                $existingRoutes,
                fn (array $route) => strtolower($route['pattern'] ?? '') === strtolower($pattern)
            ));

            if (! empty($matches)) {
                $primary = $matches[0];
                $primaryId = $primary['id'] ?? '';

                if (($primary['script'] ?? '') === $script) {
                    $results[] = [
                        'id' => $primaryId,
                        'pattern' => $pattern,
                        'script' => $script,
                        'action' => 'unchanged',
                    ];
                } else {
                    $updated = $this->updateWorkerRoute($zoneId, $primaryId, $pattern, $script);
                    $results[] = [
                        'id' => $updated['id'] ?? $primaryId,
                        'pattern' => $pattern,
                        'script' => $script,
                        'action' => 'updated',
                    ];
                }

                // Delete any duplicate routes matching the same pattern
                for ($i = 1; $i < count($matches); $i++) {
                    if (! empty($matches[$i]['id'])) {
                        $this->deleteWorkerRoute($zoneId, (string) $matches[$i]['id']);
                    }
                }
            } else {
                $created = $this->createWorkerRoute($zoneId, $pattern, $script);
                $results[] = [
                    'id' => $created['id'] ?? null,
                    'pattern' => $pattern,
                    'script' => $script,
                    'action' => 'created',
                ];
            }
        }

        // Purge cache after assigning worker routes so changes take effect immediately
        $cachePurged = false;
        try {
            $this->client->purgeCache($zoneId, true);
            $cachePurged = true;
            Log::info("Cloudflare cache purged successfully for zone {$zoneId} after assigning redirect worker routes.");
        } catch (Exception $e) {
            Log::warning("Failed to purge cache for zone {$zoneId} after assigning redirect worker routes: ".$e->getMessage());
        }

        Log::info('Cloudflare redirect worker routes updated successfully', [
            'domain' => $domain,
            'root_domain' => $rootDomain,
            'version' => $versionClean,
            'zone_id' => $zoneId,
            'routes' => $results,
            'cache_purged' => $cachePurged,
        ]);

        return [
            'domain' => $domain,
            'root_domain' => $rootDomain,
            'version' => $versionClean,
            'zone_id' => $zoneId,
            'routes' => $results,
            'cache_purged' => $cachePurged,
        ];
    }

    /**
     * Purge all cache for a domain.
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function purgeCache(string $domain): array
    {
        $zoneId = $this->client->getZoneId($domain);

        return $this->client->purgeCache($zoneId, true);
    }

    /**
     * Get all worker routes configured for a zone.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws Exception
     */
    public function getWorkerRoutes(string $zoneId): array
    {
        $routes = $this->cache->rememberCloudflareWorkerRoutes($zoneId, function () use ($zoneId): array {
            $response = $this->client->client()->get("/zones/{$zoneId}/workers/routes");

            if (! $response->successful()) {
                $this->client->handleApiError("Failed to fetch worker routes for zone {$zoneId}", $response);
            }

            return $response->json('result') ?? [];
        });

        $this->recordZoneRouteCount($zoneId, count($routes));

        return $routes;
    }

    /**
     * Create a new worker route in a zone.
     *
     * @param  string  $pattern  Route pattern (e.g. "www.example.com/*")
     * @param  string  $script  Worker script name
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function createWorkerRoute(string $zoneId, string $pattern, string $script): array
    {
        $payload = [
            'pattern' => $pattern,
            'script' => $script,
        ];

        $response = $this->client->client()->post("/zones/{$zoneId}/workers/routes", $payload);

        if (! $response->successful()) {
            $this->detectAndRecordWorkerLimitError($script, $response->body());
            $this->client->handleApiError("Failed to create worker route [{$pattern}] for script [{$script}]", $response);
        }

        $this->clearWorkerScriptLimitAlert($script);
        $this->trackRoutedZoneForScript($script, $zoneId);
        $this->cache->forgetCloudflareWorkerRoutes($zoneId);

        return $response->json('result') ?? [];
    }

    /**
     * Update an existing worker route in a zone.
     *
     * @param  string  $routeId  Route ID
     * @param  string  $pattern  Route pattern
     * @param  string  $script  Worker script name
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function updateWorkerRoute(string $zoneId, string $routeId, string $pattern, string $script): array
    {
        $payload = [
            'pattern' => $pattern,
            'script' => $script,
        ];

        $response = $this->client->client()->put("/zones/{$zoneId}/workers/routes/{$routeId}", $payload);

        if (! $response->successful()) {
            $this->detectAndRecordWorkerLimitError($script, $response->body());
            $this->client->handleApiError("Failed to update worker route [{$routeId}] to script [{$script}]", $response);
        }

        $this->clearWorkerScriptLimitAlert($script);
        $this->trackRoutedZoneForScript($script, $zoneId);
        $this->cache->forgetCloudflareWorkerRoutes($zoneId);

        return $response->json('result') ?? [];
    }

    public function getWorkerRouteLimit(): int
    {
        $configured = (int) $this->getEnvValue('CLOUDFLARE_WORKER_ROUTE_LIMIT', self::WORKER_ROUTE_LIMIT);

        return $configured > 0 ? $configured : self::WORKER_ROUTE_LIMIT;
    }

    /**
     * Detect Cloudflare's "exceeded the limit of 1000 zones with routes to this Worker" API error
     * and immediately trigger the alert banner and freeze the deployment queue.
     */
    private function detectAndRecordWorkerLimitError(string $script, string $responseBody): void
    {
        $isWorkerLimitError = str_contains($responseBody, 'number-of-routed-zones-per-worker')
            || str_contains($responseBody, 'zones with routes to this Worker')
            || (str_contains($responseBody, 'exceeded the limit') && str_contains($responseBody, 'Worker'));

        if (! $isWorkerLimitError) {
            return;
        }

        $limit = $this->getWorkerRouteLimit();
        $this->recordZoneRouteCount($script, $limit, $script);
    }

    /**
     * Track unique zone IDs routed to a Worker script so the banner and queue freeze
     * trigger right at the 1000/1000 limit (before the 1001st attempt).
     */
    private function trackRoutedZoneForScript(string $script, string $zoneId): void
    {
        $key = 'cloudflare_worker_routed_zones:'.$script;
        $zones = Cache::get($key);
        $zones = is_array($zones) ? $zones : [];

        if (! in_array($zoneId, $zones, true)) {
            $zones[] = $zoneId;
            Cache::forever($key, $zones);
        }

        $limit = $this->getWorkerRouteLimit();
        if (count($zones) >= $limit) {
            $this->recordZoneRouteCount($script, count($zones), $script);
        }
    }

    /**
     * Clear a Worker script from the full alert cache once route creation/update succeeds again.
     */
    private function clearWorkerScriptLimitAlert(string $script): void
    {
        $current = Cache::get(self::WORKER_ROUTE_ALERT_CACHE_KEY);
        $fullZones = is_array($current['full_zones'] ?? null) ? $current['full_zones'] : [];

        $hasScript = collect($fullZones)->contains(fn (array $item): bool => ($item['zone_id'] ?? null) === $script);
        if (! $hasScript) {
            return;
        }

        $this->recordZoneRouteCount($script, 0, $script);
    }

    /**
     * Record a zone's Worker route count in the global alert cache.
     */
    public function recordZoneRouteCount(string $zoneId, int $routeCount, ?string $zoneName = null): void
    {
        $limit = $this->getWorkerRouteLimit();
        $current = Cache::get(self::WORKER_ROUTE_ALERT_CACHE_KEY);
        $fullZones = is_array($current['full_zones'] ?? null) ? $current['full_zones'] : [];

        // Remove any existing entry for this zone
        $fullZones = array_values(array_filter(
            $fullZones,
            fn (array $item): bool => ($item['zone_id'] ?? null) !== $zoneId
        ));

        if ($routeCount >= $limit) {
            $fullZones[] = [
                'zone_id' => $zoneId,
                'zone_name' => $zoneName ?? $zoneId,
                'route_count' => $routeCount,
                'route_limit' => $limit,
            ];
        }

        Cache::forever(self::WORKER_ROUTE_ALERT_CACHE_KEY, [
            'is_full' => ! empty($fullZones),
            'full_zones' => $fullZones,
            'route_limit' => $limit,
            'checked_at' => now()->toIso8601String(),
        ]);

        if (! empty($fullZones)) {
            $zoneLabel = $zoneName ?? $zoneId;
            app(\App\Services\Deployment\DeploymentQueueGuardService::class)->freezeAffectedDeployments(
                "Queue frozen: Cloudflare Worker routes limit reached on {$zoneLabel} ({$routeCount}/{$limit}). Free up routes and manually redeploy from the logs page.",
            );
        }
    }

    /**
     * Refresh the Worker route count for a domain's Cloudflare zone and update the alert cache.
     */
    public function refreshZoneRouteCountForDomain(string $domain): void
    {
        $zoneId = $this->client->getZoneId($domain);
        $this->cache->forgetCloudflareWorkerRoutes($zoneId);
        $routes = $this->getWorkerRoutes($zoneId);
        $this->recordZoneRouteCount($zoneId, count($routes), $domain);
    }

    /**
     * Return the 4 currently active Worker script names from EnvironmentVariable / .env.
     *
     * @return list<string>
     */
    public function getActiveWorkerScripts(): array
    {
        return array_values(array_unique(array_filter([
            (string) $this->getEnvValue('CLOUDFLARE_WORKER_WWW_MAIN', self::WORKER_WWW_MAIN),
            (string) $this->getEnvValue('CLOUDFLARE_WORKER_WWW_REDIRECT', self::WORKER_WWW_REDIRECT),
            (string) $this->getEnvValue('CLOUDFLARE_WORKER_ROOT_MAIN', self::WORKER_ROOT_MAIN),
            (string) $this->getEnvValue('CLOUDFLARE_WORKER_ROOT_REDIRECT', self::WORKER_ROOT_REDIRECT),
        ])));
    }

    /**
     * Return the latest cached Cloudflare Worker route limit status,
     * filtered to only currently active Worker scripts from EnvironmentVariable / .env.
     *
     * @return array<string, mixed>
     */
    public function getCachedWorkerRouteLimitStatus(): array
    {
        $cached = Cache::get(self::WORKER_ROUTE_ALERT_CACHE_KEY);

        if (is_array($cached)) {
            $activeScripts = $this->getActiveWorkerScripts();
            $fullZones = is_array($cached['full_zones'] ?? null) ? $cached['full_zones'] : [];
            $filtered = array_values(array_filter(
                $fullZones,
                fn (array $item): bool => in_array((string) ($item['zone_id'] ?? ''), $activeScripts, true)
            ));

            return [
                ...$cached,
                'is_full' => ! empty($filtered),
                'full_zones' => $filtered,
            ];
        }

        return [
            'is_full' => false,
            'full_zones' => [],
            'route_limit' => $this->getWorkerRouteLimit(),
            'checked_at' => null,
        ];
    }

    /**
     * Delete an existing worker route in a zone.
     */
    public function deleteWorkerRoute(string $zoneId, string $routeId): bool
    {
        try {
            $response = $this->client->client()->delete("/zones/{$zoneId}/workers/routes/{$routeId}");
            $deleted = $response->successful();

            if ($deleted) {
                $this->cache->forgetCloudflareWorkerRoutes($zoneId);
            }

            return $deleted;
        } catch (Exception $e) {
            Log::warning("Failed to delete worker route {$routeId}: ".$e->getMessage());

            return false;
        }
    }
}
