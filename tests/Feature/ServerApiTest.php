<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Server;
use App\Models\User;
use App\Services\Sftp\SftpConnectionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Mockery;
use phpseclib3\Net\SSH2;
use Tests\TestCase;

class ServerApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_list_manually_configured_servers(): void
    {
        $server = Server::factory()->create([
            'server_id' => 344845,
            'name' => 'DEV SERVER',
            'ip_address' => '198.13.62.143',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/servers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $server->id)
            ->assertJsonPath('data.0.server_id', 344845)
            ->assertJsonPath('data.0.ip_address', '198.13.62.143');
    }

    public function test_admin_can_sync_servers_from_runcloud(): void
    {
        Http::fake([
            'https://manage.runcloud.io/api/v3/servers' => Http::response([
                'data' => [
                    [
                        'id' => 12345,
                        'name' => 'RUNCLOUD PRODUCTION',
                        'ipAddress' => '1.2.3.4',
                    ],
                    [
                        'id' => 67890,
                        'name' => 'RUNCLOUD STAGING',
                        'ipAddress' => '5.6.7.8',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/servers/sync');

        $response->assertOk()
            ->assertJsonPath('message', 'Servers synced successfully from RunCloud.')
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('servers', [
            'server_id' => 12345,
            'name' => 'RUNCLOUD PRODUCTION',
            'ip_address' => '1.2.3.4',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('servers', [
            'server_id' => 67890,
            'name' => 'RUNCLOUD STAGING',
            'ip_address' => '5.6.7.8',
            'is_active' => false,
        ]);
    }

    public function test_sync_preserves_the_status_of_an_existing_server(): void
    {
        Server::factory()->create([
            'server_id' => 12345,
            'name' => 'OLD NAME',
            'is_active' => true,
        ]);

        Http::fake([
            'https://manage.runcloud.io/api/v3/servers' => Http::response([
                'data' => [[
                    'id' => 12345,
                    'name' => 'UPDATED NAME',
                    'ipAddress' => '1.2.3.4',
                ]],
            ], 200),
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/servers/sync')
            ->assertOk();

        $this->assertDatabaseHas('servers', [
            'server_id' => 12345,
            'name' => 'UPDATED NAME',
            'is_active' => true,
        ]);
    }

    public function test_website_sync_imports_nginx_hostnames_once_without_runcloud_requests(): void
    {
        Http::fake([]);
        Http::preventStrayRequests();
        $server = Server::factory()->create(['server_id' => 12345, 'is_active' => false]);
        Deployment::create([
            'user_id' => $this->admin->id,
            'domain' => 'WWW.EXISTING.TEST.',
            'server_id' => null,
            'version' => 'non-www',
            'status' => 'completed',
        ]);
        $this->fakeSshHostnames($server, <<<'HOSTNAMES'
            www.Example.test. example.test
            "www.only-www.test" alias.test
            existing.test _ localhost 192.0.2.55 *.example.test ~^dynamic.example.test$
            another.test fifth.test sixth.test
            HOSTNAMES, attempts: 2);

        $endpoint = "/api/servers/{$server->id}/sync-websites";
        $this->actingAs($this->admin, 'sanctum')->postJson($endpoint)
            ->assertOk()
            ->assertJsonPath('data', ['imported' => 6, 'existing' => 1, 'unavailable' => 0, 'next' => null]);
        $this->postJson($endpoint)
            ->assertOk()
            ->assertJsonPath('data', ['imported' => 0, 'existing' => 7, 'unavailable' => 0, 'next' => null]);

        $this->assertDatabaseCount('deployments', 7);
        $this->assertDatabaseHas('deployments', [
            'user_id' => $this->admin->id,
            'server_id' => $server->server_id,
            'runcloud_web_app_id' => null,
            'domain' => 'example.test',
            'version' => 'non-www',
            'archive_source' => 'runcloud',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('deployments', ['domain' => 'only-www.test', 'version' => 'www']);
        $this->getJson("/api/servers/{$server->id}/synced-domains")
            ->assertOk()
            ->assertJsonPath('total', 6);
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('initialDeployments', fn (array $deployments): bool => collect($deployments)->contains(
                fn (Deployment $deployment): bool => $deployment->domain === 'example.test' && $deployment->server?->is($server)
            ));
        Http::assertNothingSent();
    }

    public function test_website_sync_reports_a_failed_ssh_command_with_502_without_importing_partial_output(): void
    {
        Http::fake([]);
        Http::preventStrayRequests();
        $server = Server::factory()->create(['server_id' => 12345]);
        $this->fakeSshHostnames($server, 'example.test', exitStatus: 1);

        $this->actingAs($this->admin, 'sanctum')->postJson("/api/servers/{$server->id}/sync-websites")
            ->assertStatus(502)
            ->assertJsonPath('message', 'Could not sync websites over SSH. Check the server connection and NGINX configuration access.');

        $this->assertDatabaseEmpty('deployments');
        Http::assertNothingSent();
    }

    public function test_ssh_sync_command_can_link_primary_domains_from_runcloud_listing_pages(): void
    {
        Http::preventStrayRequests();
        Sleep::fake();
        config(['services.runcloud.api_token' => 'test-token']);
        $server = Server::factory()->create(['server_id' => 12345]);
        $existing = Deployment::create([
            'user_id' => $this->admin->id,
            'domain' => 'example.test',
            'server_id' => $server->server_id,
            'runcloud_web_app_id' => null,
            'version' => 'non-www',
            'status' => 'completed',
            'current_step' => 'runcloud_imported',
        ]);
        $this->fakeSshHostnames($server, 'example.test alias.test unmapped.test');
        $baseUrl = 'https://manage.runcloud.io/api/v3/servers/12345/webapps';
        Http::fake([
            "{$baseUrl}?page=1" => Http::response([
                'data' => [['id' => 1, 'name' => 'unmapped']],
                'meta' => ['pagination' => ['total_pages' => 2]],
            ]),
            "{$baseUrl}?page=2" => Http::response([
                'data' => [['id' => 2, 'name' => 'example-app', 'domains' => [
                    ['name' => 'alias.test', 'type' => 'alias'],
                    ['name' => 'www.example.test', 'type' => 'primary'],
                ]]],
                'meta' => ['pagination' => ['total_pages' => 2]],
            ]),
        ]);

        $this->artisan('servers:sync-domains-ssh', ['--server' => $server->server_id, '--link-runcloud' => true])
            ->expectsOutput('  1 RunCloud web app IDs linked.')
            ->assertSuccessful();

        $this->assertDatabaseHas('deployments', [
            'id' => $existing->id,
            'runcloud_web_app_id' => 2,
            'runcloud_web_app_name' => 'example-app',
        ]);
        $this->assertDatabaseHas('deployments', ['domain' => 'alias.test', 'runcloud_web_app_id' => null]);
        $this->assertDatabaseHas('deployments', ['domain' => 'unmapped.test', 'runcloud_web_app_id' => null]);
        Http::assertSentCount(2);
    }

    private function fakeSshHostnames(Server $server, string $output, int $attempts = 1, int $exitStatus = 0): void
    {
        $ssh = Mockery::mock(SSH2::class);
        $ssh->shouldReceive('exec')->times($attempts)->andReturn($output);
        $ssh->shouldReceive('isTimeout')->times($attempts)->andReturn(false);
        $ssh->shouldReceive('getExitStatus')->times($attempts)->andReturn($exitStatus);
        $ssh->shouldReceive('disconnect')->times($attempts);
        $this->mock(SftpConnectionFactory::class)
            ->shouldReceive('connectSsh')->with($server->ip_address, 10)->times($attempts)->andReturn($ssh);
    }

    public function test_admin_can_toggle_server_active_state(): void
    {
        $server = Server::factory()->create([
            'server_id' => 344845,
            'is_active' => true,
        ]);

        // Toggle to inactive
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/servers/{$server->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('message', 'Server deactivated.');

        $this->assertDatabaseHas('servers', [
            'id' => $server->id,
            'is_active' => false,
        ]);

        // Explicitly set to active
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/servers/{$server->id}/toggle-active", [
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('message', 'Server activated.');

        $this->assertDatabaseHas('servers', [
            'id' => $server->id,
            'is_active' => true,
        ]);
    }

    public function test_activating_a_server_deactivates_the_previously_active_server(): void
    {
        $previouslyActive = Server::factory()->create(['is_active' => true]);
        $server = Server::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/servers/{$server->id}/toggle-active", [
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertFalse($previouslyActive->fresh()->is_active);
        $this->assertTrue($server->fresh()->is_active);
        $this->assertSame(1, Server::query()->where('is_active', true)->count());
    }

    public function test_direct_create_or_delete_routes_are_not_available(): void
    {
        $server = Server::factory()->create();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/servers', ['name' => 'New Server'])
            ->assertStatus(405);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/servers/{$server->id}")
            ->assertStatus(405);
    }

    public function test_regular_user_can_list_only_active_servers(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $activeServer = Server::factory()->create(['is_active' => true]);
        Server::factory()->create(['is_active' => false]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/servers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeServer->id)
            ->assertJsonPath('data.0.is_active', true);
    }

    public function test_regular_user_cannot_manage_servers(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $server = Server::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/servers/sync')
            ->assertForbidden();

        $this->postJson("/api/servers/{$server->id}/sync-websites")
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/servers/{$server->id}/toggle-active")
            ->assertForbidden();
    }
}
