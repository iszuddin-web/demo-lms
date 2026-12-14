<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My courses')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $isTeacher = PreviewData::role() === 'teacher';

        return [
            'isTeacher' => $isTeacher,
            'courses' => $isTeacher ? PreviewData::taughtCourses() : [],
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="My courses"
        subtitle="Create courses, write lessons, and keep your catalog up to date."
    >
        <x-slot name="actions">
            @if ($isTeacher)
                <flux:button variant="primary" icon="plus" :href="route('teach.courses.create')" wire:navigate>
                    {{ __('Create course') }}
                </flux:button>
            @endif
        </x-slot>
    </x-page-header>

    @if (! $isTeacher)
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Teaching tools are for teachers') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Switch the preview role to Teacher in the bar above to see this screen with courses.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    @if ($courses)
        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Course</flux:table.column>
                    <flux:table.column>Lessons</flux:table.column>
                    <flux:table.column>Students</flux:table.column>
                    <flux:table.column>Updated</flux:table.column>
                    <flux:table.column align="end">
                        <span class="sr-only">{{ __('Actions') }}</span>
                    </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($courses as $course)
                        <flux:table.row :key="$course['slug']">
                            <flux:table.cell variant="strong">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        <flux:icon.book-open-text class="size-4 text-zinc-600 dark:text-zinc-300" />
                                    </div>
                                    <div class="min-w-0">
                                        <a
                                            href="{{ route('teach.courses.edit', $course['slug']) }}"
                                            class="block truncate"
                                            wire:navigate
                                        >
                                            {{ $course['title'] }}
                                        </a>
                                        <span class="block truncate text-xs font-normal text-zinc-500 dark:text-zinc-400">
                                            {{ $course['slug'] }}
                                        </span>
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>{{ $course['lessons'] }}</flux:table.cell>
                            <flux:table.cell>{{ $course['students'] }}</flux:table.cell>
                            <flux:table.cell>{{ $course['updated_at'] }}</flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />

                                    <flux:menu>
                                        <flux:menu.item icon="pencil-square" :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                                            {{ __('Edit details') }}
                                        </flux:menu.item>

                                        <flux:menu.item icon="rectangle-stack" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                                            {{ __('Manage lessons') }}
                                        </flux:menu.item>

                                        <flux:menu.item icon="eye" :href="route('courses.show', $course['slug'])" wire:navigate>
                                            {{ __('View course page') }}
                                        </flux:menu.item>

                                        <flux:menu.separator />

                                        <flux:menu.item
                                            as="button"
                                            icon="trash"
                                            class="w-full"
                                            x-on:click="$flux.modal('delete-course-{{ $course['slug'] }}').show()"
                                        >
                                            {{ __('Delete course') }}
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @elseif ($isTeacher)
        <x-empty-state
            icon="rectangle-stack"
            title="You have not created a course yet"
            description="Your first course is a title and a short description away."
        >
            <x-slot name="action">
                <flux:button variant="primary" icon="plus" :href="route('teach.courses.create')" wire:navigate>
                    {{ __('Create course') }}
                </flux:button>
            </x-slot>
        </x-empty-state>
    @endif

    @foreach ($courses as $course)
        <flux:modal name="delete-course-{{ $course['slug'] }}" class="max-w-md">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete this course?') }}</flux:heading>
                    <flux:text class="mt-2">
                        {{ __(':course will be removed along with its :lessons lessons and :students enrollments. This cannot be undone.', ['course' => $course['title'], 'lessons' => $course['lessons'], 'students' => $course['students']]) }}
                    </flux:text>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button
                        variant="danger"
                        x-on:click="$flux.modal('delete-course-{{ $course['slug'] }}').close(); $flux.toast({ text: 'UI preview — course not deleted', variant: 'danger' })"
                    >
                        {{ __('Delete course') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endforeach
</div>
