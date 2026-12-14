@props([
    'stats',
    'users',
    'courses',
])

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card
        label="Total users"
        :value="$stats['users']"
        icon="users"
        :hint="$stats['admins'].' admins · '.$stats['teachers'].' teachers'"
    />
    <x-stat-card
        label="Students"
        :value="$stats['students']"
        icon="academic-cap"
        hint="Learning across the catalog"
    />
    <x-stat-card
        label="Courses"
        :value="$stats['courses']"
        icon="rectangle-stack"
        :hint="$stats['lessons'].' lessons published'"
    />
    <x-stat-card
        label="Enrollments"
        :value="$stats['enrollments']"
        icon="user-group"
        hint="All time"
    />
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-5">
    <flux:card class="lg:col-span-3">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading size="lg">Recent signups</flux:heading>
                <flux:text class="mt-1">The newest people on the platform.</flux:text>
            </div>

            <flux:button size="sm" variant="ghost" :href="route('admin.users.index')" wire:navigate>
                View all
            </flux:button>
        </div>

        <flux:table class="mt-4">
            <flux:table.columns>
                <flux:table.column>User</flux:table.column>
                <flux:table.column>Role</flux:table.column>
                <flux:table.column align="end">Joined</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($users as $user)
                    <flux:table.row :key="$user['email']">
                        <flux:table.cell>
                            <div class="flex items-center gap-3">
                                <flux:avatar size="sm" :name="$user['name']" />
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-800 dark:text-white">{{ $user['name'] }}</div>
                                    <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user['email'] }}</div>
                                </div>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge
                                size="sm"
                                :color="['admin' => 'rose', 'teacher' => 'blue', 'student' => 'zinc'][$user['role']]"
                            >
                                {{ ucfirst($user['role']) }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell align="end">{{ $user['joined'] }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:card class="lg:col-span-2">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading size="lg">Recent courses</flux:heading>
                <flux:text class="mt-1">Latest additions to the catalog.</flux:text>
            </div>

            <flux:button size="sm" variant="ghost" :href="route('admin.courses.index')" wire:navigate>
                View all
            </flux:button>
        </div>

        <div class="mt-4 flex flex-col divide-y divide-zinc-100 dark:divide-zinc-700">
            @foreach ($courses as $course)
                <a
                    href="{{ route('courses.show', $course['slug']) }}"
                    class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    wire:navigate
                >
                    <div class="min-w-0">
                        <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $course['title'] }}</div>
                        <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $course['teacher'] }}</div>
                    </div>

                    <flux:badge size="sm" color="zinc">{{ $course['lessons'] }} lessons</flux:badge>
                </a>
            @endforeach
        </div>
    </flux:card>
</div>
