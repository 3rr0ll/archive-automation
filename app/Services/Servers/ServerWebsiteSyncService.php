<?php

namespace App\Services\Servers;

use App\Enums\DeploymentStatus;
use App\Enums\DomainVersion;
use App\Models\Deployment;
use App\Models\Server;
use App\Models\User;
use App\Services\RunCloud\RunCloudWebAppService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ServerWebsiteSyncService
{
    public function __construct(private RunCloudWebAppService $webApps) {}

    /** @return array{imported: int, existing: int, unavailable: int, next: ?array{page: int, offset: int}} */
    public function sync(Server $server, User $user, int $page, int $offset = 0): array
    {
        $listing = $this->webApps->getWebsiteSyncPage($server->server_id, $page);
        $apps = $listing['apps'];
        $counts = ['imported' => 0, 'existing' => 0, 'unavailable' => 0];
        $websites = [];

        foreach ($apps as $app) {
            $appId = (int) ($app['id'] ?? 0);
            $name = $app['name'] ?? null;
            if ($appId <= 0 || ! is_string($name) || blank($name)) {
                $counts['unavailable']++;

                continue;
            }

            if ($this->webAppExists($server, $appId)) {
                $counts['existing']++;

                continue;
            }

            $domains = $this->websiteDomains($app);
            if ($domains === []) {
                $counts['unavailable']++;

                continue;
            }

            $websites[] = ['id' => $appId, 'name' => $name, 'domains' => $domains];
        }

        if ($websites !== []) {
            $imported = Cache::lock('runcloud:website-import', 30)->block(2, fn (): int => DB::transaction(
                fn (): int => $this->importWebsites($server, $user, $websites)
            ));
            $counts['imported'] += $imported;
            $counts['existing'] += count($websites) - $imported;
        }

        $next = $listing['next_page'] === null
            ? null
            : ['page' => $listing['next_page'], 'offset' => 0];

        return [...$counts, 'next' => $next];
    }

    /**
     * Extract domains directly from the raw /webapps JSON without making per-app API calls.
     *
     * @param  array<string, mixed>  $app
     * @return list<string>
     */
    private function websiteDomains(array $app): array
    {
        $domains = collect($app['domains'] ?? [])
            ->map(function (mixed $domain): ?array {
                if (is_array($domain)) {
                    return [
                        'name' => $domain['name'] ?? $domain['domainName'] ?? $domain['domain'] ?? null,
                        'is_primary' => ($domain['type'] ?? null) === 'primary',
                    ];
                }

                if (is_string($domain)) {
                    return ['name' => $domain, 'is_primary' => false];
                }

                return null;
            })
            ->filter()
            ->sortByDesc('is_primary')
            ->pluck('name');

        $candidates = [
            data_get($app, 'primaryDomain.name'),
            data_get($app, 'primary_domain.name'),
            is_string($app['primary_domain'] ?? null) ? $app['primary_domain'] : null,
            $app['domainName'] ?? null,
            $app['domain_name'] ?? null,
            is_string($app['domain'] ?? null) ? $app['domain'] : null,
            is_string($app['url'] ?? null) ? parse_url($app['url'], PHP_URL_HOST) : null,
        ];

        return collect($candidates)
            ->merge($domains)
            ->map($this->validHostname(...))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function validHostname(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $domain = strtolower(rtrim(trim($value), '.'));

        return str_contains($domain, '.') && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            ? $domain
            : null;
    }

    private function webAppExists(Server $server, int $appId): bool
    {
        return $server->deployments()->where('runcloud_web_app_id', $appId)->exists();
    }

    /** @param list<array{id: int, name: string, domains: list<string>}> $websites */
    private function importWebsites(Server $server, User $user, array $websites): int
    {
        $imported = 0;

        foreach ($websites as $website) {
            $domainVariants = collect($website['domains'])
                ->map(fn (string $domain): string => $this->webApps->normalizeDomain($domain))
                ->flatMap(fn (string $domain): array => [$domain, "{$domain}.", "www.{$domain}", "www.{$domain}."])
                ->unique()
                ->all();

            if ($this->webAppExists($server, $website['id'])
                || Deployment::query()->whereIn(DB::raw('LOWER(TRIM(domain))'), $domainVariants)->exists()) {
                continue;
            }

            $hostname = $website['domains'][0];
            $deployment = $server->deployments()->create([
                'user_id' => $user->getKey(),
                'domain' => $this->webApps->normalizeDomain($hostname),
                'version' => str_starts_with($hostname, 'www.') ? DomainVersion::Www : DomainVersion::NonWww,
                'runcloud_web_app_id' => $website['id'],
                'runcloud_web_app_name' => $website['name'],
                'archive_source' => 'runcloud',
                'status' => DeploymentStatus::Completed,
                'current_step' => 'runcloud_imported',
            ]);
            $deployment->logs()->create([
                'step_name' => 'runcloud_imported',
                'status' => 'success',
                'message' => "Imported {$website['name']} (web app ID {$website['id']}) from RunCloud server {$server->name}.",
            ]);
            $imported++;
        }

        return $imported;
    }
}
