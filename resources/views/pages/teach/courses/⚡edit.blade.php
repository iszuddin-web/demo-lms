<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit course')] class extends Component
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
            'role' => $role,
            'owns' => $owns,
            'canEdit' => $role === 'admin' || ($role === 'teacher' && $owns),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header :title="$course['title']" :subtitle="__('Edit the course details, then manage its lessons.')">
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('teach.courses.index')" wire:navigate>
                {{ __('My courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Edit course') }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            <flux:button icon="eye" :href="route('courses.show', $course['slug'])" wire:navigate>
                {{ __('View course page') }}
            </flux:button>
            <flux:button variant="primary" icon="rectangle-stack" :href="route('teach.courses.lessons.index', $course['slug'])" wire:navigate>
                {{ __('Manage lessons') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if (! $canEdit)
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('You cannot edit this course') }}</flux:callout.heading>
            <flux:callout.text>
                @if ($role === 'student')
                    {{ __('Course editing is only available to the teacher who owns the course. Switch the preview role to Teacher or Admin in the bar above.') }}
                @else
                    {{ __('You can only edit courses you teach. This one belongs to :teacher.', ['teacher' => $course['teacher']]) }}
                @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form
            class="lg:col-span-2"
            x-on:submit.prevent="$flux.toast({ text: 'UI preview — changes are not saved', variant: 'success' })"
        >
            <flux:card class="flex flex-col gap-6">
                <div>
                    <flux:heading size="lg">{{ __('Course details') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Update the information students see in the catalog.') }}</flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Title') }}</flux:label>
                    <flux:input name="title" :value="$course['title']" :disabled="! $canEdit" />
                    <flux:description>{{ __('Keep it short and specific — under 60 characters works best.') }}</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea name="description" rows="4" :disabled="! $canEdit">{{ $course['description'] }}</flux:textarea>
                    <flux:description>{{ __('A one-sentence summary helps students choose.') }}</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('URL slug') }}</flux:label>
                    <flux:input :value="$course['slug']" disabled />
                    <flux:description>{{ __('The slug is fixed after creation so existing links keep working.') }}</flux:description>
                </flux:field>
            </flux:card>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                <flux:button variant="filled" :href="route('teach.courses.index')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" icon="check" :disabled="! $canEdit">
                    {{ __('Save changes') }}
                </flux:button>
            </div>
        </form>

        <div class="flex flex-col gap-4">
            <flux:card>
                <flux:heading size="base">{{ __('Course summary') }}</flux:heading>

                <div class="mt-3 flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Teacher') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ $course['teacher'] }}</flux:text>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Category') }}</flux:text>
                        <flux:badge size="sm" :color="$course['color']">{{ $course['category'] }}</flux:badge>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text size="sm">{{ __('Lessons') }}</flux:text>
                        <flux:text size="sm" class="font-medium">{{ $course['lessons'] }}</flux:text>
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
            </flux:card>

            <flux:card>
                <flux:heading size="base">{{ __('Publishing') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Courses are visible in the catalog as soon as they exist. This build does not have a draft state yet.') }}
                </flux:text>
            </flux:card>

            @if ($canEdit)
                <flux:card class="border-red-200 dark:border-red-400/30">
                    <flux:heading size="base" class="text-red-700 dark:text-red-300">{{ __('Danger zone') }}</flux:heading>
                    <flux:text class="mt-1">
                        {{ __('Deleting a course removes its lessons and enrollments permanently.') }}
                    </flux:text>

                    <flux:button
                        variant="danger"
                        icon="trash"
                        class="mt-4 w-full"
                        x-on:click="$flux.modal('delete-course').show()"
                    >
                        {{ __('Delete course') }}
                    </flux:button>
                </flux:card>
            @endif
        </div>
    </div>

    @if ($canEdit)
        <flux:modal name="delete-course" class="max-w-md">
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
                        x-on:click="$flux.modal('delete-course').close(); $flux.toast({ text: 'UI preview — course not deleted', variant: 'danger' })"
                    >
                        {{ __('Delete course') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
