<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentMethodSpoofingTest extends TestCase
{
    public function test_method_demo_page_displays_csrf_token_and_all_method_directives(): void
    {
        $response = $this->get(route('students.edit', 1));

        $response->assertOk();
        $response->assertSee('name="_token"', false);
        $response->assertSee('name="_method" value="PUT"', false);
        $response->assertSee('name="_method" value="PATCH"', false);
        $response->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_put_request_reaches_update_route(): void
    {
        $response = $this->put(route('students.update', 1));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PUT']);
    }

    public function test_patch_request_reaches_update_route(): void
    {
        $response = $this->patch(route('students.update', 1));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PATCH']);
    }

    public function test_delete_request_reaches_destroy_route(): void
    {
        $response = $this->delete(route('students.destroy', 1));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'DELETE']);
        $response->assertSee('No records were created, changed, or deleted.');
    }

    public function test_put_method_is_spoofed_via_post_with_method_field(): void
    {
        $response = $this->post(route('students.update', 1), [
            '_method' => 'PUT',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PUT']);
    }

    public function test_patch_method_is_spoofed_via_post_with_method_field(): void
    {
        $response = $this->post(route('students.update', 1), [
            '_method' => 'PATCH',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PATCH']);
    }

    public function test_delete_method_is_spoofed_via_post_with_method_field(): void
    {
        $response = $this->post(route('students.destroy', 1), [
            '_method' => 'DELETE',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'DELETE']);
        $response->assertSee('No records were created, changed, or deleted.');
    }
}
