<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;

/** Creates the first Super Administrator from .env. Never resets an existing admin's password. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('admin.bootstrap.name');
        $email = strtolower(trim((string) config('admin.bootstrap.email')));
        $password = (string) config('admin.bootstrap.password');

        if (! Role::where('name', AdminRole::SuperAdministrator->value)->where('guard_name', AdminRole::GUARD)->exists()) {
            throw new RuntimeException('Roles are missing. Run: php artisan db:seed --class=PermissionSeeder');
        }

        $existing = Admin::withTrashed()->where('email', $email)->first();

        if ($existing) {
            // Never touch the password. Only make sure the account is usable and has the role.
            $existing->forceFill(['status' => 'active'])->save();
            $existing->assignRole(AdminRole::SuperAdministrator->value);
            $this->command?->info("Admin {$email} already exists. Password left unchanged.");

            return;
        }

        if ($email === '' || $password === '') {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding the first admin.');
        }

        Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name'     => ['required', 'string', 'max:120'],
                'email'    => ['required', 'email', 'max:190'],
                'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]
        )->validate();

        // One main admin only: do not silently create a second one when ADMIN_EMAIL changes.
        if (Admin::query()->exists()) {
            $this->command?->warn("Other admins already exist, so {$email} was NOT created. Create more admins from the admin panel.");

            return;
        }

        $admin = new Admin();
        $admin->forceFill([
            'name'                 => $name,
            'email'                => $email,
            'password'             => $password,        // hashed by the model cast
            'status'               => 'active',
            'email_verified_at'    => now(),
            'password_changed_at'  => now(),
            'must_change_password' => true,
        ])->save();

        $admin->assignRole(AdminRole::SuperAdministrator->value);

        $this->command?->info("Super Administrator created: {$email}");
        $this->command?->warn('Delete ADMIN_PASSWORD from .env now. It is only used the first time.');
    }
}