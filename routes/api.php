<?php

use App\Http\Controllers\Api\ApiUsageController;
use App\Http\Controllers\Api\ArchiveController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChunkedArchiveUploadController;
use App\Http\Controllers\Api\CloudflareController;
use App\Http\Controllers\Api\DeploymentController;
use App\Http\Controllers\Api\DeploymentFileEditorController;
use App\Http\Controllers\Api\DeploymentSubdomainHtaccessController;
use App\Http\Controllers\Api\EnvironmentVariableController;
use App\Http\Controllers\Api\GoogleSearchConsoleAccountController;
use App\Http\Controllers\Api\GoogleSearchConsoleController;
use App\Http\Controllers\Api\InternetArchiveSettingsController;
use App\Http\Controllers\Api\ProbeController;
use App\Http\Controllers\Api\RunCloudController;
use App\Http\Controllers\Api\ServerController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public API Routes (Auth)
Route::post('/login', [AuthController::class, 'login']);

// Protected API Routes (Requires Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    Route::get('/servers', [ServerController::class, 'index'])->name('servers.index');

    // RunCloud Empty WebApp Creation API
    Route::get('/runcloud/servers', [RunCloudController::class, 'getServers']);
    Route::post('/runcloud/webapp', [RunCloudController::class, 'createApp']);

    // Cloudflare Workers & DNS Management API
    Route::post('/cloudflare/workers', [CloudflareController::class, 'changeWorkers']);
    Route::post('/cloudflare/workers/change', [CloudflareController::class, 'changeWorkers']);
    Route::post('/cloudflare/worker-routes', [CloudflareController::class, 'changeWorkers']);
    Route::get('/cloudflare/worker-routes/alert', [CloudflareController::class, 'workerRouteAlert']);
    Route::get('/cloudflare/dns', [CloudflareController::class, 'dnsRecords']);
    Route::delete('/cloudflare/dns', [CloudflareController::class, 'deleteAllDns']);
    Route::post('/cloudflare/dns/setup-runcloud', [CloudflareController::class, 'setupRunCloudDns']);
    Route::post('/cloudflare/dns', [CloudflareController::class, 'setupRunCloudDns']);
    Route::post('/cloudflare/cache/purge', [CloudflareController::class, 'purgeCache']);

    // DNS & Direct IP Prober API
    Route::post('/probe', [ProbeController::class, 'probe']);
    Route::post('/probe/single', [ProbeController::class, 'single']);
    Route::post('/probe/nameserver', [ProbeController::class, 'nameserver']);
    Route::post('/probe/http-status', [ProbeController::class, 'httpStatus']);
    Route::get('/servers/health-alerts', [ProbeController::class, 'serverHealthAlerts']);
    Route::post('/servers/health-alerts/check', [ProbeController::class, 'runServerHealthCheck']);
    Route::get('/google-search-console/property-alert', [GoogleSearchConsoleAccountController::class, 'propertyLimitAlert']);
    Route::post('/google-search-console/property-alert/refresh', [GoogleSearchConsoleAccountController::class, 'refreshPropertyLimitAlert']);

    // Deployments API (Authenticated Users)
    Route::post('/deployment-uploads/chunks', [ChunkedArchiveUploadController::class, 'store']);
    Route::post('/deployment-uploads/complete', [ChunkedArchiveUploadController::class, 'complete']);
    Route::post('/deployments', [DeploymentController::class, 'store'])->name('deployments.store');
    Route::get('/deployments/statistics', [DeploymentController::class, 'statistics'])->middleware('admin')->name('deployments.statistics');
    Route::get('/deployments/{deployment}', [DeploymentController::class, 'adminShow'])->name('deployments.show');
    Route::get('/deployments/{deployment}/logs', [DeploymentController::class, 'logs'])->name('deployments.logs');
    Route::get('/deployments/{deployment}/subdomain-folders', [DeploymentController::class, 'subdomainFolders'])->name('deployments.subdomain-folders');
    Route::get('/deployments/{deployment}/subdomain-htaccess', [DeploymentSubdomainHtaccessController::class, 'status'])->name('deployments.subdomain-htaccess.status');
    Route::post('/deployments/{deployment}/subdomain-htaccess/preview', [DeploymentSubdomainHtaccessController::class, 'preview'])->name('deployments.subdomain-htaccess.preview');
    Route::post('/deployments/{deployment}/subdomain-htaccess/apply', [DeploymentSubdomainHtaccessController::class, 'apply'])->name('deployments.subdomain-htaccess.apply');
    Route::get('/deployments/{deployment}/subdomain-htaccess/apply/{log}', [DeploymentSubdomainHtaccessController::class, 'applyStatus'])->whereNumber('log')->name('deployments.subdomain-htaccess.apply-status');
    Route::post('/deployments/{deployment}/cancel', [DeploymentController::class, 'cancel'])->name('deployments.cancel');
    Route::post('/deployments/{deployment}/retry', [DeploymentController::class, 'retry'])->name('deployments.retry');
    Route::post('/deployments/{deployment}/switch-to-archive', [DeploymentController::class, 'switchToArchive'])->name('deployments.switch-to-archive');
    Route::get('/deployments/{deployment}/files/tree', [DeploymentFileEditorController::class, 'listDirectory']);
    Route::get('/deployments/{deployment}/files/read', [DeploymentFileEditorController::class, 'readFile']);
    Route::post('/deployments/{deployment}/files/write', [DeploymentFileEditorController::class, 'writeFile']);
    Route::post('/deployments/{deployment}/files/create', [DeploymentFileEditorController::class, 'createFile']);
    Route::post('/deployments/{deployment}/files/mkdir', [DeploymentFileEditorController::class, 'createFolder']);
    Route::post('/deployments/{deployment}/files/rename', [DeploymentFileEditorController::class, 'renamePath']);
});

