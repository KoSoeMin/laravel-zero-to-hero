<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentFormTest extends TestCase
{
    public function test_student_create_page_loads(): void
    {
        $response = $this->get(route('students.create'));

        $response->assertStatus(200);
        $response->assertSee('Name');
        $response->assertSee('Email');
    }

    public function test_student_can_be_submitted(): void
    {
        $response = $this->post(route('students.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Ada Lovelace');
        $response->assertSee('ada@example.com');
    }

    public function test_student_name_and_email_are_required(): void
    {
        $response = $this->from(route('students.create'))->post(route('students.store'), [
            'name' => '',
            'email' => '',
        ]);

        $response->assertRedirect(route('students.create'));
        $response->assertSessionHasErrors(['name', 'email']);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $response = $this->from(route('students.create'))->post(route('students.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'not-an-email',
        ]);

        $response->assertRedirect(route('students.create'));
        $response->assertSessionHasErrors(['email']);
        $response->assertSessionDoesntHaveErrors(['name']);
    }
}
