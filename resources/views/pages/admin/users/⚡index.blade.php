<?php

use App\Support\PreviewData;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Users')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $users = PreviewData::users();

        return [
            'role' => PreviewData::role(),
            'users' => $users,
            'current' => PreviewData::currentUser(),
            'admins' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'admin')),
            'teachers' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'teacher')),
            'students' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'student')),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-page-header
        title="Users"
        :subtitle="__(':users people · :admins admins · :teachers teachers · :students students', ['users' => count($users), 'admins' => $admins, 'teachers' => $teachers, 'students' => $students])"
    >
        <x-slot name="breadcrumbs">
            <flux:breadcrumbs.item :href="route('admin.index')" wire:navigate>
                {{ __('Admin') }}
            </flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Users') }}</flux:breadcrumbs.item>
        </x-slot>

        <x-slot name="actions">
            <flux:button variant="primary" icon="plus" x-on:click="$flux.modal('invite-user').show()">
                {{ __('Invite user') }}
            </flux:button>
        </x-slot>
    </x-page-header>

    @if ($role !== 'admin')
        <flux:callout icon="lock-closed" variant="secondary">
            <flux:callout.heading>{{ __('Admins only') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('User management is restricted to administrators. Switch the preview role to Admin in the bar above to exercise these actions.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div
        x-data="{
            q: '',
            role: 'all',
            empty: false,
            filter() {
                let visible = 0;
                this.$refs.rows.querySelectorAll('[data-user]').forEach((el) => {
                    const matchesQuery = el.dataset.search.includes(this.q.toLowerCase());
                    const matchesRole = this.role === 'all' || el.dataset.role === this.role;
                    const show = matchesQuery && matchesRole;
                    el.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                this.empty = visible === 0;
            },
        }"
        x-init="filter()"
    >
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <flux:input
                x-model="q"
                x-on:input="filter()"
                icon="magnifying-glass"
                placeholder="Search by name or email..."
                class="sm:max-w-sm"
            />

            <flux:select x-model="role" x-on:change="filter()" class="sm:w-44">
                <option value="all">All roles</option>
                <option value="admin">Admins</option>
                <option value="teacher">Teachers</option>
                <option value="student">Students</option>
            </flux:select>
        </div>

        <div x-ref="rows">
            <flux:card>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>User</flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Joined</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column align="end">
                            <span class="sr-only">{{ __('Actions') }}</span>
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($users as $user)
                            <flux:table.row
                                :key="$user['email']"
                                data-user
                                data-role="{{ $user['role'] }}"
                                data-search="{{ strtolower($user['name'].' '.$user['email']) }}"
                            >
                                <flux:table.cell>
                                    <div class="flex items-center gap-3">
                                        <flux:avatar size="sm" :name="$user['name']" />

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 truncate font-medium text-zinc-800 dark:text-white">
                                                {{ $user['name'] }}
                                                @if ($user['email'] === $current['email'])
                                                    <span class="text-zinc-400 dark:text-zinc-500">({{ __('you') }})</span>
                                                @endif
                                            </div>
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

                                <flux:table.cell>{{ $user['joined'] }}</flux:table.cell>

                                <flux:table.cell>
                                    @if ($user['verified'])
                                        <flux:badge size="sm" color="lime" icon="check">{{ __('Verified') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="amber" icon="clock">{{ __('Unverified') }}</flux:badge>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />

                                        <flux:menu>
                                            <flux:menu.item
                                                as="button"
                                                icon="shield-check"
                                                class="w-full"
                                                x-on:click="$flux.modal('change-role-{{ $user['email'] }}').show()"
                                            >
                                                {{ __('Change role') }}
                                            </flux:menu.item>

                                            @if ($user['email'] !== $current['email'])
                                                <flux:menu.separator />

                                                <flux:menu.item
                                                    as="button"
                                                    icon="trash"
                                                    class="w-full"
                                                    x-on:click="$flux.modal('delete-user-{{ $user['email'] }}').show()"
                                                >
                                                    {{ __('Delete user') }}
                                                </flux:menu.item>
                                            @endif
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>

        <div x-show="empty" x-cloak>
            <x-empty-state
                icon="magnifying-glass"
                title="No users match your filters"
                description="Try a different name, email, or role."
            />
        </div>
    </div>

    <flux:modal name="invite-user" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Invite a user') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('In the finished app this sends a signed invitation link by email.') }}
                </flux:text>
            </div>

            <div class="flex flex-col gap-4">
                <flux:field>
                    <flux:label>{{ __('Email address') }}</flux:label>
                    <flux:input type="email" placeholder="person@example.com" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Role') }}</flux:label>
                    <flux:select>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Admin</option>
                    </flux:select>
                    <flux:description>{{ __('Students can enroll, teachers can publish courses, admins manage everything.') }}</flux:description>
                </flux:field>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button
                    variant="primary"
                    x-on:click="$flux.modal('invite-user').close(); $flux.toast({ text: 'UI preview — invitation is not sent', variant: 'success' })"
                >
                    {{ __('Send invitation') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    @foreach ($users as $user)
        <flux:modal name="change-role-{{ $user['email'] }}" class="max-w-md">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Change role') }}</flux:heading>
                    <flux:text class="mt-1">
                        {{ __('Update what :name can do on the platform.', ['name' => $user['name']]) }}
                    </flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Role') }}</flux:label>
                    <flux:select>
                        <option value="student" @selected($user['role'] === 'student')>Student</option>
                        <option value="teacher" @selected($user['role'] === 'teacher')>Teacher</option>
                        <option value="admin" @selected($user['role'] === 'admin')>Admin</option>
                    </flux:select>
                </flux:field>

                <flux:callout icon="information-circle" variant="secondary">
                    <flux:callout.text>
                        {{ __('Demoting a teacher who still owns courses is blocked in the finished app. Promoting a student clears their enrollments.') }}
                    </flux:callout.text>
                </flux:callout>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button
                        variant="primary"
                        x-on:click="$flux.modal('change-role-{{ $user['email'] }}').close(); $flux.toast({ text: 'UI preview — role is unchanged', variant: 'success' })"
                    >
                        {{ __('Save role') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>

        @if ($user['email'] !== $current['email'])
            <flux:modal name="delete-user-{{ $user['email'] }}" class="max-w-md">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('Delete this user?') }}</flux:heading>
                        <flux:text class="mt-2">
                            {{ __(':name will lose access. Their enrollments are removed with the account.', ['name' => $user['name']]) }}
                        </flux:text>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>

                        <flux:button
                            variant="danger"
                            x-on:click="$flux.modal('delete-user-{{ $user['email'] }}').close(); $flux.toast({ text: 'UI preview — user not deleted', variant: 'danger' })"
                        >
                            {{ __('Delete user') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
        @endif
    @endforeach
</div>
