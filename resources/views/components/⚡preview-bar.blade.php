<?php

use App\Support\PreviewData;
use Livewire\Component;

new class extends Component
{
    public string $role = 'student';

    public function mount(): void
    {
        $this->role = PreviewData::role();
    }

    public function updatedRole(string $value): void
    {
        if (! PreviewData::enabled()) {
            return;
        }

        PreviewData::setRole($value);

        $this->redirect(url()->previous());
    }
};
?>

<div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-300/70 bg-amber-50/80 p-3 dark:border-amber-400/30 dark:bg-amber-400/10 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-3">
        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 dark:bg-amber-400/20">
            <flux:icon.eye class="size-5 text-amber-700 dark:text-amber-300" />
        </span>

        <div class="min-w-0">
            <flux:heading size="sm" class="text-amber-900 dark:text-amber-100">
                {{ __('UI preview — nothing is saved') }}
            </flux:heading>
            <flux:text size="sm" class="text-amber-800/80 dark:text-amber-200/80">
                {{ __('Placeholder data only. Forms and actions are here for layout review.') }}
            </flux:text>
        </div>
    </div>

    <div class="flex items-center gap-2 sm:shrink-0">
        <flux:select wire:model.live="role" size="sm" class="w-36" aria-label="{{ __('Preview as role') }}">
            @foreach (PreviewData::roles() as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </flux:select>
    </div>
</div>
