<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DemoStudentResourceTest extends TestCase
{
    public function test_demo_resource_registers_all_seven_routes(): void
    {
        foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
            $this->assertTrue(
                Route::has("demo.students.{$action}"),
                "Missing demo.students.{$action} route."
            );
        }
    }

    public function test_index_lists_demo_students(): void
    {
        $response = $this->get(route('demo.students.index'));

        $response->assertOk();
        $response->assertSee('Ada Lovelace');
        $response->assertSee('Grace Hopper');
    }

    public function test_create_page_loads(): void
    {
        $response = $this->get(route('demo.students.create'));

        $response->assertOk();
        $response->assertSee('Name');
        $response->assertSee('Email');
        $response->assertSee('name="_token"', false);
    }

    public function test_store_validates_and_saves_nothing(): void
    {
        $response = $this->post(route('demo.students.store'), [
            'name' => 'Katherine Johnson',
            'email' => 'katherine@example.com',
        ]);

        $response->assertOk();
        $response->assertSee('Katherine Johnson');
        $response->assertSee('No record was saved.');
    }

    public function test_store_requires_name_and_email(): void
    {
        $response = $this->from(route('demo.students.create'))
            ->post(route('demo.students.store'), [
                'name' => '',
                'email' => '',
            ]);

        $response->assertRedirect(route('demo.students.create'));
        $response->assertSessionHasErrors(['name', 'email']);
    }

    public function test_show_resolves_bound_demo_student(): void
    {
        $response = $this->get(route('demo.students.show', 1));

        $response->assertOk();
        $response->assertSee('Ada Lovelace');
        $response->assertSee('ada@example.com');
    }

    public function test_show_returns_not_found_for_unknown_demo_student(): void
    {
        $this->get(route('demo.students.show', 999))->assertNotFound();
    }

    public function test_edit_form_is_prefilled_from_route_binding(): void
    {
        $response = $this->get(route('demo.students.edit', 2));

        $response->assertOk();
        $response->assertSee('value="Grace Hopper"', false);
        $response->assertSee('value="grace@example.com"', false);
        $response->assertSee('name="_method" value="PUT"', false);
        $response->assertSee('name="_method" value="PATCH"', false);
        $response->assertSee('name="_method" value="DELETE"', false);
        $response->assertSee('id="patch-name"', false);
        $response->assertSee('Send PATCH Request');
    }

    public function test_put_request_reaches_update_and_changes_nothing(): void
    {
        $response = $this->put(route('demo.students.update', 1), [
            'name' => 'Ada King',
            'email' => 'ada.king@example.com',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PUT']);
        $response->assertSee('No record was changed.');
        $response->assertSee('Ada King');
    }

    public function test_patch_request_reaches_update(): void
    {
        $response = $this->patch(route('demo.students.update', 1), [
            'name' => 'Ada King',
            'email' => 'ada.king@example.com',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PATCH']);
    }

    public function test_update_is_spoofed_from_post_with_method_field(): void
    {
        $response = $this->post(route('demo.students.update', 1), [
            '_method' => 'PUT',
            'name' => 'Ada King',
            'email' => 'ada.king@example.com',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PUT']);
    }

    public function test_patch_is_spoofed_from_post_with_method_field(): void
    {
        $response = $this->post(route('demo.students.update', 1), [
            '_method' => 'PATCH',
            'name' => 'Ada King',
            'email' => 'ada.king@example.com',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'PATCH']);
        $response->assertSee('No record was changed.');
    }

    public function test_delete_request_reaches_destroy_and_deletes_nothing(): void
    {
        $response = $this->delete(route('demo.students.destroy', 1));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'DELETE']);
        $response->assertSee('No record was deleted.');
    }

    public function test_delete_is_spoofed_from_post_with_method_field(): void
    {
        $response = $this->post(route('demo.students.destroy', 1), [
            '_method' => 'DELETE',
        ]);

        $response->assertOk();
        $response->assertSeeTextInOrder(['Detected HTTP method', 'DELETE']);
        $response->assertSee('No record was deleted.');
    }

    public function test_existing_student_route_names_remain_available(): void
    {
        foreach (['students.create', 'students.store', 'students.edit', 'students.update', 'students.destroy'] as $name) {
            $this->assertTrue(Route::has($name), "Missing existing route: {$name}");
        }

        $this->assertTrue(Route::has('home'));
    }
}
