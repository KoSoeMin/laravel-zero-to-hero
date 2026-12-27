<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectPageQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_query_count_is_constant_as_projects_tasks_and_members_grow(): void
    {
        $student = User::factory()->student()->create();
        $firstProject = Project::factory()->for($student)->create(['name' => 'First Project']);
        Task::factory()->for($firstProject)->count(2)->create();
        $member = User::factory()->student()->create();
        $firstProject->members()->attach($member);

        $this->actingAs($student);

        [$firstResponse, $firstQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.index'))
        );
        $firstResponse->assertOk()->assertSee('First Project');

        $secondProject = Project::factory()->for($student)->create(['name' => 'Second Project']);
        Task::factory()->for($secondProject)->count(3)->create();

        $otherOwner = User::factory()->student()->create();
        $sharedProject = Project::factory()->for($otherOwner)->create(['name' => 'Shared Project']);
        $sharedProject->members()->attach([$student->id, $member->id]);
        Task::factory()->for($sharedProject)->count(2)->create();

        $this->actingAs($student);

        [$secondResponse, $secondQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.index'))
        );
        $secondResponse->assertOk()
            ->assertSee('First Project')
            ->assertSee('Second Project')
            ->assertSee('Shared Project');

        $this->assertSame(3, count($firstQueryLog));
        $this->assertSame(3, count($secondQueryLog));
    }

    public function test_detail_query_count_is_constant_as_members_and_tasks_grow(): void
    {
        $owner = User::factory()->student()->create();
        $viewer = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create(['name' => 'Query Count Project']);
        $firstMember = User::factory()->student()->create();
        $project->members()->attach([$viewer->id, $firstMember->id]);
        Task::factory()->for($project)->todo()->create();
        Task::factory()->for($project)->done()->create();

        $this->actingAs($viewer);

        [$firstResponse, $firstQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.show', $project))
        );
        $firstResponse->assertOk()->assertSee('Query Count Project');

        $moreMembers = User::factory()->student()->count(4)->create();
        $project->members()->attach($moreMembers);
        Task::factory()->for($project)->count(6)->create();

        $this->actingAs($viewer);

        [$secondResponse, $secondQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.show', $project))
        );
        $secondResponse->assertOk()->assertSee('Query Count Project');

        $this->assertSame(4, count($firstQueryLog));
        $this->assertSame(4, count($secondQueryLog));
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
