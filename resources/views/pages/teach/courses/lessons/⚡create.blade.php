<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add lesson')] class extends Component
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

        $lessons = PreviewData::lessons($this->slug);
        $role = PreviewData::role();
        $owns = PreviewData::ownsCourse($this->slug);

        return [
            'course' => $course,
            'lessonCount' => count($lessons),
            'nextPosition' => count($lessons) + 1,
            'role' => $role,
            'owns' => $owns,
            'canManage' => $role === 'admin' || ($role === 'teacher' && $owns),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        :title="__('Add lesson')"
        :subtitle="__('Write the next lesson for :course.', ['course' => $course['title']])"
    >
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('teach.courses.index')" wire:navigate>
                {{ __('My courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                {{ $course['title'] }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                {{ __('Lessons') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Add lesson') }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            <flux:button icon="arrow-left" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                {{ __('Back to lessons') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if (! $canManage)
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Only the course teacher can add lessons') }}</flux:callout.heading>
            <flux:callout.text>
                @if ($role === 'student')
                    {{ __('Lesson editing is a teacher tool. Switch the preview role to Teacher or Admin in the bar above to see this form.') }}
                @else
                    {{ __('You can only add lessons to courses you teach. This one belongs to :teacher.', ['teacher' => $course['teacher']]) }}
                @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form
            class="lg:col-span-2"
            x-on:submit.prevent="$flux.toast({ text: 'UI preview — lesson is not added', variant: 'success' })"
        >
            <flux:card class="flex flex-col gap-6">
                <div>
                    <flux:heading size="lg">{{ __('Lesson content') }}</flux:heading>
                    <flux:text class="mt-1">
                        {{ __('Lessons are plain text. Formatting tools arrive with the editor later.') }}
                    </flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Title') }}</flux:label>
                    <flux:input
                        name="title"
                        placeholder="e.g. Working with Components"
                        :disabled="! $canManage"
                    />
                    <flux:description>{{ __('Shown in the lesson list and at the top of the lesson page.') }}</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Content') }}</flux:label>
                    <flux:textarea
                        name="content"
                        rows="12"
                        placeholder="Write the lesson body here. Students read it top to bottom, so keep paragraphs short."
                        :disabled="! $canManage"
                    />
                    <flux:description>{{ __('This is what students read. Line breaks are kept as written.') }}</flux:description>
                </flux:field>
            </flux:card>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                <flux:button variant="filled" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" icon="check" :disabled="! $canManage">
                    {{ __('Add lesson') }}
                </flux:button>
            </div>
        </form>

        <div class="flex flex-col gap-4">
            <flux:card>
                <flux:heading size="base">{{ __('Where this lesson goes') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('New lessons are added to the end of the course. You can reorder them from the lesson list afterwards.') }}
                </flux:text>

                <div class="mt-4 flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-800/60">
                    <flux:text size="sm">{{ __('Position') }}</flux:text>
                    <flux:badge size="sm" color="zinc">{{ __('Lesson :number', ['number' => $nextPosition]) }}</flux:badge>
                </div>

                <div class="mt-2 flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-800/60">
                    <flux:text size="sm">{{ __('Current lessons') }}</flux:text>
                    <flux:badge size="sm" color="zinc">{{ $lessonCount }}</flux:badge>
                </div>
            </flux:card>

            <flux:card>
                <flux:heading size="base">{{ __('Course') }}</flux:heading>

                <div class="mt-3 flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-3">
                        <flux:text size="sm">{{ __('Title') }}</flux:text>
                        <flux:text size="sm" class="truncate text-end font-medium">{{ $course['title'] }}</flux:text>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <flux:text size="sm">{{ __('Category') }}</flux:text>
                        <flux:badge size="sm" :color="$course['color']">{{ $course['category'] }}</flux:badge>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <flux:text size="sm">{{ __('Students') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ $course['students'] }}</flux:text>
                    </div>
                </div>
            </flux:card>

            <flux:callout icon="information-circle" variant="secondary">
                <flux:callout.heading>{{ __('Preview only') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ __('Saving is disabled in this build. Inline validation errors will appear under each field once the backend is added.') }}
                </flux:callout.text>
            </flux:callout>
        </div>
    </div>
</div>
