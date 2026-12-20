<?php

namespace Database\Seeders;

use App\Auth\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * People for the developer computer only (`php artisan db:seed`). On the host the first admin is invited by the
 * one-time install job instead (docs/decisions.md), and nobody sets a password for somebody else.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('These people with known passwords are for the developer computer only.');
        }

        // The admin sets up an authenticator app at the first sign-in, as on the host.
        $this->person('Local Admin', 'admin@dbaas.test', 'local-admin-password', Role::Admin);
        $this->person('Local Editor', 'editor@dbaas.test', 'local-editor-password', Role::Editor);
        // Only the password-reset browser test uses this person: a reset signs a person out everywhere, which would
        // end the local editor's session in the middle of another test.
        $this->person('Reset Tester', 'reset-tester@dbaas.test', 'local-reset-tester-password', Role::Editor);
    }

    private function person(string $name, string $email, string $password, Role $role): void
    {
        $person = User::query()->firstOrNew(['email' => $email]);
        $person->forceFill(['name' => $name, 'password' => $password, 'role' => $role, 'email_verified_at' => now()]);
        $person->save();
    }
}
