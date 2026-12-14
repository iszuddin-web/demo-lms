<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Create course')] class extends Component
{
    public function with(): array
    {
        return ['isTeacher' => PreviewData::role() === 'teacher'];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="Create course"
        subtitle="Give your course a clear title and a short description. Lessons come next."
    >
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('teach.courses.index')" wire:navigate>
                {{ __('My courses') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Create course') }}</flux:breadcrumbs.item>
        </x-slot>
    </x-page-header>

    @if (! $isTeacher)
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Only teachers can create courses') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Admins manage existing courses from the admin panel, but new courses are always created by teachers.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form
            class="lg:col-span-2"
            x-on:submit.prevent="$flux.toast({ text: 'UI preview — course is not saved', variant: 'success' })"
        >
            <flux:card class="flex flex-col gap-6">
                <div>
                    <flux:heading size="lg">{{ __('Course details') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('This information appears on the catalog and course page.') }}</flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Title') }}</flux:label>
                    <flux:input name="title" placeholder="e.g. Getting Started with Laravel" />
                    <flux:description>{{ __('Keep it short and specific — under 60 characters works best.') }}</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea name="description" rows="4" placeholder="What will students learn in this course?" />
                    <flux:description>{{ __('Optional, but a one-sentence summary helps students choose.') }}</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('URL slug') }}</flux:label>
                    <flux:input value="generated-from-your-title" disabled />
                    <flux:description>{{ __('Generated automatically from the title and kept stable after creation.') }}</flux:description>
                </flux:field>
            </flux:card>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                <flux:button variant="filled" :href="route('teach.courses.index')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" icon="check">
                    {{ __('Create course') }}
                </flux:button>
            </div>
        </form>

        <div class="flex flex-col gap-4">
            <flux:card>
                <flux:heading size="base">{{ __('What happens next') }}</flux:heading>
                <ol class="mt-3 flex flex-col gap-3 text-sm text-zinc-600 dark:text-zinc-300">
                    <li class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium dark:bg-zinc-800">1</span>
                        {{ __('Save the course with a title and description.') }}
                    </li>
                    <li class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium dark:bg-zinc-800">2</span>
                        {{ __('Add lessons and put them in the order you want.') }}
                    </li>
                    <li class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium dark:bg-zinc-800">3</span>
                        {{ __('Students can find the course in the catalog right away.') }}
                    </li>
                </ol>
            </flux:card>

            <flux:callout icon="lock-closed" variant="secondary">
                <flux:callout.heading>{{ __('Preview only') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ __('Saving is disabled in this build. Inline validation errors will appear under each field once the backend is added.') }}
                </flux:callout.text>
            </flux:callout>
        </div>
    </div>
</div>
