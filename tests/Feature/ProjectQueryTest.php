<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_where_filters_projects_by_status(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Pending One', 'status' => 'pending'],
            ['name' => 'Pending Two', 'status' => 'pending'],
            ['name' => 'Completed', 'status' => 'completed'],
        ]);

        $projects = Project::where('status', 'pending')->get();

        $this->assertCount(2, $projects);
        $this->assertTrue($projects->every(fn (Project $project): bool => $project->status === 'pending'));
    }

    public function test_multiple_where_conditions_use_and_logic(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Alpha', 'status' => 'pending'],
            ['name' => 'Alpha', 'status' => 'completed'],
            ['name' => 'Beta', 'status' => 'pending'],
        ]);

        $projects = Project::where('name', 'Alpha')
            ->where('status', 'pending')
            ->get();

        $this->assertCount(1, $projects);
        $this->assertSame('Alpha', $projects->first()->name);
        $this->assertSame('pending', $projects->first()->status);
    }

    public function test_or_where_returns_projects_matching_either_status(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Pending', 'status' => 'pending'],
            ['name' => 'In Progress', 'status' => 'in_progress'],
            ['name' => 'Completed', 'status' => 'completed'],
        ]);

        $projects = Project::where('status', 'pending')
            ->orWhere('status', 'completed')
            ->get();

        $this->assertCount(2, $projects);
        $this->assertEqualsCanonicalizing(
            ['pending', 'completed'],
            $projects->pluck('status')->all()
        );
    }

    public function test_grouped_where_combines_and_with_or_conditions(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Alpha', 'status' => 'pending'],
            ['name' => 'Beta', 'status' => 'completed'],
            ['name' => 'Alpha', 'status' => 'completed'],
            ['name' => 'Beta', 'status' => 'pending'],
        ]);

        $projects = Project::where('name', 'Alpha')
            ->where(function ($query): void {
                $query->where('status', 'pending')
                    ->orWhere('status', 'completed');
            })
            ->get();

        $this->assertCount(2, $projects);
        $this->assertTrue($projects->every(fn (Project $project): bool => $project->name === 'Alpha'));
    }

    public function test_latest_returns_projects_in_newest_first_order(): void
    {
        $user = User::factory()->create();
        $oldest = $user->projects()->create(['name' => 'Oldest']);
        $middle = $user->projects()->create(['name' => 'Middle']);
        $newest = $user->projects()->create(['name' => 'Newest']);

        $oldest->created_at = now()->subMinutes(3);
        $oldest->save();
        $middle->created_at = now()->subMinutes(2);
        $middle->save();
        $newest->created_at = now()->subMinute();
        $newest->save();

        $projects = Project::latest()->get();

        $this->assertSame(
            ['Newest', 'Middle', 'Oldest'],
            $projects->pluck('name')->all()
        );
    }

    public function test_limit_returns_only_two_projects(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'One'],
            ['name' => 'Two'],
            ['name' => 'Three'],
        ]);

        $projects = Project::limit(2)->get();

        $this->assertCount(2, $projects);
    }

    public function test_where_in_returns_projects_with_either_status(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Pending', 'status' => 'pending'],
            ['name' => 'Done', 'status' => 'done'],
            ['name' => 'In Progress', 'status' => 'in_progress'],
        ]);

        $projects = Project::whereIn('status', ['pending', 'done'])->get();

        $this->assertCount(2, $projects);
        $this->assertEqualsCanonicalizing(
            ['pending', 'done'],
            $projects->pluck('status')->all()
        );
    }

    public function test_where_not_excludes_projects_with_done_status(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Pending', 'status' => 'pending'],
            ['name' => 'Done', 'status' => 'done'],
            ['name' => 'Completed', 'status' => 'completed'],
        ]);

        $projects = Project::whereNot('status', 'done')->get();

        $this->assertCount(2, $projects);
        $this->assertFalse($projects->contains(fn (Project $project): bool => $project->status === 'done'));
    }

    public function test_where_like_filters_project_names_by_keyword(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Laravel Basics'],
            ['name' => 'Advanced Laravel'],
            ['name' => 'Vue Fundamentals'],
        ]);

        $projects = Project::where('name', 'like', '%Laravel%')->get();

        $this->assertCount(2, $projects);
        $this->assertTrue($projects->every(fn (Project $project): bool => str_contains($project->name, 'Laravel')));
    }

    public function test_paginate_returns_at_most_ten_projects_per_page(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany(
            collect(range(1, 15))->map(fn (int $i): array => ['name' => "Project {$i}"])->all()
        );

        $projects = Project::orderBy('id')->paginate(10);

        $this->assertCount(10, $projects->items());
        $this->assertSame(10, $projects->perPage());
    }

    public function test_pagination_metadata_reports_correct_total_and_last_page(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany(
            collect(range(1, 25))->map(fn (int $i): array => ['name' => "Project {$i}"])->all()
        );

        $projects = Project::orderBy('id')->paginate(10);

        $this->assertSame(25, $projects->total());
        $this->assertSame(3, $projects->lastPage());
        $this->assertSame(1, $projects->currentPage());
    }

    public function test_second_page_returns_next_projects_without_duplicates(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany(
            collect(range(1, 25))->map(fn (int $i): array => ['name' => "Project {$i}"])->all()
        );

        $firstPage = Project::orderBy('id')->paginate(10, ['*'], 'page', 1);
        $secondPage = Project::orderBy('id')->paginate(10, ['*'], 'page', 2);

        $firstIds = collect($firstPage->items())->pluck('id');
        $secondIds = collect($secondPage->items())->pluck('id');

        $this->assertCount(10, $secondIds);
        $this->assertSame(2, $secondPage->currentPage());
        $this->assertEmpty($firstIds->intersect($secondIds)->all());
        $this->assertSame(range(11, 20), $secondIds->all());
    }
}
