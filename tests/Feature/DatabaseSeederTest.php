<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeEnvironments(): array
    {
        return [
            'production' => ['production'],
            'staging' => ['staging'],
        ];
    }

    #[DataProvider('unsafeEnvironments')]
    public function test_database_seeder_refuses_to_run_in_unsafe_environments_even_when_forced(string $environment): void
    {
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = $environment;

            $this->artisan('db:seed', ['--force' => true])->run();
            $this->fail('The database seeder should not run outside local and testing environments.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'DatabaseSeeder is disabled outside the local and testing environments.',
                $exception->getMessage(),
            );
            $this->assertStringContainsString('php artisan admin:create', $exception->getMessage());
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_database_seeder_creates_deterministic_student_and_admin_accounts(): void
    {
        $this->seed();

        $student = User::query()->where('email', 'test@example.com')->firstOrFail();
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('Test Student', $student->name);
        $this->assertSame(UserRole::Student, $student->role);
        $this->assertSame('Admin User', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password', $student->password));
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertSame(2, User::query()->count());
    }

    public function test_repeated_seeding_synchronizes_identity_and_preserves_passwords(): void
    {
        $this->seed();
        $student = User::query()->where('email', 'test@example.com')->firstOrFail();
        $student->forceFill([
            'name' => 'Changed Name',
            'role' => UserRole::Admin,
            'password' => 'custom-password',
        ])->save();
        $originalPasswordHash = $student->fresh()->password;

        $this->seed();

        $student->refresh();

        $this->assertSame('Test Student', $student->name);
        $this->assertSame(UserRole::Student, $student->role);
        $this->assertSame($originalPasswordHash, $student->password);
        $this->assertTrue(Hash::check('custom-password', $student->password));
        $this->assertSame(2, User::query()->count());
        $this->assertSame(1, User::query()->where('email', 'test@example.com')->count());
        $this->assertSame(1, User::query()->where('email', 'admin@example.com')->count());
    }
}
