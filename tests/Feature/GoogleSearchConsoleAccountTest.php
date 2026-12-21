<?php

namespace Tests\Feature;

use App\Models\GoogleSearchConsoleAccount;
use App\Models\User;
use App\Services\ApiUsage\ApiUsageRecorder;
use App\Services\Cloudflare\CloudflareDnsService;
use App\Services\GoogleSearchConsole\GoogleSearchConsoleAccountService;
use App\Services\GoogleSearchConsole\GoogleSearchConsoleService;
use App\Services\Http\ExternalHttpClient;
use Google\Client as GoogleClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Mockery\MockInterface;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class GoogleSearchConsoleAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_add_an_encrypted_service_account_without_exposing_credentials(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/google-search-console/accounts', [
                'name' => 'Production',
                'owner_email' => 'owner@example.com',
                'credentials_json' => json_encode($this->credentials('one@example.iam.gserviceaccount.com')),
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.client_email', 'one@example.iam.gserviceaccount.com')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.credentials');

        $response->assertJsonMissing(['private_key' => 'private-key-value']);

        $stored = (string) DB::table('google_search_console_accounts')->value('credentials');
        $this->assertStringNotContainsString('private-key-value', $stored);
        $this->assertSame(
            'private-key-value',
            GoogleSearchConsoleAccount::firstOrFail()->credentials['private_key'],
        );
        $this->assertSame($this->admin->id, GoogleSearchConsoleAccount::firstOrFail()->user_id);
    }

    public function test_activating_an_account_deactivates_the_previous_account(): void
    {
        $first = $this->createAccount('First', 'first@example.iam.gserviceaccount.com', true);
        $second = $this->createAccount('Second', 'second@example.iam.gserviceaccount.com', false);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/google-search-console/accounts/{$second->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertSame(1, GoogleSearchConsoleAccount::query()->where('is_active', true)->count());
    }

    public function test_invalid_service_account_json_is_rejected(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/google-search-console/accounts', [
                'name' => 'Invalid',
                'credentials_json' => json_encode(['type' => 'authorized_user']),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credentials_json');
    }

    public function test_property_count_follows_the_active_account_after_a_switch(): void
    {
        $first = $this->createAccount('First', 'first@example.iam.gserviceaccount.com', true);
        $second = $this->createAccount('Second', 'second@example.iam.gserviceaccount.com', false);
        $service = $this->mockGoogleClientBuilder();
        $service->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($first))
            ->andReturn($this->googleClientWithSitesResponse([
                'siteEntry' => [
                    ['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner'],
                    ['siteUrl' => 'sc-domain:example.net', 'permissionLevel' => 'siteFullUser'],
                    ['siteUrl' => 'https://example.com/', 'permissionLevel' => 'siteOwner'],
                ],
            ]));
        $service->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($second))
            ->andReturn($this->googleClientWithSitesResponse([]));

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/google-search-console/domains/count')
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'account_id' => $first->id,
                    'account_email' => $first->client_email,
                    'domain_count' => 2,
                    'property_count' => 3,
                    'property_limit' => 1000,
                ],
            ]);

        $this->patchJson("/api/admin/google-search-console/accounts/{$second->id}/activate")->assertOk();

        $this->getJson('/api/admin/google-search-console/domains/count')
            ->assertOk()
            ->assertJsonPath('data.account_id', $second->id)
            ->assertJsonPath('data.account_email', $second->client_email)
            ->assertJsonPath('data.domain_count', 0)
            ->assertJsonPath('data.property_count', 0);
    }

    public function test_property_count_returns_404_without_an_active_account(): void
    {
        $this->createAccount('Inactive', 'inactive@example.iam.gserviceaccount.com', false);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/google-search-console/domains/count')
            ->assertNotFound()
            ->assertExactJson([
                'success' => false,
                'message' => 'No active Google Search Console account. Activate an account first.',
            ]);
    }

    public function test_property_count_returns_502_when_google_rejects_the_request(): void
    {
        $active = $this->createAccount('Active', 'active@example.iam.gserviceaccount.com', true);
        $this->mockGoogleClientBuilder()
            ->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($active))
            ->andReturn($this->googleClientWithSitesResponse([
                'error' => ['code' => 403, 'message' => 'Permission denied'],
            ], 403));

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/google-search-console/domains/count')
            ->assertStatus(502)
            ->assertExactJson([
                'success' => false,
                'message' => 'Unable to retrieve property counts from Google Search Console.',
            ]);

        $this->assertDatabaseHas('api_usage_records', [
            'provider' => 'google_search_console',
            'operation' => 'list properties',
            'method' => 'GET',
            'status_code' => 403,
            'successful' => false,
        ]);
    }

    public function test_property_count_returns_401_for_an_unauthenticated_request(): void
    {
        $this->getJson('/api/admin/google-search-console/domains/count')->assertUnauthorized();
    }

    public function test_admin_can_sync_a_single_account_property_count_and_refresh_limit_alert(): void
    {
        $active = $this->createAccount('Active', 'active@example.iam.gserviceaccount.com', true);
        \Illuminate\Support\Facades\Cache::forever("gsc_property_limit_status:{$active->id}", [
            'is_full' => true,
            'account_id' => $active->id,
            'property_count' => 1000,
            'property_limit' => 1000,
        ]);

        $this->mockGoogleClientBuilder()
            ->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($active))
            ->andReturn($this->googleClientWithSitesResponse([
                'siteEntry' => [
                    ['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner'],
                    ['siteUrl' => 'https://example.org/', 'permissionLevel' => 'siteOwner'],
                ],
            ]));

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/google-search-console/accounts/{$active->id}/sync")
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.property_count', 2)
            ->assertJsonPath('data.domain_count', 1)
            ->assertJsonPath('data.property_limit', 1000);

        $active->refresh();
        $this->assertSame(2, $active->property_count);
        $this->assertSame(1, $active->domain_count);
        $this->assertSame(1000, $active->property_limit);
        $this->assertNotNull($active->properties_synced_at);

        $this->getJson('/api/google-search-console/property-alert')
            ->assertOk()
            ->assertJsonPath('is_full', false)
            ->assertJsonPath('property_count', 2);
    }

    public function test_admin_can_sync_all_accounts_and_tolerates_individual_failures(): void
    {
        $first = $this->createAccount('First', 'first@example.iam.gserviceaccount.com', true);
        $second = $this->createAccount('Second', 'second@example.iam.gserviceaccount.com', false);

        $service = $this->mockGoogleClientBuilder();
        $service->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($first))
            ->andReturn($this->googleClientWithSitesResponse([
                'siteEntry' => [
                    ['siteUrl' => 'sc-domain:one.com', 'permissionLevel' => 'siteOwner'],
                ],
            ]));
        $service->shouldReceive('buildClientFromAccount')->once()
            ->withArgs(fn (GoogleSearchConsoleAccount $account): bool => $account->is($second))
            ->andReturn($this->googleClientWithSitesResponse([
                'error' => ['code' => 403, 'message' => 'Permission denied'],
            ], 403));

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/google-search-console/accounts/sync')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('synced_count', 1)
            ->assertJsonPath('failed_count', 1);

        $this->assertSame(1, $first->fresh()->property_count);
        $this->assertNull($second->fresh()->property_count);
    }

    public function test_regular_users_cannot_manage_google_accounts_or_domains(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/google-search-console/accounts')
            ->assertForbidden();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/admin/google-search-console/accounts/sync')
            ->assertForbidden();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/admin/google-search-console/accounts', [])
            ->assertForbidden();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/admin/google-search-console/domains/register', ['domain' => 'example.com'])
            ->assertForbidden();
        $this->getJson('/api/admin/google-search-console/domains/count')->assertForbidden();
    }

    private function mockGoogleClientBuilder(): MockInterface
    {
        $service = Mockery::mock(GoogleSearchConsoleService::class, [
            app(CloudflareDnsService::class),
            app(ApiUsageRecorder::class),
            app(GoogleSearchConsoleAccountService::class),
            app(ExternalHttpClient::class),
        ])->makePartial();

        $this->instance(GoogleSearchConsoleService::class, $service);

        return $service;
    }

    /** @param array<string, mixed> $body */
    private function googleClientWithSitesResponse(array $body, int $status = 200): GoogleClient
    {
        $handler = new MockHandler([
            function (RequestInterface $request) use ($body, $status): Response {
                $this->assertSame('GET', $request->getMethod());
                $this->assertSame('searchconsole.googleapis.com', $request->getUri()->getHost());
                $this->assertSame('/webmasters/v3/sites', $request->getUri()->getPath());

                return new Response($status, ['Content-Type' => 'application/json'], json_encode((object) $body, JSON_THROW_ON_ERROR));
            },
        ]);

        $client = new GoogleClient;
        $client->setHttpClient(new Client(['handler' => HandlerStack::create($handler)]));

        return $client;
    }

    private function createAccount(string $name, string $email, bool $active): GoogleSearchConsoleAccount
    {
        return GoogleSearchConsoleAccount::query()->create([
            'name' => $name,
            'client_email' => $email,
            'credentials' => $this->credentials($email),
            'is_active' => $active,
            'user_id' => $this->admin->id,
        ]);
    }

    /** @return array<string, string> */
    private function credentials(string $email): array
    {
        return [
            'type' => 'service_account',
            'project_id' => 'example-project',
            'private_key_id' => 'key-id',
            'private_key' => 'private-key-value',
            'client_email' => $email,
            'client_id' => '123456789',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ];
    }
}
