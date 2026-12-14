<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'role' => PreviewData::role(),
            'user' => PreviewData::currentUser(),
            'enrolled' => PreviewData::enrolledCourses(),
            'taught' => PreviewData::taughtCourses(),
            'stats' => PreviewData::stats(),
            'recentUsers' => PreviewData::recentUsers(5),
            'recentCourses' => array_slice(PreviewData::courses(), 0, 4),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        :title="$role === 'admin' ? __('System overview') : __('Welcome back, :name', ['name' => explode(' ', $user['name'])[0]])"
        :subtitle="$role === 'admin'
            ? __('Everything across the platform at a glance.')
            : __('Here is what is happening in your learning today.')"
    />

    @if ($role === 'student')
        <flux:card class="overflow-hidden p-0">
            <div class="flex flex-col gap-6 p-6 md:flex-row md:items-center md:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.play class="size-6 text-zinc-700 dark:text-zinc-200" />
                    </div>

                    <div class="min-w-0">
                        <flux:text size="sm" class="uppercase tracking-wide">Continue learning</flux:text>
                        <flux:heading size="lg" class="mt-1">Blade Templates</flux:heading>
                        <flux:text class="mt-1">
                            {{ __('Getting Started with Laravel · Lesson 4 of 8 · 13 min') }}
                        </flux:text>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <flux:button
                        variant="primary"
                        icon="play"
                        :href="route('lessons.show', ['course' => 'getting-started-with-laravel', 'lesson' => 4])"
                        wire:navigate
                    >
                        {{ __('Continue lesson') }}
                    </flux:button>

                    <flux:button
                        icon="book-open-text"
                        :href="route('courses.show', 'getting-started-with-laravel')"
                        wire:navigate
                    >
                        {{ __('Course overview') }}
                    </flux:button>
                </div>
            </div>
        </flux:card>

        <div>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <flux:heading size="lg">{{ __('My courses') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Courses you are enrolled in right now.') }}</flux:text>
                </div>

                <flux:button size="sm" variant="ghost" :href="route('learning.index')" wire:navigate>
                    {{ __('View all') }}
                </flux:button>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($enrolled as $course)
                    <x-course-card :course="$course" enrolled />
                @endforeach
            </div>
        </div>
    @elseif ($role === 'teacher')
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Published courses" :value="count($taught)" icon="rectangle-stack" hint="Live in the catalog" />
            <x-stat-card label="Total students" :value="array_sum(array_column($taught, 'students'))" icon="users" hint="Across your courses" />
            <x-stat-card label="Total lessons" :value="array_sum(array_column($taught, 'lessons'))" icon="book-open-text" hint="Ready to teach" />
        </div>

        <flux:callout icon="light-bulb" variant="secondary">
            <flux:callout.heading>{{ __('Keep the momentum going') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Your newest lesson was published 2 days ago. Adding one more lesson this week keeps students coming back.') }}
            </flux:callout.text>

            <x-slot name="actions">
                <flux:button
                    size="sm"
                    :href="route('teach.courses.lessons.index', 'getting-started-with-laravel')"
                    wire:navigate
                >
                    {{ __('Manage lessons') }}
                </flux:button>
            </x-slot>
        </flux:callout>

        <flux:card>
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:heading size="lg">{{ __('Your courses') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('A quick look at how each course is doing.') }}</flux:text>
                </div>

                <flux:button size="sm" variant="primary" icon="plus" :href="route('teach.courses.create')" wire:navigate>
                    {{ __('Create course') }}
                </flux:button>
            </div>

            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Course</flux:table.column>
                    <flux:table.column>Lessons</flux:table.column>
                    <flux:table.column>Students</flux:table.column>
                    <flux:table.column align="end">Updated</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($taught as $course)
                        <flux:table.row :key="$course['slug']">
                            <flux:table.cell variant="strong">
                                <a href="{{ route('teach.courses.edit', $course['slug']) }}" wire:navigate>
                                    {{ $course['title'] }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $course['lessons'] }}</flux:table.cell>
                            <flux:table.cell>{{ $course['students'] }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $course['updated_at'] }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @else
        <flux:callout icon="information-circle" variant="secondary">
            <flux:callout.heading>{{ __('Preview note') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('In the finished app, admins who visit /dashboard are redirected to /admin. This is the content you would find there.') }}
            </flux:callout.text>
        </flux:callout>

        <x-admin-overview :stats="$stats" :users="$recentUsers" :courses="$recentCourses" />
    @endif
</div>
