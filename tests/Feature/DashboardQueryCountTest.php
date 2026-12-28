<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_query_count_stays_constant_as_projects_tasks_and_members_grow(): void
    {
        $student = User::factory()->student()->create();
        $firstProject = Project::factory()->for($student)->create([
            'name' => 'First Dashboard Project',
        ]);
        Task::factory()->for($firstProject)->assignedTo($student)->create();
        $member = User::factory()->student()->create();
        $firstProject->members()->attach($member);

        $this->actingAs($student);

        [$firstResponse, $firstQueryLog] = $this->captureQueries(
            fn () => $this->get(route('dashboard'))
        );
        $firstResponse->assertOk()->assertSee('First Dashboard Project');

        $secondProject = Project::factory()->for($student)->create([
            'name' => 'Second Dashboard Project',
        ]);
        Task::factory()->for($secondProject)->assignedTo($student)->count(3)->create();

        $sharedOwner = User::factory()->student()->create();
        $sharedProject = Project::factory()->for($sharedOwner)->create([
            'name' => 'Shared Dashboard Project',
        ]);
        $sharedProject->members()->attach($student);
        Task::factory()->for($sharedProject)->count(2)->create();
        $moreMembers = User::factory()->student()->count(2)->create();
        $sharedProject->members()->attach($moreMembers->pluck('id')->all());

        $this->actingAs($student);

        [$secondResponse, $secondQueryLog] = $this->captureQueries(
            fn () => $this->get(route('dashboard'))
        );
        $secondResponse->assertOk()
            ->assertSee('First Dashboard Project')
            ->assertSee('Second Dashboard Project')
            ->assertSee('Shared Dashboard Project');

        $this->assertSame(6, count($firstQueryLog));
        $this->assertSame(6, count($secondQueryLog));
    }

    private function captureQueries(callable $query): array
    {
        $connection = DB::connection();
        $wasLogging = $connection->logging();

        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $result = $query();
            $queryLog = $connection->getQueryLog();
        } finally {
            $connection->flushQueryLog();

            if (! $wasLogging) {
                $connection->disableQueryLog();
            }
        }

        return [$result, $queryLog];
    }
}
