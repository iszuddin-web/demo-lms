@props([
    'title',
    'subtitle' => null,
])

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @isset($breadcrumbs)
            <flux:breadcrumbs class="mb-2">
                {{ $breadcrumbs }}
            </flux:breadcrumbs>
        @endisset

        <flux:heading size="xl" level="1">{{ $title }}</flux:heading>

        @if (filled($subtitle))
            <flux:subheading class="mt-1">{{ $subtitle }}</flux:subheading>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
