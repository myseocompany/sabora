<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles y permisos: siempre (son necesarios para operar).
        $this->call(RolesAndPermissionsSeeder::class);

        // Demo: solo en local/testing o con autorizacion explicita.
        if (app()->environment(['local', 'testing']) || config('sabora.allow_demo_seed')) {
            if (app()->isProduction()) {
                throw new RuntimeException('El seeder demo esta deshabilitado en produccion.');
            }

            $this->call(DemoSeeder::class);
        }
    }
}
