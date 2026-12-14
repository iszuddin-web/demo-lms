<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('All courses')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $courses = PreviewData::courses();

        return [
            'role' => PreviewData::role(),
            'courses' => $courses,
            'lessonTotal' => array_sum(array_column($courses, 'lessons')),
            'studentTotal' => array_sum(array_column($courses, 'students')),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="All courses"
        :subtitle="__(':count courses · :lessons lessons · :students enrollments across the platform', ['count' => count($courses), 'lessons' => $lessonTotal, 'students' => $studentTotal])"
    >
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('admin.index')" wire:navigate>
                {{ __('Admin') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Courses') }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            <flux:button icon="book-open-text" :href="route('courses.index')" wire:navigate>
                {{ __('Public catalog') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if ($role !== 'admin')
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Admins only') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Admins can review and remove any course. Switch the preview role to Admin in the bar above to exercise these actions.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div
        x-data="{
            q: '',
            empty: false,
            filter() {
                let visible = 0;
                this.$refs.rows.querySelectorAll('[data-course]').forEach((el) => {
                    const show = el.dataset.search.includes(this.q.toLowerCase());
                    el.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                this.empty = visible === 0;
            },
        }"
        x-init="filter()"
    >
        <div class="mb-4">
            <flux:input
                x-model="q"
                x-on:input="filter()"
                icon="magnifying-glass"
                placeholder="Search by title, teacher, or slug..."
                class="sm:max-w-sm"
            />
        </div>

        <div x-ref="rows">
            <flux:card>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Course</flux:table.column>
                        <flux:table.column>Teacher</flux:table.column>
                        <flux:table.column>Category</flux:table.column>
                        <flux:table.column>Lessons</flux:table.column>
                        <flux:table.column>Students</flux:table.column>
                        <flux:table.column align="end">
                            <span class="sr-only">{{ __('Actions') }}</span>
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($courses as $course)
                            <flux:table.row
                                :key="$course['slug']"
                                data-course
                                data-search="{{ strtolower($course['title'].' '.$course['teacher'].' '.$course['slug']) }}"
                            >
                                <flux:table.cell variant="strong">
                                    <div class="flex items-center gap-3">
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                            <flux:icon.book-open-text class="size-4 text-zinc-600 dark:text-zinc-300" />
                                        </div>

                                        <div class="min-w-0">
                                            <a href="{{ route('courses.show', $course['slug']) }}" class="block truncate" wire:navigate>
                                                {{ $course['title'] }}
                                            </a>
                                            <span class="block truncate text-xs font-normal text-zinc-500 dark:text-zinc-400">
                                                {{ $course['slug'] }}
                                            </span>
                                        </div>
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <div class="flex items-center gap-2">
                                        <flux:avatar size="xs" :name="$course['teacher']" />
                                        <span class="truncate">{{ $course['teacher'] }}</span>
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$course['color']">{{ $course['category'] }}</flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>{{ $course['lessons'] }}</flux:table.cell>
                                <flux:table.cell>{{ $course['students'] }}</flux:table.cell>

                                <flux:table.cell align="end">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />

                                        <flux:menu>
                                            <flux:menu.item icon="eye" :href="route('courses.show', $course['slug'])" wire:navigate>
                                                {{ __('View course page') }}
                                            </flux:menu.item>

                                            <flux:menu.item icon="pencil-square" :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                                                {{ __('Edit details') }}
                                            </flux:menu.item>

                                            <flux:menu.item icon="rectangle-stack" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                                                {{ __('Manage lessons') }}
                                            </flux:menu.item>

                                            <flux:menu.separator />

                                            <flux:menu.item
                                                as="button"
                                                icon="trash"
                                                class="w-full"
                                                x-on:click="$flux.modal('admin-delete-course-{{ $course['slug'] }}').show()"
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
        </div>

        <div x-show="empty" x-cloak>
            <x-empty-state
                icon="magnifying-glass"
                title="No courses match your search"
                description="Try a different title, teacher, or slug."
            />
        </div>
    </div>

    @foreach ($courses as $course)
        <flux:modal name="admin-delete-course-{{ $course['slug'] }}" class="max-w-md">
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
                        x-on:click="$flux.modal('admin-delete-course-{{ $course['slug'] }}').close(); $flux.toast({ text: 'UI preview — course not deleted', variant: 'danger' })"
                    >
                        {{ __('Delete course') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endforeach
</div>
