<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'DatabaseSeeder is disabled outside the local and testing environments. Use `php artisan admin:create` to create an administrator.'
            );
        }

        $this->seedAccount('test@example.com', 'Test Student', UserRole::Student);
        $this->seedAccount('admin@example.com', 'Admin User', UserRole::Admin);
    }

    /**
     * Create the account or synchronize its name and role while preserving its password.
     */
    private function seedAccount(string $email, string $name, UserRole $role): void
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $attributes = [
            'name' => $name,
            'role' => $role,
        ];

        if (! $user->exists) {
            $attributes['password'] = 'password';
            $attributes['email_verified_at'] = now();
        }

        $user->forceFill($attributes)->save();
    }
}
