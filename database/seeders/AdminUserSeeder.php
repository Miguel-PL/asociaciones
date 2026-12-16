<?php

namespace Database\Seeders;

use App\Models\User;
use App\Sites\SiteManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Crea las cuentas de administracion.
     *
     * Dos tipos:
     *
     * - Una por sitio. Cada panel solo acepta cuentas de su asociacion, asi
     *   que cada sitio necesita la suya. El correo sale de admin_email en el
     *   site.php de cada sitio.
     * - La de administracion de la plataforma, que entra en todos los paneles
     *   y no pertenece a ninguna asociacion. Se crea siempre, porque sin ella
     *   no habria forma de corregir una instalacion en la que se haya
     *   bloqueado el acceso.
     *
     * Los valores llegan desde config/admin.php, que los carga del entorno al
     * iniciar Laravel y permite utilizarlos aunque la configuracion este en
     * cache.
     */
    public function run(): void
    {
        $name = config('admin.account.name', 'Administracion');
        $password = $this->requiredSecret(config('admin.account.password'), 'ADMIN_PASSWORD');
        $superadmin = [
            'email' => $this->requiredEmail(config('admin.superadmin.email'), 'SUPERADMIN_EMAIL'),
            'name' => config('admin.superadmin.name') ?: "{$name} general",
            'password' => $this->requiredSecret(config('admin.superadmin.password'), 'SUPERADMIN_PASSWORD'),
        ];

        $sites = app(SiteManager::class);
        $accounts = [];

        foreach ($sites->enabled() as $slug => $site) {
            $email = $site->adminEmail;

            if (! filled($email) && ! app()->environment('production')) {
                $email = "{$slug}@asociaciones.test";
            }

            $accounts[] = [
                'slug' => $slug,
                'site' => $site,
                'email' => $this->requiredEmail($email, "admin_email for {$slug}"),
            ];
        }

        foreach ($accounts as $account) {
            $slug = $account['slug'];
            $site = $account['site'];

            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'site_id' => $slug,
                    'name' => "{$name} - {$site->name}",
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ],
            );
        }

        $this->superadmin($superadmin);
    }

    /**
     * Administracion de toda la plataforma.
     *
     * site_id queda vacio a proposito: la cuenta no es de ninguna asociacion,
     * asi que dentro de cada panel ve el contenido de ese sitio. El acceso a
     * los paneles depende de is_super_admin y no de site_id.
     */
    protected function superadmin(array $account): void
    {
        User::query()->updateOrCreate(
            ['email' => $account['email']],
            [
                'is_super_admin' => true,
                'site_id' => null,
                'name' => $account['name'],
                'password' => Hash::make($account['password']),
                'email_verified_at' => now(),
            ],
        );
    }

    private function requiredSecret(mixed $secret, string $variable): string
    {
        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException("Define {$variable} antes de crear las cuentas de administración.");
        }

        return $secret;
    }

    private function requiredEmail(mixed $email, string $setting): string
    {
        $email = is_string($email) ? trim($email) : '';

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Configura un correo válido en {$setting} antes de crear las cuentas de administración.");
        }

        if (app()->environment('production') && str_ends_with(strtolower($email), '@asociaciones.test')) {
            throw new RuntimeException("El correo de {$setting} no puede usar @asociaciones.test en producción.");
        }

        return $email;
    }
}
