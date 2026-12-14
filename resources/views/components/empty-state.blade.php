@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-700">
    <div class="flex size-12 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
        <flux:icon :name="$icon" class="size-6 text-zinc-500 dark:text-zinc-400" />
    </div>

    <flux:heading size="lg">{{ $title }}</flux:heading>

    @if (filled($description))
        <flux:text class="max-w-sm">{{ $description }}</flux:text>
    @endif

    @isset($action)
        <div class="mt-2">{{ $action }}</div>
    @endisset
</div>
