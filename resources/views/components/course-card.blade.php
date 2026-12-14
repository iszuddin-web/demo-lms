@props([
    'course',
    'enrolled' => false,
])

<flux:card class="group relative flex flex-col gap-4 p-5 hover:border-zinc-300 dark:hover:border-zinc-600">
    <div class="flex items-start justify-between gap-3">
        <div class="flex size-10 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
            <flux:icon.book-open-text class="size-5 text-zinc-600 dark:text-zinc-300" />
        </div>

        @if ($enrolled)
            <flux:badge color="lime" size="sm" icon="check">
                Enrolled
            </flux:badge>
        @else
            <flux:badge :color="$course['color']" size="sm">
                {{ $course['category'] }}
            </flux:badge>
        @endif
    </div>

    <div class="flex-1">
        <flux:heading size="lg">
            <a
                href="{{ route('courses.show', $course['slug']) }}"
                class="focus:outline-none focus-visible:underline"
                wire:navigate
            >
                <span class="absolute inset-0" aria-hidden="true"></span>
                {{ $course['title'] }}
            </a>
        </flux:heading>

        <flux:text class="mt-1 line-clamp-2">{{ $course['description'] }}</flux:text>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 pt-3 dark:border-zinc-700">
        <div class="flex min-w-0 items-center gap-2">
            <flux:avatar size="xs" :name="$course['teacher']" />
            <flux:text size="sm" class="truncate">{{ $course['teacher'] }}</flux:text>
        </div>

        <flux:text size="sm" class="shrink-0">{{ $course['lessons'] }} lessons</flux:text>
    </div>
</flux:card>
