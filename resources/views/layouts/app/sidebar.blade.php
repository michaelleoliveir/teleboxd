<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-tlbx-bg">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-tlbx-border bg-tlbx-card">
            <flux:sidebar.header>
                <a href="{{ route('shows.index') }}" wire:navigate>
                    <x-teleboxd-logo size="sm" />
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group class="grid">
                    <flux:sidebar.item icon="layout-grid" :href="route('shows.catalog')" :current="request()->routeIs('shows.catalog')" wire:navigate>
                        {{ __('Shows') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="fire" :href="route('reviews.popular')" :current="request()->routeIs('reviews.popular')" wire:navigate>
                        {{ __('Popular reviews') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="bolt" :href="route('activity.index')" :current="request()->routeIs('activity.index')" wire:navigate>
                        {{ __('Activity') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.index', 'users.all')" wire:navigate>
                        {{ __('Members') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="\Illuminate\Support\Facades\Auth::user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-tlbx-border bg-tlbx-card lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="\Illuminate\Support\Facades\Auth::user()->initials()"
                    :avatar="Auth::user()->avatar_url"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="\Illuminate\Support\Facades\Auth::user()->name"
                                    :initials="\Illuminate\Support\Facades\Auth::user()->initials()"
                                    :src="Auth::user()->avatar_url"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ \Illuminate\Support\Facades\Auth::user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ \Illuminate\Support\Facades\Auth::user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('users.profile', \Illuminate\Support\Facades\Auth::user())" icon="user" wire:navigate>
                            {{ __('Profile') }}
                        </flux:menu.item>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
