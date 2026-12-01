<?php

namespace App\Jobs;

use App\Models\Deployment;
use App\Services\Deployment\ArchiveDeploymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeployArchivedWebsite implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 3600;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        public Deployment $deployment
    ) {}

    public function handle(ArchiveDeploymentService $deploymentService): void
    {
        $context = [
            'deployment_id' => $this->deployment->id,
            'domain' => $this->deployment->domain,
            'job' => self::class,
            'job_attempt' => $this->attempts(),
        ];
        Log::shareContext($context);

        try {
            if (app(\App\Services\Deployment\DeploymentQueueGuardService::class)->freezeIfBlocked($this->deployment)) {
                return;
            }

            Log::info('Archive deployment job started.');
            $deploymentService->deploy($this->deployment);
            Log::info('Archive deployment job finished.');
        } finally {
            Log::withoutContext(array_keys($context));
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Archive deployment job exhausted its retries.', [
            'deployment_id' => $this->deployment->id,
            'domain' => $this->deployment->domain,
            'job' => self::class,
            'exception' => $exception?->getMessage(),
            'exception_class' => $exception === null ? null : $exception::class,
        ]);
    }
}
