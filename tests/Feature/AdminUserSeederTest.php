<?php

namespace Tests\Feature;

use App\Models\User;
use App\Sites\SiteManager;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uses_cached_admin_configuration_instead_of_runtime_environment_values(): void
    {
        config([
            'admin.account.name' => 'Administración configurada',
            'admin.account.password' => 'config-admin-password',
            'admin.superadmin.email' => 'plataforma@example.com',
            'admin.superadmin.name' => 'Administración de plataforma',
            'admin.superadmin.password' => 'config-superadmin-password',
            'sites.enabled.caudete-se-mueve' => true,
            'sites.enabled.miradas-violetas' => false,
        ]);
        app(SiteManager::class)->flush();

        $this->withoutAdminEnvironmentVariables(function (): void {
            $this->seed(AdminUserSeeder::class);
        });

        $this->assertSame(
            'webcaudetesemueve@gmail.com',
            app(SiteManager::class)->get('caudete-se-mueve')?->adminEmail,
        );

        $admin = User::query()->where('email', 'webcaudetesemueve@gmail.com')->sole();
        $this->assertSame('caudete-se-mueve', $admin->site_id);
        $this->assertSame('Administración configurada - Caudete Se Mueve', $admin->name);
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertTrue(Hash::check('config-admin-password', $admin->password));

        $superadmin = User::query()->where('email', 'plataforma@example.com')->sole();
        $this->assertNull($superadmin->site_id);
        $this->assertTrue($superadmin->isSuperAdmin());
        $this->assertSame('Administración de plataforma', $superadmin->name);
        $this->assertTrue(Hash::check('config-superadmin-password', $superadmin->password));
        $this->assertSame(2, User::query()->count());
    }

    public function test_production_does_not_fall_back_to_test_admin_emails_or_create_partial_accounts(): void
    {
        $this->app->instance('env', 'production');
        config([
            'app.env' => 'production',
            'admin.account.name' => 'Administración',
            'admin.account.password' => 'configured-password',
            'admin.superadmin.email' => null,
            'admin.superadmin.password' => 'configured-password',
            'sites.enabled.caudete-se-mueve' => true,
            'sites.enabled.miradas-violetas' => false,
        ]);
        app(SiteManager::class)->flush();

        try {
            $this->seed(AdminUserSeeder::class);
            $this->fail('Se esperaba una excepción si falta el correo de superadministración en producción.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SUPERADMIN_EMAIL', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'admin@asociaciones.test']);
        $this->assertDatabaseMissing('users', ['email' => 'caudete-se-mueve@asociaciones.test']);
    }

    private function withoutAdminEnvironmentVariables(callable $callback): mixed
    {
        $keys = [
            'ADMIN_PASSWORD',
            'ADMIN_NAME',
            'SUPERADMIN_EMAIL',
            'SUPERADMIN_NAME',
            'SUPERADMIN_PASSWORD',
        ];
        $saved = [];

        foreach ($keys as $key) {
            $saved[$key] = [
                'process' => getenv($key),
                'env_exists' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'server_exists' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
            ];

            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        try {
            return $callback();
        } finally {
            foreach ($saved as $key => $values) {
                if ($values['process'] === false) {
                    putenv($key);
                } else {
                    putenv($key.'='.$values['process']);
                }

                if ($values['env_exists']) {
                    $_ENV[$key] = $values['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($values['server_exists']) {
                    $_SERVER[$key] = $values['server'];
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }
    }
}
