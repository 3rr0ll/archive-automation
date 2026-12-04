<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeploymentSubdomainHtaccessApplyRequest;
use App\Http\Requests\DeploymentSubdomainHtaccessPreviewRequest;
use App\Jobs\ApplySubdomainRecovery;
use App\Models\Deployment;
use App\Services\Deployment\SubdomainHtaccessService;
use App\Services\Sftp\SftpFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeploymentSubdomainHtaccessController extends Controller
{
    public function __construct(
        private SubdomainHtaccessService $subdomainHtaccessService,
        private SftpFileService $sftpFileService,
    ) {}

    /**
     * Get .htaccess status and currently configured subdomains.
     */
    public function status(Deployment $deployment): JsonResponse
    {
        try {
            $target = $this->subdomainHtaccessService->resolveTarget($deployment);
            $inspect = $this->subdomainHtaccessService->inspect($target['host'], $target['htaccess_path']);

            return response()->json([
                'success' => true,
                'data' => $inspect,
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to inspect .htaccess for deployment', [
                'deployment_id' => $deployment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'exists' => false,
                    'has_if_module' => false,
                    'configured_subdomains' => [],
                ],
            ], 400);
        }
    }

    /**
     * Preview rules before writing to .htaccess.
     */
    public function preview(DeploymentSubdomainHtaccessPreviewRequest $request, Deployment $deployment): JsonResponse
    {
        $validated = $request->validated();
        $existingContent = null;

        try {
            $target = $this->subdomainHtaccessService->resolveTarget($deployment);
            if ($this->sftpFileService->fileExists($target['host'], $target['htaccess_path'])) {
                $existingContent = $this->sftpFileService->readFile($target['host'], $target['htaccess_path']);
            }
        } catch (Throwable) {
            // Proceed with null existing content if target could not be inspected
        }

        $preview = $this->subdomainHtaccessService->preview(
            $deployment->domain,
            $validated['folders'] ?? [],
            $existingContent,
        );

        return response()->json([
            'success' => true,
            'data' => $preview,
        ]);
    }

    public function apply(DeploymentSubdomainHtaccessApplyRequest $request, Deployment $deployment): JsonResponse
    {
        $this->subdomainHtaccessService->resolveTarget($deployment);

        $log = $deployment->logs()->create([
            'step_name' => ApplySubdomainRecovery::STEP,
            'status' => 'in_progress',
            'message' => 'Subdomain recovery queued.',
        ]);

        try {
            ApplySubdomainRecovery::dispatch($deployment, $log->id, array_values($request->validated('folders')));
        } catch (Throwable $exception) {
            $deployment->logs()->whereKey($log->id)->where('status', 'in_progress')->update([
                'status' => 'error',
                'message' => 'Subdomain recovery could not be queued.',
            ]);

            throw $exception;
        }

        return response()->json([
            'success' => true,
            'data' => ['log_id' => $log->id],
            'message' => $log->message,
        ], 202);
    }

    public function applyStatus(Deployment $deployment, int $log): JsonResponse
    {
        $operation = $deployment->logs()
            ->where('step_name', ApplySubdomainRecovery::STEP)
            ->findOrFail($log);

        return response()->json([
            'success' => $operation->status !== 'error',
            'status' => $operation->status,
            'data' => $operation->result,
            'message' => $operation->message,
        ]);
    }
}
