@props([
    'label',
    'value',
    'icon' => 'chart-bar',
    'hint' => null,
])

<div class="flex items-center gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
        <flux:icon :name="$icon" class="size-5 text-zinc-600 dark:text-zinc-300" />
    </div>

    <div class="min-w-0">
        <flux:text size="sm">{{ $label }}</flux:text>
        <flux:heading size="xl" class="leading-tight">{{ $value }}</flux:heading>

        @if (filled($hint))
            <flux:text size="sm" class="text-zinc-500">{{ $hint }}</flux:text>
        @endif
    </div>
</div>
