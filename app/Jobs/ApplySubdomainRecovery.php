<?php

namespace App\Jobs;

use App\Models\Deployment;
use App\Models\DeploymentLog;
use App\Services\Deployment\SubdomainHtaccessService;
use App\Services\RunCloud\RunCloudWebAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class ApplySubdomainRecovery implements ShouldQueue
{
    use Queueable;

    public const QUEUE = 'subdomain-recovery';

    public const STEP = 'configuring_subdomain_htaccess';

    public int $timeout = 600;

    public int $tries = 0;

    public int $maxExceptions = 1;

    public bool $deleteWhenMissingModels = true;

    /** @param list<string> $folders */
    public function __construct(
        public Deployment $deployment,
        public int $logId,
        public array $folders,
    ) {
        $this->onQueue(self::QUEUE);
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        if ($this->job instanceof SyncJob) {
            return [];
        }

        return [(new WithoutOverlapping(self::QUEUE))->shared()->releaseAfter(15)->expireAfter($this->timeout + 60)];
    }

    public function handle(SubdomainHtaccessService $htaccess, RunCloudWebAppService $runCloud): void
    {
        $log = $this->pendingLog();
        if ($log === null) {
            return;
        }

        $target = $htaccess->resolveTarget($this->deployment);
        $result = $htaccess->apply($target['host'], $target['htaccess_path'], $this->deployment->domain, $this->folders);
        $result['runcloud'] = $this->configureAliases($runCloud);

        $log->update([
            'status' => 'success',
            'message' => $result['message'],
            'result' => $result,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->pendingLog()?->update([
            'status' => 'error',
            'message' => 'Subdomain recovery failed: '.($exception?->getMessage() ?? 'Unknown error.'),
        ]);
    }

    private function pendingLog(): ?DeploymentLog
    {
        return $this->deployment->logs()
            ->where('step_name', self::STEP)
            ->where('status', 'in_progress')
            ->find($this->logId);
    }

    /** @return array{added: array, skipped: array, failed: array}|null */
    private function configureAliases(RunCloudWebAppService $runCloud): ?array
    {
        if ($this->folders === []) {
            return null;
        }

        $serverId = (int) $this->deployment->server?->server_id;
        $appId = (int) $this->deployment->runcloud_web_app_id;
        if (! $serverId || ! $appId) {
            return [
                'added' => [],
                'skipped' => [],
                'failed' => [[
                    'subdomain' => '',
                    'name' => '',
                    'error' => 'RunCloud web application ID or server ID is not stored on this deployment. Open the deployment and ensure it has been provisioned.',
                ]],
            ];
        }

        $result = $runCloud->attachSubdomainAliases($serverId, $appId, $this->deployment->domain, $this->folders);
        $this->deployment->logs()->create([
            'step_name' => 'configuring_subdomain_runcloud',
            'status' => $result['failed'] === [] ? 'success' : 'warning',
            'message' => sprintf(
                'RunCloud subdomain aliases: %d added, %d skipped, %d failed.',
                count($result['added']),
                count($result['skipped']),
                count($result['failed']),
            ),
        ]);

        $queuedDomains = [];
        foreach (['added', 'skipped'] as $group) {
            foreach ($result[$group] as $index => $alias) {
                $result[$group][$index]['ssl'] = 'queued';
                $subdomain = $alias['subdomain'];
                if (isset($queuedDomains[$subdomain])) {
                    continue;
                }

                $this->deployment->logs()->create([
                    'step_name' => 'configuring_subdomain_ssl',
                    'status' => 'in_progress',
                    'message' => "{$subdomain}: Cloudflare DNS and SSL configuration queued.",
                ]);
                ConfigureRunCloudSubdomainSsl::dispatch($this->deployment, $subdomain, $alias['id']);
                $queuedDomains[$subdomain] = true;
            }
        }

        return $result;
    }
}