// Admin API Routes (Requires Admin Role)
Route::middleware(['auth:sanctum', 'admin'])->group(function (): void {
    Route::get('/admin/settings/internet-archive', [InternetArchiveSettingsController::class, 'show']);
    Route::put('/admin/settings/internet-archive', [InternetArchiveSettingsController::class, 'update']);
    Route::post('/admin/settings/internet-archive/test', [InternetArchiveSettingsController::class, 'test']);

    Route::get('/admin/google-search-console/oauth/url', [GoogleSearchConsoleController::class, 'getOAuthUrl']);
    Route::get('/admin/google-search-console/oauth/status', [GoogleSearchConsoleController::class, 'oauthStatus']);
    Route::post('/admin/google-search-console/oauth/exchange', [GoogleSearchConsoleController::class, 'exchangeOAuthCode']);
    Route::get('/admin/google-search-console/accounts', [GoogleSearchConsoleAccountController::class, 'index']);
    Route::post('/admin/google-search-console/accounts/sync', [GoogleSearchConsoleAccountController::class, 'syncAll']);
    Route::post('/admin/google-search-console/accounts', [GoogleSearchConsoleAccountController::class, 'store']);
    Route::patch('/admin/google-search-console/accounts/{account}', [GoogleSearchConsoleAccountController::class, 'update']);
    Route::patch('/admin/google-search-console/accounts/{account}/activate', [GoogleSearchConsoleAccountController::class, 'activate']);
    Route::post('/admin/google-search-console/accounts/{account}/sync', [GoogleSearchConsoleAccountController::class, 'sync']);
    Route::post('/admin/google-search-console/accounts/{account}/test', [GoogleSearchConsoleAccountController::class, 'test']);
    Route::delete('/admin/google-search-console/accounts/{account}', [GoogleSearchConsoleAccountController::class, 'destroy']);
    Route::get('/admin/google-search-console/domains/count', [GoogleSearchConsoleAccountController::class, 'propertyCount']);
    Route::post('/admin/google-search-console/domains/add', [GoogleSearchConsoleController::class, 'addProperty']);
    Route::post('/admin/google-search-console/domains/register', [GoogleSearchConsoleController::class, 'registerDomain']);
    Route::post('/admin/google-search-console/domains/verify', [GoogleSearchConsoleController::class, 'verifyProperty']);
    Route::post('/admin/google-search-console/sitemaps', [GoogleSearchConsoleController::class, 'submitSitemap']);
    Route::post('/admin/google-search-console/indexing/request', [GoogleSearchConsoleController::class, 'requestIndexing']);
    Route::get('/admin/google-search-console/indexing/status', [GoogleSearchConsoleController::class, 'getIndexingStatus']);

    Route::post('/servers/sync', [ServerController::class, 'sync'])->name('servers.sync');
    Route::post('/servers/{server}/sync-websites', [ServerController::class, 'syncWebsites'])->name('servers.sync-websites');
    Route::get('/servers/{server}/synced-domains', [ServerController::class, 'syncedDomains'])->name('servers.synced-domains');
    Route::get('/servers/{server}', [ServerController::class, 'show'])->name('servers.show');
    Route::put('/servers/{server}', [ServerController::class, 'update'])->name('servers.update');
    Route::post('/servers/{server}/archives/unzip', [ArchiveController::class, 'unzip'])
        ->name('servers.archives.unzip');
    Route::patch('/servers/{server}/toggle-active', [ServerController::class, 'toggleActive'])->name('servers.toggle-active');

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::post('/users/bulk-delete', [UserController::class, 'bulkDestroy']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::put('/users/{user}/password', [UserController::class, 'resetPassword']);

    Route::get('/environment-variables/{environmentVariable}/reveal', [EnvironmentVariableController::class, 'reveal'])
        ->name('environment-variables.reveal');
    Route::apiResource('environment-variables', EnvironmentVariableController::class);

    Route::get('/deployments', [DeploymentController::class, 'adminIndex'])->name('deployments.index');
    Route::get('/api-usage', [ApiUsageController::class, 'index'])->name('api-usage.index');
    Route::post('/deployments/bulk-search', [DeploymentController::class, 'bulkSearchDomains'])->name('deployments.bulk-search');
    Route::post('/deployments/bulk-search/index', [DeploymentController::class, 'bulkSearchIndex'])->name('deployments.bulk-search-index');
    Route::post('/deployments/bulk-cancel', [DeploymentController::class, 'bulkCancel'])->name('deployments.bulk-cancel');
    Route::post('/deployments/bulk-retry', [DeploymentController::class, 'bulkRetry'])->name('deployments.bulk-retry');
    Route::post('/deployments/bulk-delete', [DeploymentController::class, 'bulkDestroy'])->name('deployments.bulk-delete');
    Route::get('/deployments/{deployment}/api-usage', [ApiUsageController::class, 'deployment'])->name('deployments.api-usage');
    Route::delete('/deployments/{deployment}', [DeploymentController::class, 'adminDestroy'])->name('deployments.destroy');
});
