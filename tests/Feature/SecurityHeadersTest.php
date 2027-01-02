<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_security_policy_uses_a_nonce_for_inline_scripts(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk();

        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertIsString($policy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
        $this->assertStringContainsString("script-src-attr 'unsafe-inline'", $policy);
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-([A-Za-z0-9+\/=]+)'/", $policy);

        preg_match("/'nonce-([^']+)'/", $policy, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $response->assertSee('nonce="'.$matches[1].'"', false);
    }

    public function test_sensitive_admin_routes_reject_non_admin_roles(): void
    {
        foreach (['staf', 'guru', 'wali', 'siswa'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('admin.finance.index'))
                ->assertForbidden();

            $this->get(route('admin.users.index'))->assertForbidden();
        }
    }
}
