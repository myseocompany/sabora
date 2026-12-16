<?php

namespace App\Console\Commands;

use App\Enums\RoleSlug;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateOwnerCommand extends Command
{
    protected $signature = 'sabora:create-owner {--restaurant=} {--branch=Principal} {--name=} {--email=}';

    protected $description = 'Crea el restaurante, su sucursal y el usuario propietario (sin credenciales demo).';

    public function handle(): int
    {
        $restaurant = $this->option('restaurant') ?: $this->ask('Nombre del restaurante');
        $name = $this->option('name') ?: $this->ask('Nombre del propietario');
        $email = strtolower((string) ($this->option('email') ?: $this->ask('Correo del propietario')));
        $password = $this->secret('Contrasena (minimo 12 caracteres)');

        $validator = Validator::make(
            ['restaurant' => $restaurant, 'name' => $name, 'email' => $email, 'password' => $password],
            [
                'restaurant' => ['required', 'string', 'max:120'],
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->callSilent('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

        DB::transaction(function () use ($restaurant, $name, $email, $password): void {
            $tenant = Tenant::query()->create(['name' => $restaurant, 'is_active' => true]);
            $branch = Branch::query()->create([
                'tenant_id' => $tenant->id,
                'name' => (string) $this->option('branch'),
                'is_active' => true,
            ]);

            $owner = User::query()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $role = Role::query()->where('slug', RoleSlug::TenantAdmin->value)->firstOrFail();
            $owner->roles()->sync([$role->id => ['tenant_id' => $tenant->id]]);
        });

        $this->info("Propietario {$email} creado.");

        return self::SUCCESS;
    }
}
