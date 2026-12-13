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
        $response->assertSee('Student submitted successfully.');
    }

    public function test_student_name_and_email_are_required(): void
    {
        $response = $this->from(route('students.create'))->post(route('students.store'), [
            'name' => '',
            'email' => '',
        ]);

        $response->assertRedirect(route('students.create'));
        $response->assertSessionHasErrors([
            'name' => 'Please enter the student\'s name.',
            'email' => 'Please enter the student\'s email address.',
        ]);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $response = $this->from(route('students.create'))->post(route('students.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'not-an-email',
        ]);

        $response->assertRedirect(route('students.create'));
        $response->assertSessionHasErrors([
            'email' => 'Please enter a valid email address.',
        ]);
        $response->assertSessionDoesntHaveErrors(['name']);
    }

    public function test_student_name_must_be_at_least_two_characters(): void
    {
        $response = $this->from(route('students.create'))->post(route('students.store'), [
            'name' => 'A',
            'email' => 'ada@example.com',
        ]);

        $response->assertRedirect(route('students.create'));
        $response->assertSessionHasErrors([
            'name' => 'The student\'s name must be at least 2 characters.',
        ]);
    }

    public function test_student_form_preserves_old_input_after_validation_failure(): void
    {
        $response = $this->followingRedirects()
            ->from(route('students.create'))
            ->post(route('students.store'), [
                'name' => 'Ada Lovelace',
                'email' => 'not-an-email',
            ]);

        $response->assertStatus(200);
        $response->assertViewIs('students.create');
        $response->assertSee('value="Ada Lovelace"', false);
        $response->assertSee('value="not-an-email"', false);
        $response->assertSee('Please enter a valid email address.');
        $response->assertDontSee('Student submitted successfully.');
    }
}
