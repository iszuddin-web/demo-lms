<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Course lessons')] class extends Component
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
        $owns = PreviewData::ownsCourse($this->slug);

        return [
            'course' => $course,
            'lessons' => PreviewData::lessons($this->slug),
            'role' => $role,
            'owns' => $owns,
            'canManage' => $role === 'admin' || ($role === 'teacher' && $owns),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        :title="__('Lessons in :course', ['course' => $course['title']])"
        :subtitle="__('Add, edit, and order the lessons students work through.')"
    >
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('teach.courses.index')" wire:navigate>
                {{ __('My courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('teach.courses.edit', $course['slug'])" wire:navigate>
                {{ $course['title'] }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Lessons') }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            <flux:button icon="eye" :href="route('courses.show', $course['slug'])" wire:navigate>
                {{ __('View course page') }}
            </flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" :href="route('teach.courses.lessons.create', $course['slug'])" wire:navigate>
                    {{ __('Add lesson') }}
                </flux:button>
            @endif
        </x-slot>
    </x-page-header>

    @if (! $canManage)
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Read-only preview') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Lesson management is limited to the teacher who owns the course. Switch the preview role to Teacher or Admin in the bar above.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <flux:card>
        <div class="flex items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">{{ __('Lesson order') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Students read lessons top to bottom.') }}</flux:text>
            </div>

            <flux:badge size="sm" color="zinc">{{ count($lessons) }}</flux:badge>
        </div>

        @if ($lessons)
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column class="w-16">#</flux:table.column>
                    <flux:table.column>Lesson</flux:table.column>
                    <flux:table.column>Duration</flux:table.column>
                    <flux:table.column align="end">
                        <span class="sr-only">{{ __('Actions') }}</span>
                    </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($lessons as $lesson)
                        <flux:table.row :key="$lesson['id']">
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <span class="w-4 text-center">{{ $lesson['position'] }}</span>

                                    @if ($canManage)
                                        <div class="flex flex-col">
                                            <button
                                                type="button"
                                                class="text-zinc-400 hover:text-zinc-700 disabled:opacity-30 dark:hover:text-zinc-200"
                                                aria-label="{{ __('Move lesson up') }}"
                                                @disabled($loop->first)
                                                x-on:click="$flux.toast({ text: 'UI preview — lesson order is unchanged' })"
                                            >
                                                <flux:icon.arrow-up class="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                class="text-zinc-400 hover:text-zinc-700 disabled:opacity-30 dark:hover:text-zinc-200"
                                                aria-label="{{ __('Move lesson down') }}"
                                                @disabled($loop->last)
                                                x-on:click="$flux.toast({ text: 'UI preview — lesson order is unchanged' })"
                                            >
                                                <flux:icon.arrow-down class="size-3.5" />
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell variant="strong">
                                <div class="min-w-0">
                                    <div class="truncate">{{ $lesson['title'] }}</div>
                                    <div class="truncate text-xs font-normal text-zinc-500 dark:text-zinc-400">
                                        {{ $lesson['summary'] }}
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>{{ $lesson['duration'] }}</flux:table.cell>

                            <flux:table.cell align="end">
                                @if ($canManage)
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />

                                        <flux:menu>
                                            <flux:menu.item
                                                as="button"
                                                icon="pencil-square"
                                                class="w-full"
                                                x-on:click="$flux.modal('edit-lesson-{{ $lesson['id'] }}').show()"
                                            >
                                                {{ __('Edit lesson') }}
                                            </flux:menu.item>

                                            <flux:menu.item icon="eye" :href="route('lessons.show', ['course' => $course['slug'], 'lesson' => $lesson['id']])" wire:navigate>
                                                {{ __('Preview lesson') }}
                                            </flux:menu.item>

                                            <flux:menu.separator />

                                            <flux:menu.item
                                                as="button"
                                                icon="trash"
                                                class="w-full"
                                                x-on:click="$flux.modal('delete-lesson-{{ $lesson['id'] }}').show()"
                                            >
                                                {{ __('Delete lesson') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @else
                                    <flux:icon.lock-closed class="ms-auto size-4 text-zinc-400" />
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <div class="mt-4">
                <x-empty-state
                    icon="book-open-text"
                    title="No lessons yet"
                    description="Add the first lesson and students can start reading this course."
                >
                    <x-slot name="action">
                        @if ($canManage)
                            <flux:button variant="primary" icon="plus" :href="route('teach.courses.lessons.create', $course['slug'])" wire:navigate>
                                {{ __('Add lesson') }}
                            </flux:button>
                        @endif
                    </x-slot>
                </x-empty-state>
            </div>
        @endif
    </flux:card>

    @if ($canManage)
        @foreach ($lessons as $lesson)
            <flux:modal name="edit-lesson-{{ $lesson['id'] }}" class="max-w-lg">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('Edit lesson') }}</flux:heading>
                        <flux:text class="mt-1">{{ __('Lesson :position of :course', ['position' => $lesson['position'], 'course' => $course['title']]) }}</flux:text>
                    </div>

                    <div class="flex flex-col gap-4">
                        <flux:field>
                            <flux:label>{{ __('Title') }}</flux:label>
                            <flux:input :value="$lesson['title']" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Content') }}</flux:label>
                            <flux:textarea rows="5">{{ $lesson['body'] }}</flux:textarea>
                        </flux:field>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>

                        <flux:button
                            variant="primary"
                            x-on:click="$flux.modal('edit-lesson-{{ $lesson['id'] }}').close(); $flux.toast({ text: 'UI preview — lesson is not saved', variant: 'success' })"
                        >
                            {{ __('Save lesson') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>

            <flux:modal name="delete-lesson-{{ $lesson['id'] }}" class="max-w-md">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('Delete this lesson?') }}</flux:heading>
                        <flux:text class="mt-2">
                            {{ __(':title will be removed and the remaining lessons will close the gap.', ['title' => $lesson['title']]) }}
                        </flux:text>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>

                        <flux:button
                            variant="danger"
                            x-on:click="$flux.modal('delete-lesson-{{ $lesson['id'] }}').close(); $flux.toast({ text: 'UI preview — lesson not deleted', variant: 'danger' })"
                        >
                            {{ __('Delete lesson') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
        @endforeach
    @endif
</div>
