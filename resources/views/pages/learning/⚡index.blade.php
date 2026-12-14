<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My learning')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $role = PreviewData::role();
        $courses = $role === 'student' ? PreviewData::enrolledCourses() : [];

        return [
            'role' => $role,
            'courses' => $courses,
            'lessonCount' => array_sum(array_column($courses, 'lessons')),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="My learning"
        :subtitle="$courses ? __(':courses courses · :lessons lessons available', ['courses' => count($courses), 'lessons' => $lessonCount]) : __('Courses you enroll in show up here.')"
    >
        <x-slot name="actions">
            <flux:button icon="book-open-text" :href="route('courses.index')" wire:navigate>
                {{ __('Browse courses') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if ($role !== 'student')
        <flux:callout icon="academic-cap" variant="secondary">
            <flux:callout.heading>{{ __('My learning is for students') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Teachers and admins do not have enrollments. Switch the preview role to Student in the bar above to see this page with courses.') }}
            </flux:callout.text>
        </flux:callout>
    @else
        <flux:callout icon="information-circle" variant="secondary">
            <flux:callout.heading>{{ __('Progress tracking is coming later') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Enrolled courses are listed here without a completion state for now. Nothing is marked as started or finished yet.') }}
            </flux:callout.text>
        </flux:callout>

        @if ($courses)
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course)
                    <x-course-card :course="$course" enrolled />
                @endforeach
            </div>
        @else
            <x-empty-state
                icon="academic-cap"
                title="You are not enrolled in any courses"
                description="Browse the catalog and enroll in a course to start learning."
            >
                <x-slot name="action">
                    <flux:button variant="primary" :href="route('courses.index')" wire:navigate>
                        {{ __('Browse courses') }}
                    </flux:button>
                </x-slot>
            </x-empty-state>
        @endif
    @endif
</div>
