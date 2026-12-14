<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Lesson')] class extends Component
{
    public string $slug = '';

    public int $lessonId = 0;

    public function mount(string $course, string $lesson): void
    {
        $this->slug = $course;
        $this->lessonId = (int) $lesson;
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $course = PreviewData::course($this->slug);

        abort_if($course === null, 404);

        $lesson = PreviewData::lesson($this->slug, $this->lessonId);

        abort_if($lesson === null, 404);

        $lessons = PreviewData::lessons($this->slug);
        $role = PreviewData::role();
        $enrolled = PreviewData::isEnrolled($this->slug);
        $owns = PreviewData::ownsCourse($this->slug);
        $canRead = $role === 'admin' || $owns || $enrolled;
        $index = $lesson['position'] - 1;

        return [
            'course' => $course,
            'lesson' => $lesson,
            'lessons' => $lessons,
            'role' => $role,
            'enrolled' => $enrolled,
            'owns' => $owns,
            'canRead' => $canRead,
            'previous' => $lessons[$index - 1] ?? null,
            'next' => $lessons[$index + 1] ?? null,
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header :title="$lesson['title']" :subtitle="$course['title'].' · Lesson '.$lesson['position'].' of '.count($lessons)">
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('courses.index')" wire:navigate>
                {{ __('Courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('courses.show', $course['slug'])" wire:navigate>
                {{ $course['title'] }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Lesson :number', ['number' => $lesson['position']]) }}</flux:breadcrumbs.item>
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-4 lg:col-span-2">
            @if ($canRead)
                <flux:card class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:badge size="sm" color="zinc">{{ $lesson['duration'] }}</flux:badge>
                        <flux:badge size="sm" :color="$course['color']">{{ $course['category'] }}</flux:badge>

                        @if ($owns)
                            <flux:badge size="sm" color="blue">{{ __('You teach this course') }}</flux:badge>
                        @elseif ($role === 'admin')
                            <flux:badge size="sm" color="rose">{{ __('Admin view') }}</flux:badge>
                        @endif
                    </div>

                    <div class="max-w-none whitespace-pre-line text-sm leading-7 text-zinc-700 dark:text-zinc-200">
                        {{ $lesson['body'] }}
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-700 sm:flex-row sm:items-center sm:justify-between">
                        @if ($previous)
                            <flux:button
                                icon="arrow-left"
                                :href="route('lessons.show', ['course' => $course['slug'], 'lesson' => $previous['id']])"
                                wire:navigate
                            >
                                {{ __('Previous') }}
                            </flux:button>
                        @else
                            <flux:button icon="arrow-left" disabled>{{ __('Previous') }}</flux:button>
                        @endif

                        @if ($next)
                            <flux:button
                                variant="primary"
                                icon-trailing="arrow-right"
                                :href="route('lessons.show', ['course' => $course['slug'], 'lesson' => $next['id']])"
                                wire:navigate
                            >
                                {{ __('Next lesson') }}
                            </flux:button>
                        @else
                            <flux:button variant="primary" icon="check" disabled>{{ __('Course complete') }}</flux:button>
                        @endif
                    </div>
                </flux:card>
            @else
                <flux:card class="flex flex-col items-center gap-4 py-12 text-center">
                    <div class="flex size-14 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.lock-closed class="size-7 text-zinc-500 dark:text-zinc-300" />
                    </div>

                    <div class="max-w-md">
                        <flux:heading size="lg">{{ __('This lesson is locked') }}</flux:heading>
                        <flux:text class="mt-2">
                            {{ __('Enroll in :course to read this lesson and the other :count lessons in the course.', ['course' => $course['title'], 'count' => count($lessons)]) }}
                        </flux:text>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <flux:button
                            variant="primary"
                            icon="plus"
                            x-on:click="$flux.toast({ text: 'UI preview — enrollment is not saved', variant: 'success' })"
                        >
                            {{ __('Enroll in course') }}
                        </flux:button>

                        <flux:button icon="arrow-left" :href="route('courses.show', $course['slug'])" wire:navigate>
                            {{ __('Back to course') }}
                        </flux:button>
                    </div>
                </flux:card>
            @endif
        </div>

        <div class="flex flex-col gap-4">
            <flux:card>
                <div class="flex items-center justify-between gap-3">
                    <flux:heading size="base">{{ __('Lessons in this course') }}</flux:heading>
                    <flux:badge size="sm" color="zinc">{{ count($lessons) }}</flux:badge>
                </div>

                <div class="mt-3 flex flex-col gap-1">
                    @foreach ($lessons as $item)
                        @if ($canRead)
                            <a
                                href="{{ route('lessons.show', ['course' => $course['slug'], 'lesson' => $item['id']]) }}"
                                wire:navigate
                                @class([
                                    'flex items-center gap-2 rounded-lg px-2 py-2 text-sm',
                                    'bg-zinc-100 font-medium text-zinc-900 dark:bg-zinc-800 dark:text-white' => $item['id'] === $lesson['id'],
                                    'text-zinc-600 hover:bg-zinc-50 dark:text-zinc-300 dark:hover:bg-zinc-800/60' => $item['id'] !== $lesson['id'],
                                ])
                            >
                                <span class="w-5 shrink-0 text-xs text-zinc-400">{{ $item['position'] }}</span>
                                <span class="truncate">{{ $item['title'] }}</span>
                            </a>
                        @else
                            <div class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-zinc-400 dark:text-zinc-500">
                                <span class="w-5 shrink-0 text-xs">{{ $item['position'] }}</span>
                                <span class="truncate">{{ $item['title'] }}</span>
                                <flux:icon.lock-closed class="ms-auto size-3.5" />
                            </div>
                        @endif
                    @endforeach
                </div>
            </flux:card>

            <flux:card>
                <div class="flex items-center gap-3">
                    <flux:avatar size="md" :name="$course['teacher']" />
                    <div class="min-w-0">
                        <flux:text size="sm">{{ __('Instructor') }}</flux:text>
                        <flux:heading size="base" class="truncate">{{ $course['teacher'] }}</flux:heading>
                    </div>
                </div>

                <flux:button class="mt-4 w-full" icon="book-open-text" :href="route('courses.show', $course['slug'])" wire:navigate>
                    {{ __('Course overview') }}
                </flux:button>
            </flux:card>
        </div>
    </div>
</div>
