<?php

namespace App\Services\Deployment;

use App\Enums\ArchiveStatus;
use App\Enums\DeploymentStatus;
use App\Jobs\DeployArchivedWebsite;
use App\Jobs\ProbeHistoricalDns;
use App\Jobs\WaitForWaybackArchive;
use App\Models\Deployment;
use App\Models\User;
use App\Services\ApiUsage\ApiUsageContext;
use App\Services\Logging\AuditLogger;
use App\Services\RunCloud\RunCloudService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DeploymentLifecycleService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private RunCloudService $runCloudService,
        private ApiUsageContext $apiUsageContext,
        private ChunkedArchiveUploadService $chunkedUploads,
    ) {}

    /**
     * @param  array{server_id?: int|null, domain: string, version: string, deployment_type?: string|null, has_sitemap?: bool|null, historical_ips?: string|null, working_ip?: string|null, archive_url?: string|null, archive?: UploadedFile|null, archive_upload_token?: string|null}  $data
     */
    public function submit(User $user, array $data): Deployment
    {
        $isRedirect = ($data['deployment_type'] ?? null) === 'redirect';
        $hasHistoricalIps = filled($data['historical_ips'] ?? null);
        $upload = $data['archive'] ?? null;
        $uploadToken = $data['archive_upload_token'] ?? null;
        $isChunkedUpload = is_string($uploadToken) && $uploadToken !== '';
        $isUpload = ! $isRedirect && ($upload instanceof UploadedFile || $isChunkedUpload);
        $storedPath = null;

        try {
            $deployment = DB::transaction(function () use ($user, $data, $upload, $uploadToken, $isChunkedUpload, $isUpload, $isRedirect, $hasHistoricalIps, &$storedPath): Deployment {
                $step = $hasHistoricalIps
                    ? 'probing_historical_ips'
                    : ($isRedirect ? 'queued' : ($isUpload ? 'archive_ready' : 'waiting_for_archive'));

                $deployment = Deployment::create([
                    'user_id' => $user->id,
                    'server_id' => $isRedirect ? ($data['server_id'] ?? null) : $data['server_id'],
                    'domain' => $data['domain'],
                    'version' => $data['version'],
                    'historical_ips' => $data['historical_ips'] ?? null,
                    'working_ip' => $data['working_ip'] ?? null,
                    'deployment_type' => $isRedirect ? 'redirect' : 'full',
                    'has_sitemap' => array_key_exists('has_sitemap', $data) ? (bool) $data['has_sitemap'] : true,
                    'archive_source' => $isRedirect ? 'redirect' : ($isUpload ? 'upload' : 'url'),
                    'archive_url' => $isUpload || $isRedirect ? null : ($data['archive_url'] ?? null),
                    'archive_original_name' => $upload instanceof UploadedFile ? $upload->getClientOriginalName() : null,
                    'archive_status' => $isRedirect ? ArchiveStatus::Ready : ($isUpload ? ArchiveStatus::Ready : ArchiveStatus::Waiting),
                    'status' => DeploymentStatus::Pending,
                    'current_step' => $step,
                ]);

                if ($isChunkedUpload) {
                    $completedUpload = $this->chunkedUploads->copyToDeployment(
                        $user,
                        $uploadToken,
                        (int) $deployment->getKey(),
                    );
                    $storedPath = $completedUpload['path'];
                    $deployment->update([
                        'archive_path' => $storedPath,
                        'archive_original_name' => $completedUpload['original_name'],
                    ]);
                } elseif ($upload instanceof UploadedFile) {
                    $storedPath = $upload->storeAs(
                        "deployments/{$deployment->id}",
                        'archive.zip',
                        'local',
                    );

                    if (! is_string($storedPath)) {
                        throw new RuntimeException('The uploaded ZIP could not be saved.');
                    }

                    $deployment->update(['archive_path' => $storedPath]);
                }

                $deployment->logs()->create([
                    'step_name' => $step,
                    'status' => ($hasHistoricalIps || (! $isUpload && ! $isRedirect)) ? 'in_progress' : 'success',
                    'message' => $hasHistoricalIps
                        ? 'Deployment queued for historical DNS testing on the probing queue.'
                        : ($isRedirect
                            ? 'Redirect deployment queued. Will configure Cloudflare redirects and Google Search Console (skipping RunCloud).'
                            : ($isUpload
                                ? 'Uploaded ZIP stored privately. Recovery deployment queued.'
                                : 'Recovery submitted. Waiting for the Wayback ZIP to become available.')),
                ]);

                return $deployment;
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        if ($isChunkedUpload) {
            $this->chunkedUploads->forget($user, $uploadToken);
        }

        if ($hasHistoricalIps) {
            ProbeHistoricalDns::dispatch($deployment);
        } elseif ($isRedirect || $isUpload) {
            DeployArchivedWebsite::dispatch($deployment);
        } else {
            WaitForWaybackArchive::dispatch($deployment);
        }

        $this->auditLogger->record('deployment.submitted', $deployment, [
            'user_id' => $user->id,
            'server_id' => $deployment->server_id,
            'domain' => $deployment->domain,
            'deployment_type' => $deployment->deployment_type,
            'archive_source' => $deployment->archive_source,
        ]);

        return $deployment;
    }

    public function cancel(Deployment $deployment): Deployment
    {
        if (! in_array($deployment->status, [DeploymentStatus::Pending, DeploymentStatus::Processing], true)) {
            throw new DomainException('Only pending or processing deployments can be cancelled.');
        }

        DB::transaction(function () use ($deployment): void {
            $deployment->update([
                'status' => DeploymentStatus::Cancelled,
                'current_step' => 'cancelled',
            ]);
            $deployment->logs()->create([
                'step_name' => 'cancelled',
                'status' => 'warning',
                'message' => 'Deployment cancelled by an administrator.',
            ]);
        });

        $this->auditLogger->record('deployment.cancelled', $deployment, [
            'domain' => $deployment->domain,
        ]);

        return $deployment->refresh();
    }

    public function retry(Deployment $deployment): Deployment
    {
        if (
            ! in_array($deployment->status, [DeploymentStatus::Failed, DeploymentStatus::Cancelled], true)
            && $deployment->current_step !== 'frozen'
        ) {
            throw new DomainException('Only failed, cancelled, or frozen deployments can be retried.');
        }

        $isRedirect = ($deployment->deployment_type ?? null) === 'redirect' || $deployment->archive_source === 'redirect';
        $shouldProbe = filled($deployment->historical_ips) && blank($deployment->working_ip) && ! $isRedirect;

        $hasLocalArchive = filled($deployment->archive_path)
            && Storage::disk('local')->exists($deployment->archive_path)
            && Storage::disk('local')->size($deployment->archive_path) > 0;

        $archiveAlreadyReady = $deployment->archive_status === ArchiveStatus::Ready
            || $deployment->logs()
                ->whereIn('step_name', ['archive_ready', 'uploading_and_extracting_archive'])
                ->where('status', 'success')
                ->exists();

        $waitsForArchive = ! $isRedirect && ! $shouldProbe && ! $archiveAlreadyReady && filled($deployment->archive_url) && ! $hasLocalArchive;

        if (! $isRedirect && ! $shouldProbe && ! $archiveAlreadyReady && $deployment->archive_source === 'upload' && ! $hasLocalArchive) {
            throw new DomainException('The uploaded ZIP is no longer available. Upload it again before retrying.');
        }

        $readyStep = $shouldProbe
            ? 'probing_historical_ips'
            : ($isRedirect
                ? 'queued'
                : (($deployment->archive_source === 'upload' || $hasLocalArchive || $archiveAlreadyReady) ? 'archive_ready' : 'queued'));

        DB::transaction(function () use ($deployment, $waitsForArchive, $readyStep, $hasLocalArchive, $isRedirect, $shouldProbe): void {
            $deployment->update([
                'archive_status' => $waitsForArchive ? ArchiveStatus::Waiting : ArchiveStatus::Ready,
                'status' => DeploymentStatus::Pending,
                'current_step' => $waitsForArchive ? 'waiting_for_archive' : $readyStep,
            ]);
            $deployment->logs()->create([
                'step_name' => $waitsForArchive ? 'waiting_for_archive' : $readyStep,
                'status' => 'in_progress',
                'message' => $shouldProbe
                    ? 'Historical IP probing retry queued on the probing queue.'
                    : ($isRedirect
                        ? 'Redirect deployment retry queued.'
                        : ($waitsForArchive
                            ? 'Recovery retry queued. Waiting for the Wayback ZIP.'
                            : ($hasLocalArchive
                                ? 'Deployment retry queued. Existing archive file is ready, resuming deployment.'
                                : 'Deployment retry queued by an administrator.'))),
            ]);
        });

        $this->auditLogger->record('deployment.retried', $deployment, [
            'domain' => $deployment->domain,
            'waits_for_archive' => $waitsForArchive,
        ]);

        if ($shouldProbe) {
            ProbeHistoricalDns::dispatch($deployment);
        } elseif ($waitsForArchive) {
            WaitForWaybackArchive::dispatch($deployment);
        } else {
            DeployArchivedWebsite::dispatch($deployment);
        }

        return $deployment->refresh();
    }

    /**
     * Switch a historical DNS (redirect) deployment to an archived website deployment.
     */
    public function switchToArchive(Deployment $deployment): Deployment
    {
        if ($deployment->status === DeploymentStatus::Processing) {
            throw new DomainException('Cannot switch deployment while it is currently processing. Cancel it first.');
        }

        // Ensure an active server is assigned
        $serverId = $deployment->server_id;
        if (! $serverId) {
            $activeServer = Server::where('is_active', true)->first() ?? Server::first();
            $serverId = $activeServer?->server_id;
        }

        if (! $serverId) {
            throw new DomainException('No active RunCloud server available to switch this deployment to.');
        }

        $hasLocalArchive = filled($deployment->archive_path)
            && Storage::disk('local')->exists($deployment->archive_path)
            && Storage::disk('local')->size($deployment->archive_path) > 0;

        $isUpload = filled($deployment->archive_path) && $hasLocalArchive;
        $archiveSource = $isUpload ? 'upload' : 'url';
        $waitsForArchive = ! $isUpload;
        $readyStep = $waitsForArchive ? 'waiting_for_archive' : 'archive_ready';

        DB::transaction(function () use ($deployment, $serverId, $archiveSource, $waitsForArchive, $readyStep): void {
            $deployment->update([
                'server_id' => $serverId,
                'deployment_type' => 'full',
                'archive_source' => $archiveSource,
                'archive_status' => $waitsForArchive ? ArchiveStatus::Waiting : ArchiveStatus::Ready,
                'status' => DeploymentStatus::Pending,
                'current_step' => $readyStep,
            ]);

            $deployment->logs()->create([
                'step_name' => 'switching_to_archive',
                'status' => 'in_progress',
                'message' => 'Switched from Historical DNS to Archive recovery deployment. Queueing website deployment to RunCloud.',
            ]);
        });

        $this->auditLogger->record('deployment.switched_to_archive', $deployment, [
            'domain' => $deployment->domain,
            'server_id' => $serverId,
            'waits_for_archive' => $waitsForArchive,
        ]);

        if ($waitsForArchive) {
            WaitForWaybackArchive::dispatch($deployment);
        } else {
            DeployArchivedWebsite::dispatch($deployment);
        }

        return $deployment->refresh();
    }

    public function delete(Deployment $deployment): void
    {
        if ($deployment->status === DeploymentStatus::Processing) {
            throw new DomainException('Cancel a processing deployment before deleting it.');
        }

        try {
            $this->apiUsageContext->forDeployment(
                (int) $deployment->getKey(),
                fn () => $this->deleteRemoteWebApplication($deployment),
            );
        } catch (Throwable $exception) {
            throw new DomainException(
                'The RunCloud web application could not be deleted, so the local deployment was kept. '.$exception->getMessage(),
                previous: $exception,
            );
        }

        $archivePath = $deployment->archive_path;
        $deployment->delete();
        $this->auditLogger->record('deployment.deleted', $deployment, [
            'domain' => $deployment->domain,
            'status' => $deployment->status->value,
        ]);

        if (filled($archivePath)) {
            Storage::disk('local')->delete($archivePath);
            Storage::disk('local')->deleteDirectory("deployments/{$deployment->id}");
        }
    }

    private function deleteRemoteWebApplication(Deployment $deployment): void
    {
        $webAppId = (int) ($deployment->runcloud_web_app_id ?? 0);

        if ($webAppId === 0) {
            $reachedRunCloudProvisioning = $deployment->logs()
                ->where('step_name', 'provisioning_web_app')
                ->exists();

            if (! $reachedRunCloudProvisioning) {
                return;
            }

            $webAppName = $deployment->runcloud_web_app_name
                ?: $this->runCloudService->generateWebAppName($deployment->domain);
            $webApp = $this->runCloudService->resolveWebApplication(
                (int) $deployment->server_id,
                $deployment->domain,
                $webAppName,
            );
            $webAppId = (int) ($webApp['id'] ?? 0);

            if ($webAppId === 0) {
                return;
            }
        }

        $this->runCloudService->deleteWebApplication(
            (int) $deployment->server_id,
            $webAppId,
        );
    }

    /**
     * @param  list<int>  $ids
     * @return array{processed_ids: list<int>, skipped: list<array{id: int, reason: string}>}
     */
    public function bulkCancel(array $ids): array
    {
        return $this->bulk($ids, fn (Deployment $deployment): Deployment => $this->cancel($deployment));
    }

    /**
     * @param  list<int>  $ids
     * @return array{processed_ids: list<int>, skipped: list<array{id: int, reason: string}>}
     */
    public function bulkRetry(array $ids): array
    {
        return $this->bulk($ids, fn (Deployment $deployment): Deployment => $this->retry($deployment));
    }

    /**
     * @param  list<int>  $ids
     * @return array{processed_ids: list<int>, skipped: list<array{id: int, reason: string}>}
     */
    public function bulkDelete(array $ids): array
    {
        return $this->bulk($ids, function (Deployment $deployment): void {
            $this->delete($deployment);
        });
    }

    /**
     * @param  list<int>  $ids
     * @param  callable(Deployment): mixed  $operation
     * @return array{processed_ids: list<int>, skipped: list<array{id: int, reason: string}>}
     */
    private function bulk(array $ids, callable $operation): array
    {
        $deployments = Deployment::query()->whereKey($ids)->get()->keyBy('id');
        $processedIds = [];
        $skipped = [];

        foreach ($ids as $id) {
            $deployment = $deployments->get($id);

            if (! $deployment instanceof Deployment) {
                $skipped[] = ['id' => $id, 'reason' => 'Deployment no longer exists.'];

                continue;
            }

            try {
                $operation($deployment);
                $processedIds[] = $id;
            } catch (DomainException $exception) {
                $skipped[] = ['id' => $id, 'reason' => $exception->getMessage()];
            }
        }

        return ['processed_ids' => $processedIds, 'skipped' => $skipped];
    }
}
