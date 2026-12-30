@php($user = auth()->user())

<x-ui.dropdown>
    <x-slot:trigger>
        <x-ui.button variant="ghost" class="gap-2 px-2" aria-label="Menu pengguna">
            @if ($user->avatar)
                <img src="{{ $user->avatar->variantUrl('square') }}" alt="" class="size-7 rounded-full object-cover">
            @else
                <span class="flex size-7 items-center justify-center rounded-full bg-muted text-xs font-semibold uppercase">{{ Str::substr($user->name, 0, 1) }}</span>
            @endif
            <span class="hidden max-w-32 truncate sm:inline">{{ $user->name }}</span>
            <x-ui.icon name="chevron-down" class="text-muted-foreground" />
        </x-ui.button>
    </x-slot:trigger>

    <x-ui.dropdown.label>
        <div class="truncate">{{ $user->name }}</div>
        <div class="truncate text-xs font-normal text-muted-foreground">{{ $user->role->label() }}</div>
    </x-ui.dropdown.label>
    <x-ui.dropdown.separator />
    @if (Route::has('dashboard.profile'))
        <x-ui.dropdown.item :href="route('dashboard.profile')" wire:navigate>
            <x-ui.icon name="user" /> Profil
        </x-ui.dropdown.item>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <x-ui.dropdown.item type="submit" variant="destructive">
            <x-ui.icon name="log-out" /> Keluar
        </x-ui.dropdown.item>
    </form>
</x-ui.dropdown>
