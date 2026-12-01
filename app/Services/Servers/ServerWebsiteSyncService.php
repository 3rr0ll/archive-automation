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
    public function __construct(
        private NginxDomainDiscovery $discovery,
        private RunCloudWebAppService $webApps,
    ) {}

    /** @return array{imported: int, existing: int, linked: int} */
    public function sync(Server $server, User $user, bool $linkRunCloud = false): array
    {
        $domains = [];

        foreach ($this->discovery->hostnames($server->ip_address) as $token) {
            $hostname = $this->validHostname(trim($token, "\"'"));
            if ($hostname === null) {
                continue;
            }

            $domain = $this->webApps->normalizeDomain($hostname);
            if (! isset($domains[$domain]) || $domain === $hostname) {
                $domains[$domain] = $hostname;
            }
        }

        if ($domains === []) {
            return ['imported' => 0, 'existing' => 0, 'linked' => 0];
        }

        $webApps = $linkRunCloud ? $this->listedWebApps($server, $domains) : [];

        return Cache::lock('runcloud:website-import', 30)->block(2, fn (): array => DB::transaction(
            fn (): array => $this->importWebsites($server, $user, $domains, $webApps)
        ));
    }

    /**
     * @param  array<string, string>  $domains
     * @return array<string, array{id: int, name: string}>
     */
    private function listedWebApps(Server $server, array $domains): array
    {
        $matches = [];
        $page = 1;

        do {
            $listing = $this->webApps->getWebsiteSyncPage($server->server_id, $page);

            foreach ($listing['apps'] as $app) {
                $id = (int) ($app['id'] ?? 0);
                $name = $app['name'] ?? null;
                if ($id <= 0 || ! is_string($name) || blank($name)) {
                    continue;
                }

                $primary = collect($app['domains'] ?? [])->first(
                    fn (mixed $domain): bool => is_array($domain) && ($domain['type'] ?? null) === 'primary'
                );
                $hostname = collect([
                    data_get($app, 'primaryDomain.name'),
                    $app['primaryDomain'] ?? null,
                    data_get($app, 'primary_domain.name'),
                    $app['primary_domain'] ?? null,
                    $primary['name'] ?? $primary['domainName'] ?? $primary['domain'] ?? null,
                    $app['domainName'] ?? $app['domain_name'] ?? $app['domain'] ?? null,
                ])->map($this->validHostname(...))->first(fn (?string $candidate): bool => $candidate !== null);

                if ($hostname === null) {
                    continue;
                }

                $domain = $this->webApps->normalizeDomain($hostname);
                if (isset($domains[$domain])) {
                    $matches[$domain][$id] = ['id' => $id, 'name' => $name];
                }
            }

            $page = $listing['next_page'];
        } while ($page !== null);

        return collect($matches)
            ->filter(fn (array $apps): bool => count($apps) === 1)
            ->map(fn (array $apps): array => reset($apps))
            ->all();
    }

    private function validHostname(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $hostname = strtolower(rtrim(trim($value), '.'));
        $domain = $this->webApps->normalizeDomain($hostname);

        return str_contains($domain, '.')
            && ! filter_var($domain, FILTER_VALIDATE_IP)
            && filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
                ? $hostname
                : null;
    }

    /**
     * @param  array<string, string>  $domains
     * @param  array<string, array{id: int, name: string}>  $webApps
     * @return array{imported: int, existing: int, linked: int}
     */
    private function importWebsites(Server $server, User $user, array $domains, array $webApps): array
    {
        $counts = ['imported' => 0, 'existing' => 0, 'linked' => 0];
        $linkedIds = $webApps === [] ? [] : $server->deployments()
            ->whereNotNull('runcloud_web_app_id')
            ->pluck('runcloud_web_app_id')
            ->flip()
            ->all();

        foreach (array_chunk($domains, 200, preserve_keys: true) as $batch) {
            $variants = collect(array_keys($batch))
                ->flatMap(fn (string $domain): array => [$domain, "{$domain}.", "www.{$domain}", "www.{$domain}."])
                ->all();
            $existing = Deployment::query()
                ->whereIn(DB::raw('LOWER(TRIM(domain))'), $variants)
                ->get(['id', 'server_id', 'domain', 'current_step', 'runcloud_web_app_id'])
                ->groupBy(fn (Deployment $deployment): string => $this->webApps->normalizeDomain(rtrim(trim($deployment->domain), '.')));

            foreach ($batch as $domain => $hostname) {
                $records = $existing->get($domain);
                $app = $webApps[$domain] ?? null;
                $metadata = [];
                if ($app !== null && ! isset($linkedIds[$app['id']])) {
                    $metadata = [
                        'runcloud_web_app_id' => $app['id'],
                        'runcloud_web_app_name' => $app['name'],
                    ];
                }

                if ($records === null) {
                    $server->deployments()->create([
                        ...$metadata,
                        'user_id' => $user->getKey(),
                        'domain' => $domain,
                        'version' => str_starts_with($hostname, 'www.') ? DomainVersion::Www : DomainVersion::NonWww,
                        'archive_source' => 'runcloud',
                        'status' => DeploymentStatus::Completed,
                        'current_step' => 'runcloud_imported',
                    ]);
                    $counts['imported']++;
                } else {
                    $counts['existing']++;
                    $record = $records->count() === 1 ? $records->first() : null;

                    if ($metadata === [] || $record === null || (int) $record->server_id !== $server->server_id
                        || $record->current_step !== 'runcloud_imported' || $record->runcloud_web_app_id !== null) {
                        continue;
                    }

                    $record->update($metadata);
                }

                if ($metadata !== []) {
                    $linkedIds[$app['id']] = true;
                    $counts['linked']++;
                }
            }
        }

        return $counts;
    }
}
