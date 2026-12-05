<x-ui.button
    variant="ghost"
    size="icon"
    x-data="{ dark: document.documentElement.classList.contains('dark') }"
    x-on:click="dark = ! dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
    x-bind:aria-label="dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
    {{ $attributes }}
>
    <x-ui.icon name="sun" x-show="dark" x-cloak />
    <x-ui.icon name="moon" x-show="! dark" />
</x-ui.button>
