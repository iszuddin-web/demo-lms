<?php

use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('guests are redirected to the login page', function () {
    $this->get(route('admin.index'))->assertRedirect(route('login'));
});

test('every phase 0 screen renders', function (string $routeName, array $parameters, string $expectedText) {
    $this->actingAs($this->user)
        ->get(route($routeName, $parameters))
        ->assertOk()
        ->assertSee($expectedText, escape: false);
})->with(previewPages());

test('every phase 0 screen renders in each preview role', function (string $role) {
    foreach (previewPages() as [$routeName, $parameters]) {
        $this->actingAs($this->user)
            ->withSession(['preview_role' => $role])
            ->get(route($routeName, $parameters))
            ->assertOk();
    }
})->with(['student', 'teacher', 'admin']);

test('unknown courses and lessons return 404', function () {
    $this->actingAs($this->user)
        ->get(route('courses.show', 'does-not-exist'))
        ->assertNotFound();

    $this->actingAs($this->user)
        ->get(route('lessons.show', ['course' => 'getting-started-with-laravel', 'lesson' => 99]))
        ->assertNotFound();
});

test('lessons for courses you are not enrolled in are locked', function () {
    $this->actingAs($this->user)
        ->get(route('lessons.show', ['course' => 'modern-css-layouts', 'lesson' => 1]))
        ->assertOk()
        ->assertSee('This lesson is locked');
});

test('the preview role changes the navigation and dashboard variant', function () {
    $this->actingAs($this->user)
        ->withSession(['preview_role' => 'teacher'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Published courses')
        ->assertSee('Teaching');
});

test('the preview role can reach the admin screens', function () {
    $this->actingAs($this->user)
        ->withSession(['preview_role' => 'admin'])
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Invite user')
        ->assertDontSee('Admins only');
});

test('the preview switcher stores the role in the session', function () {
    $this->actingAs($this->user);

    Livewire::test('preview-bar')
        ->set('role', 'teacher')
        ->assertRedirect();

    expect(session('preview_role'))->toBe('teacher');
});

test('the lesson list links to the add lesson screen', function () {
    $this->actingAs($this->user)
        ->withSession(['preview_role' => 'teacher'])
        ->get(route('teach.courses.lessons.index', 'getting-started-with-laravel'))
        ->assertOk()
        ->assertSee(route('teach.courses.lessons.create', 'getting-started-with-laravel'), escape: false);
});

test('the owning teacher can add a lesson', function () {
    $this->actingAs($this->user)
        ->withSession(['preview_role' => 'teacher'])
        ->get(route('teach.courses.lessons.create', 'getting-started-with-laravel'))
        ->assertOk()
        ->assertSee('Where this lesson goes')
        ->assertDontSee('Only the course teacher can add lessons')
        ->assertDontSee('disabled="disabled"', escape: false);
});

test('everyone else sees a read-only add lesson screen', function (string $role, string $course) {
    $this->actingAs($this->user)
        ->withSession(['preview_role' => $role])
        ->get(route('teach.courses.lessons.create', $course))
        ->assertOk()
        ->assertSee('Only the course teacher can add lessons')
        ->assertSee('disabled="disabled"', escape: false);
})->with([
    'student' => ['student', 'getting-started-with-laravel'],
    'other teacher' => ['teacher', 'modern-css-layouts'],
]);

test('adding a lesson to an unknown course returns 404', function () {
    $this->actingAs($this->user)
        ->get(route('teach.courses.lessons.create', 'does-not-exist'))
        ->assertNotFound();
});

test('the preview UI can be disabled by config', function () {
    config(['app.ui_preview' => false]);

    $this->actingAs($this->user)
        ->withSession(['preview_role' => 'admin'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('UI preview — nothing is saved')
        ->assertDontSee('Admin overview');
});

/**
 * Every screen in the Phase 0 build, with the text that proves the right page rendered.
 *
 * @return array<string, array{string, array<string, mixed>, string}>
 */
function previewPages(): array
{
    return [
        'dashboard' => ['dashboard', [], 'Continue learning'],
        'catalog' => ['courses.index', [], 'Browse courses'],
        'course' => ['courses.show', ['course' => 'getting-started-with-laravel'], 'Getting Started with Laravel'],
        'lesson' => ['lessons.show', ['course' => 'getting-started-with-laravel', 'lesson' => 4], 'Blade Templates'],
        'my learning' => ['learning.index', [], 'My learning'],
        'teacher courses' => ['teach.courses.index', [], 'My courses'],
        'create course' => ['teach.courses.create', [], 'Create course'],
        'edit course' => ['teach.courses.edit', ['course' => 'getting-started-with-laravel'], 'Course details'],
        'course lessons' => ['teach.courses.lessons.index', ['course' => 'getting-started-with-laravel'], 'Lesson order'],
        'add lesson' => ['teach.courses.lessons.create', ['course' => 'getting-started-with-laravel'], 'Lesson content'],
        'admin overview' => ['admin.index', [], 'Admin overview'],
        'admin users' => ['admin.users.index', [], 'Invite user'],
        'admin courses' => ['admin.courses.index', [], 'All courses'],
    ];
}
