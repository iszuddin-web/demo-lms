<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        @if (\App\Support\PreviewData::enabled() && request()->routeIs('dashboard', 'courses.*', 'lessons.*', 'learning.*', 'teach.*', 'admin.*'))
            <livewire:preview-bar />
        @endif

        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
