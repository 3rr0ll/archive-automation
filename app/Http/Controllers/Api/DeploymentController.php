<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminDeploymentIndexRequest;
use App\Http\Requests\BulkDeploymentRequest;
use App\Http\Requests\DeploymentLogsRequest;
use App\Http\Requests\DeploymentSubdomainFoldersRequest;
use App\Http\Requests\StoreDeploymentRequest;
use App\Http\Resources\DeploymentResource;
use App\Models\Deployment;
use App\Models\Server;
use App\Services\Deployment\DeploymentLifecycleService;
use App\Services\Deployment\DeploymentStatisticsService;
use App\Services\RunCloud\RunCloudService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeploymentController extends Controller
{
    /** Keeps each index request well under the proxy timeout (about 1.1s per page). */
    private const INDEX_PAGES_PER_REQUEST = 15;

    public function __construct(
        private DeploymentLifecycleService $lifecycleService,
        private DeploymentStatisticsService $statisticsService,
        private RunCloudService $runCloudService,
    ) {}

    /**
     * Display deployments across all users for administrators.
     */
    public function adminIndex(AdminDeploymentIndexRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $deployments = $this->filteredAdminQuery($validated)
            ->with(['user:id,name,email', 'server'])
            ->withCount('subdomainFolders')
            ->orderBy($validated['sort_by'] ?? 'created_at', $validated['sort_direction'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return DeploymentResource::collection($deployments);
    }

    public function statistics(AdminDeploymentIndexRequest $request): JsonResponse
    {
        $filters = $request->safe()->except([
            'sort_by',
            'sort_direction',
            'per_page',
        ]);
        $query = $this->filteredAdminQuery($filters);

        return response()->json([
            'data' => $this->statisticsService->calculate($query, $filters),
        ]);
    }

    /**
     * Display a deployment and its logs for an administrator.
     */
    public function adminShow(Deployment $deployment): DeploymentResource
    {
        return new DeploymentResource($deployment->load([
            'user:id,name,email',
            'server',
            'logs' => fn ($query) => $query->oldest(),
        ]));
    }

    public function logs(DeploymentLogsRequest $request, Deployment $deployment): JsonResponse
    {
        $validated = $request->validated();
        $logs = $deployment->logs()
            ->when(
                isset($validated['step_name']),
                fn ($query) => $query->where('step_name', $validated['step_name']),
                fn ($query) => $query->where('step_name', '!=', 'detecting_subdomains'),
            )
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->orderBy('created_at', $validated['sort_direction'] ?? 'desc')
            ->orderBy('id', $validated['sort_direction'] ?? 'desc')
            ->paginate($validated['per_page'] ?? 25)
            ->withQueryString();

        return response()->json([
            'data' => $logs->getCollection()->map(fn ($log): array => [
                'id' => $log->id,
                'deployment_id' => $log->deployment_id,
                'step_name' => $log->step_name,
                'status' => $log->status,
                'message' => $log->message,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function subdomainFolders(DeploymentSubdomainFoldersRequest $request, Deployment $deployment): JsonResponse
    {
        $validated = $request->validated();
        $query = $deployment->logs()
            ->where('step_name', 'detecting_subdomains')
            ->orderBy('id');

        $folders = (clone $query)
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $allFolders = (clone $query)
            ->pluck('message')
            ->filter(fn ($f): bool => is_string($f) && $f !== '')
            ->values()
            ->all();

        return response()->json([
            'data' => $folders->getCollection()->map(fn ($log): array => [
                'id' => $log->id,
                'name' => $log->message,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'all_folders' => $allFolders,
            'meta' => [
                'current_page' => $folders->currentPage(),
                'last_page' => $folders->lastPage(),
                'per_page' => $folders->perPage(),
                'total' => $folders->total(),
            ],
        ]);
    }

    public function cancel(Deployment $deployment): JsonResponse
    {
        try {
            $deployment = $this->lifecycleService->cancel($deployment);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => new DeploymentResource($deployment->load('user:id,name,email', 'logs')),
            'message' => 'Deployment cancelled.',
        ]);
    }

    public function retry(Deployment $deployment): JsonResponse
    {
        try {
            $deployment = $this->lifecycleService->retry($deployment);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => new DeploymentResource($deployment->load('user:id,name,email', 'logs')),
            'message' => 'Deployment retry queued.',
        ], 202);
    }

    public function switchToArchive(Deployment $deployment): JsonResponse
    {
        try {
            $deployment = $this->lifecycleService->switchToArchive($deployment);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => new DeploymentResource($deployment->load('user:id,name,email', 'logs')),
            'message' => 'Switched to archive recovery deployment.',
        ], 202);
    }

    public function adminDestroy(Deployment $deployment): JsonResponse
    {
        try {
            $this->lifecycleService->delete($deployment);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Deployment deleted.',
        ]);
    }

    public function bulkCancel(BulkDeploymentRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Bulk cancellation completed.',
            'data' => $this->lifecycleService->bulkCancel($request->validated('ids')),
        ]);
    }

    public function bulkRetry(BulkDeploymentRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Bulk retry completed.',
            'data' => $this->lifecycleService->bulkRetry($request->validated('ids')),
        ], 202);
    }

    /**
     * Load more of the selected servers' web app lists. The page calls this until complete.
     */
    public function bulkSearchIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_ids' => ['required', 'array', 'min:1'],
            'server_ids.*' => ['integer'],
        ]);

        $remainingPages = self::INDEX_PAGES_PER_REQUEST;
        $complete = true;
        $failed = false;
        $loadedPages = 0;
        $totalPages = 0;

        foreach (array_unique($validated['server_ids']) as $serverId) {
            $progress = $failed
                ? $this->runCloudService->buildWebAppIndex((int) $serverId, 0)
                : $this->runCloudService->buildWebAppIndex((int) $serverId, $remainingPages);

            $remainingPages -= $progress['fetched_pages'];
            $complete = $complete && $progress['complete'];
            $failed = $failed || $progress['failed'];
            $loadedPages += $progress['loaded_pages'];
            $totalPages += $progress['total_pages'] ?? 0;
        }

        return response()->json([
            'data' => [
                'complete' => $complete,
                'failed' => $failed,
                'loaded_pages' => $loadedPages,
                'total_pages' => $totalPages,
            ],
        ]);
    }

    public function bulkSearchDomains(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domains' => ['required', 'array', 'min:1', 'max:500'],
            'domains.*' => ['required', 'string', 'max:255'],
            'server_ids' => ['sometimes', 'array'],
            'server_ids.*' => ['integer'],
            'deep' => ['sometimes', 'boolean'],
        ]);

        $deep = (bool) ($validated['deep'] ?? false);

        $rawDomains = collect($validated['domains'])
            ->map(fn ($domain) => strtolower(trim((string) $domain)))
            ->filter()
            ->unique()
            ->values();

        if ($rawDomains->isEmpty()) {
            return response()->json([
                'data' => [
                    'found' => [],
                    'missing' => [],
                    'failed' => [],
                ],
            ]);
        }

        // 1. Query deployments matching the exact domain (case-insensitive) in local database
        $deployments = Deployment::query()
            ->whereIn('domain', $rawDomains->all())
            ->when(array_key_exists('server_ids', $validated), fn ($query) => $query->whereIn('server_id', $validated['server_ids']))
            ->with(['user:id,name,email', 'server'])
            ->orderBy('domain')
            ->orderByDesc('id')
            ->get();

        $foundItems = collect(DeploymentResource::collection($deployments)->resolve())
            ->map(function ($item) {
                $item['source'] = 'database';

                return $item;
            });

        $foundDomains = $deployments->pluck('domain')->map(fn ($d) => strtolower($d))->unique();
        $missingFromDb = $rawDomains->diff($foundDomains)->values();

        // 2. For domains not found in database, check RunCloud servers
        $runCloudFound = collect();
        $stillMissing = collect();
        $lookupFailed = collect();

        if ($missingFromDb->isNotEmpty()) {
            // Check all servers registered in database as well as live RunCloud servers
            $serversById = Server::query()->get()->keyBy('server_id');

            try {
                $liveRcServers = $this->runCloudService->getServers();
                foreach ($liveRcServers as $liveServer) {
                    $sid = (int) ($liveServer['id'] ?? 0);
                    if ($sid && ! $serversById->has($sid)) {
                        $serversById->put($sid, (object) [
                            'id' => null,
                            'server_id' => $sid,
                            'name' => $liveServer['name'] ?? "Server {$sid}",
                            'ip_address' => $liveServer['ipAddress'] ?? null,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // If live RunCloud server listing fails, proceed with database servers
            }

            // Limit the RunCloud lookup to the servers chosen on the page, when given.
            if (array_key_exists('server_ids', $validated)) {
                $selectedIds = array_map('intval', $validated['server_ids']);
                $serversById = $serversById->filter(fn ($server) => in_array((int) $server->server_id, $selectedIds, true));
            }

            $servers = $serversById->values();

            foreach ($missingFromDb as $domain) {
                $appName = $this->runCloudService->generateWebAppName($domain);
                $matchedApp = null;
                $matchedServer = null;
                $hadLookupError = false;

                foreach ($servers as $server) {
                    try {
                        $app = $this->runCloudService->locateWebApplication(
                            (int) $server->server_id,
                            $domain,
                            $deep,
                        );

                        if ($app) {
                            $matchedApp = $app;
                            $matchedServer = $server;

                            // Domains in one batch usually live on the same server, so check it first next time.
                            $servers = $servers->reject(fn ($s) => $s === $server)->prepend($server)->values();
                            break;
                        }
                    } catch (\Throwable $e) {
                        // Keep checking the other servers, but this one's answer is unknown.
                        $hadLookupError = true;
                    }
                }

                if ($matchedApp && $matchedServer) {
                    $runCloudFound->push([
                        'id' => 'rc_'.$matchedServer->server_id.'_'.$matchedApp['id'],
                        'hash' => null,
                        'user_id' => null,
                        'user' => null,
                        'server_id' => $matchedServer->server_id,
                        'server' => [
                            'id' => $matchedServer->id ?? null,
                            'server_id' => $matchedServer->server_id,
                            'name' => $matchedServer->name,
                            'ip_address' => $matchedServer->ip_address,
                        ],
                        'domain' => $domain,
                        'version' => 'non-www',
                        'archive_source' => 'runcloud',
                        'archive_original_name' => null,
                        'archive_status' => null,
                        'status' => 'runcloud',
                        'current_step' => 'runcloud_app',
                        'source' => 'runcloud',
                        'runcloud_web_app_id' => $matchedApp['id'],
                        'runcloud_web_app_name' => $matchedApp['name'] ?? $appName,
                        'created_at' => $matchedApp['created_at'] ?? now()->toIso8601String(),
                        'updated_at' => $matchedApp['updated_at'] ?? now()->toIso8601String(),
                    ]);
                } elseif ($hadLookupError) {
                    $lookupFailed->push($domain);
                } else {
                    $stillMissing->push($domain);
                }
            }
        }

        $allFound = $foundItems->concat($runCloudFound)->sortBy('domain')->values();

        return response()->json([
            'data' => [
                'found' => $allFound,
                'missing' => $stillMissing->values(),
                'failed' => $lookupFailed->values(),
            ],
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required'],
        ]);

        $rawIds = $validated['ids'];
        $dbIds = [];
        $runCloudItems = [];

        foreach ($rawIds as $id) {
            if (is_numeric($id)) {
                $dbIds[] = (int) $id;
            } elseif (is_string($id) && str_starts_with($id, 'rc_')) {
                // Format: rc_{serverId}_{webAppId}
                $parts = explode('_', $id);
                if (count($parts) >= 3) {
                    $runCloudItems[] = [
                        'id' => $id,
                        'server_id' => (int) $parts[1],
                        'web_app_id' => (int) $parts[2],
                    ];
                }
            }
        }

        $processedIds = [];
        $skipped = [];

        // 1. Process DB deployments
        if (! empty($dbIds)) {
            $dbResult = $this->lifecycleService->bulkDelete($dbIds);
            $processedIds = array_merge($processedIds, $dbResult['processed_ids'] ?? []);
            $skipped = array_merge($skipped, $dbResult['skipped'] ?? []);
        }

        // 2. Process RunCloud-only apps
        foreach ($runCloudItems as $rcItem) {
            try {
                $this->runCloudService->deleteWebApplication(
                    $rcItem['server_id'],
                    $rcItem['web_app_id']
                );
                $processedIds[] = $rcItem['id'];
            } catch (\Throwable $e) {
                $skipped[] = [
                    'id' => $rcItem['id'],
                    'reason' => 'RunCloud error: '.$e->getMessage(),
                ];
            }
        }

        return response()->json([
            'message' => 'Bulk deletion completed.',
            'data' => [
                'processed_ids' => $processedIds,
                'skipped' => $skipped,
            ],
        ]);
    }

    /**
     * Display a listing of deployments.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->integer('per_page', 15);
        $deployments = Deployment::where('user_id', $request->user()->id)
            ->where(function (Builder $query) {
                $query->whereNull('current_step')
                    ->orWhere('current_step', '!=', 'runcloud_imported');
            })
            ->withCount('subdomainFolders')
            ->latest()
            ->paginate($perPage);

        return DeploymentResource::collection($deployments);
    }

    /**
     * Store a newly created deployment.
     */
    public function store(StoreDeploymentRequest $request): JsonResponse
    {
        $deployment = $this->lifecycleService->submit($request->user(), $request->validated());
        $isUpload = $deployment->archive_source === 'upload';
        $isRedirect = $deployment->deployment_type === 'redirect';

        return response()->json([
            'data' => new DeploymentResource($deployment->load('server')),
            'message' => $isRedirect
                ? 'Redirect deployment queued (Cloudflare + Search Console).'
                : ($isUpload
                    ? 'Uploaded ZIP accepted and recovery queued.'
                    : 'Recovery accepted and waiting for the Wayback ZIP.'),
        ], 202);
    }

    /**
     * Display the specified deployment.
     */
    public function show(Deployment $deployment): DeploymentResource
    {
        return new DeploymentResource($deployment);
    }

    /**
     * Remove the specified deployment.
     */
    public function destroy(Deployment $deployment): JsonResponse
    {
        try {
            $this->lifecycleService->delete($deployment);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Deployment deleted.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredAdminQuery(array $filters): Builder
    {
        return Deployment::query()
            ->where(function (Builder $query) {
                $query->whereNull('current_step')
                    ->orWhere('current_step', '!=', 'runcloud_imported');
            })
            ->when(isset($filters['user_id']), fn (Builder $query) => $query->where('user_id', $filters['user_id']))
            ->when(isset($filters['statuses']) && is_array($filters['statuses']), fn (Builder $query) => $query->whereIn('status', $filters['statuses']))
            ->when(isset($filters['status']) && !isset($filters['statuses']), function (Builder $query) use ($filters) {
                if (str_contains($filters['status'], ',')) {
                    $query->whereIn('status', array_map('trim', explode(',', $filters['status'])));
                } else {
                    $query->where('status', $filters['status']);
                }
            })
            ->when(isset($filters['archive_status']), fn (Builder $query) => $query->where('archive_status', $filters['archive_status']))
            ->when(isset($filters['server_id']), fn (Builder $query) => $query->where('server_id', $filters['server_id']))
            ->when(isset($filters['deployment_type']), function (Builder $query) use ($filters) {
                if ($filters['deployment_type'] === 'redirect') {
                    $query->where('deployment_type', 'redirect');
                } else {
                    $query->where(function (Builder $q) {
                        $q->whereNull('deployment_type')
                            ->orWhere('deployment_type', '!=', 'redirect');
                    });
                }
            })
            ->when(! empty($filters['has_subfolders']), fn (Builder $query) => $query->whereHas('subdomainFolders'))
            ->when(isset($filters['search']), fn (Builder $query) => $query->where('domain', 'like', '%'.$filters['search'].'%'))
            ->when(isset($filters['current_step']), fn (Builder $query) => $query->where('current_step', $filters['current_step']))
            ->when(isset($filters['date_from']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']));
    }
}
