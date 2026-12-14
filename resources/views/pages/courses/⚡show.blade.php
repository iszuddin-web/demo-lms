<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Course')] class extends Component
{
    public string $slug = '';

    public function mount(string $course): void
    {
        $this->slug = $course;
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $course = PreviewData::course($this->slug);

        abort_if($course === null, 404);

        $role = PreviewData::role();
        $enrolled = PreviewData::isEnrolled($this->slug);
        $owns = PreviewData::ownsCourse($this->slug);

        return [
            'course' => $course,
            'lessons' => PreviewData::lessons($this->slug),
            'role' => $role,
            'enrolled' => $enrolled,
            'owns' => $owns,
            'canRead' => $role === 'admin' || $owns || $enrolled,
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header :title="$course['title']" :subtitle="$course['description']">
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('courses.index')" wire:navigate>
                {{ __('Courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $course['title'] }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            @if ($owns)
                <flux:button icon="pencil-square" :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                    {{ __('Edit course') }}
                </flux:button>
                <flux:button variant="primary" icon="rectangle-stack" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                    {{ __('Manage lessons') }}
                </flux:button>
            @elseif ($role === 'admin')
                <flux:button icon="pencil-square" :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                    {{ __('Edit course') }}
                </flux:button>
                <flux:button icon="rectangle-stack" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                    {{ __('Manage lessons') }}
                </flux:button>
            @endif
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-4 lg:col-span-2">
            <flux:card>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <flux:heading size="lg">{{ __('Lessons') }}</flux:heading>
                        <flux:text class="mt-1">
                            {{ trans_choice(':count lesson|:count lessons', count($lessons), ['count' => count($lessons)]) }}
                            @if (! $canRead)
                                · {{ __('enroll to unlock') }}
                            @endif
                        </flux:text>
                    </div>

                    <flux:badge :color="$course['color']" size="sm">{{ $course['category'] }}</flux:badge>
                </div>

                <div class="mt-4 flex flex-col divide-y divide-zinc-100 dark:divide-zinc-700">
                    @foreach ($lessons as $lesson)
                        @if ($canRead)
                            <a
                                href="{{ route('lessons.show', ['course' => $course['slug'], 'lesson' => $lesson['id']]) }}"
                                class="flex items-center gap-4 py-3 first:pt-0 last:pb-0"
                                wire:navigate
                            >
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $lesson['position'] }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $lesson['title'] }}</div>
                                    <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $lesson['summary'] }}</div>
                                </div>

                                <flux:text size="sm" class="shrink-0">{{ $lesson['duration'] }}</flux:text>
                                <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-400" />
                            </a>
                        @else
                            <div class="flex items-center gap-4 py-3 first:pt-0 last:pb-0">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                    {{ $lesson['position'] }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $lesson['title'] }}</div>
                                    <div class="truncate text-xs text-zinc-400 dark:text-zinc-500">{{ __('Locked — enroll to read this lesson') }}</div>
                                </div>

                                <flux:icon.lock-closed class="size-4 shrink-0 text-zinc-400" />
                            </div>
                        @endif
                    @endforeach
                </div>
            </flux:card>

            <flux:card>
                <flux:heading size="lg">{{ __('About this course') }}</flux:heading>
                <flux:text class="mt-2">{{ $course['description'] }}</flux:text>
                <flux:text class="mt-3">
                    {{ __('This course is part of the :category track and is led by :teacher.', ['category' => $course['category'], 'teacher' => $course['teacher']]) }}
                </flux:text>
            </flux:card>
        </div>

        <div class="flex flex-col gap-4">
            <flux:card>
                <div class="flex items-center gap-3">
                    <flux:avatar size="lg" :name="$course['teacher']" />
                    <div class="min-w-0">
                        <flux:text size="sm">{{ __('Instructor') }}</flux:text>
                        <flux:heading size="base" class="truncate">{{ $course['teacher'] }}</flux:heading>
                    </div>
                </div>

                <div class="mt-5 flex flex-col gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-700">
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Lessons') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ count($lessons) }}</flux:text>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Students') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ $course['students'] }}</flux:text>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Updated') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ $course['updated_at'] }}</flux:text>
                    </div>
                </div>

                <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-700">
                    @if ($role === 'student' && $enrolled)
                        <flux:button
                            variant="danger"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full"
                            x-on:click="$flux.modal('leave-course').show()"
                        >
                            {{ __('Leave course') }}
                        </flux:button>
                    @elseif ($role === 'student')
                        <flux:button
                            variant="primary"
                            icon="plus"
                            class="w-full"
                            x-on:click="$flux.toast({ text: 'UI preview — enrollment is not saved', variant: 'success' })"
                        >
                            {{ __('Enroll in course') }}
                        </flux:button>
                        <flux:text size="sm" class="mt-2 text-center">
                            {{ __('Get access to all :count lessons.', ['count' => count($lessons)]) }}
                        </flux:text>
                    @elseif ($owns)
                        <flux:text size="sm" class="text-center">
                            {{ __('You teach this course. Manage it from the actions above.') }}
                        </flux:text>
                    @elseif ($role === 'admin')
                        <flux:text size="sm" class="text-center">
                            {{ __('Admins can review every course but cannot enroll.') }}
                        </flux:text>
                    @else
                        <flux:callout icon="lock-closed" variant="secondary">
                            <flux:callout.text>
                                {{ __('You can only manage courses you teach.') }}
                            </flux:callout.text>
                        </flux:callout>
                    @endif
                </div>
            </flux:card>

            <flux:card>
                <flux:heading size="base">{{ __('Course at a glance') }}</flux:heading>
                <ul class="mt-3 flex flex-col gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <li class="flex items-center gap-2">
                        <flux:icon.check class="size-4 text-lime-600 dark:text-lime-400" />
                        {{ __('Plain-text lessons, no downloads required') }}
                    </li>
                    <li class="flex items-center gap-2">
                        <flux:icon.check class="size-4 text-lime-600 dark:text-lime-400" />
                        {{ __('Read on any device') }}
                    </li>
                    <li class="flex items-center gap-2">
                        <flux:icon.check class="size-4 text-lime-600 dark:text-lime-400" />
                        {{ __('Leave any time') }}
                    </li>
                </ul>
            </flux:card>
        </div>
    </div>

    <flux:modal name="leave-course" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Leave this course?') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('You will lose access to all :count lessons in :course. You can enroll again later.', ['count' => count($lessons), 'course' => $course['title']]) }}
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button
                    variant="danger"
                    x-on:click="$flux.modal('leave-course').close(); $flux.toast({ text: 'UI preview — you are still enrolled', variant: 'danger' })"
                >
                    {{ __('Leave course') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
