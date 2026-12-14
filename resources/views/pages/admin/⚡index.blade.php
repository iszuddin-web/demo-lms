<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Admin overview')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'role' => PreviewData::role(),
            'stats' => PreviewData::stats(),
            'users' => PreviewData::recentUsers(5),
            'courses' => array_slice(PreviewData::courses(), 0, 4),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="Admin overview"
        subtitle="Everything across the platform at a glance."
    >
        <x-slot name="actions">
            <flux:button icon="users" :href="route('admin.users.index')" wire:navigate>
                {{ __('Manage users') }}
            </flux:button>
            <flux:button variant="primary" icon="rectangle-stack" :href="route('admin.courses.index')" wire:navigate>
                {{ __('Manage courses') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if ($role !== 'admin')
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Admins only') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('In the finished app this page returns 403 for non-admins. Switch the preview role to Admin in the bar above to see it as an administrator would.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <x-admin-overview :stats="$stats" :users="$users" :courses="$courses" />
</div>
