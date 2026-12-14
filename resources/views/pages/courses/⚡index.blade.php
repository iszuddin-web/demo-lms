<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Courses')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'role' => PreviewData::role(),
            'courses' => PreviewData::courses(),
            'enrolled' => PreviewData::enrolledSlugs(),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="Browse courses"
        subtitle="Six courses from five teachers. Pick a topic and start learning."
    >
        @if ($role === 'student')
            <x-slot name="actions">
                <flux:button icon="academic-cap" :href="route('learning.index')" wire:navigate>
                    {{ __('My learning') }}
                </flux:button>
            </x-slot>
        @endif
    </x-page-header>

    <div
        x-data="{
            q: '',
            category: 'all',
            empty: false,
            filter() {
                let visible = 0;
                this.$refs.grid.querySelectorAll('[data-course]').forEach((el) => {
                    const matchesQuery = el.dataset.search.includes(this.q.toLowerCase());
                    const matchesCategory = this.category === 'all' || el.dataset.category === this.category;
                    const show = matchesQuery && matchesCategory;
                    el.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                this.empty = visible === 0;
            },
        }"
        x-init="filter()"
        class="flex flex-col gap-6"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <flux:input
                x-model="q"
                x-on:input="filter()"
                icon="magnifying-glass"
                placeholder="Search by title, teacher, or topic..."
                class="sm:max-w-sm"
            />

            <flux:select x-model="category" x-on:change="filter()" class="sm:w-48">
                <option value="all">All categories</option>
                <option value="Backend">Backend</option>
                <option value="Frontend">Frontend</option>
                <option value="Database">Database</option>
                <option value="Design">Design</option>
                <option value="Product">Product</option>
            </flux:select>
        </div>

        <div x-ref="grid" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($courses as $course)
                <div
                    data-course
                    data-category="{{ $course['category'] }}"
                    data-search="{{ strtolower($course['title'].' '.$course['teacher'].' '.$course['category']) }}"
                    class="contents"
                >
                    <x-course-card :course="$course" :enrolled="in_array($course['slug'], $enrolled, true)" />
                </div>
            @endforeach
        </div>

        <div x-show="empty" x-cloak>
            <x-empty-state
                icon="magnifying-glass"
                title="No courses found"
                description="Try a different search term, or clear the category filter to see everything again."
            />
        </div>
    </div>
</div>
