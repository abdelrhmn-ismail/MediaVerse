{{-- Light / dark switch in the top bar of both admin panels. Uses Filament's own theme store,
     so the choice is saved (localStorage) and the user-menu switcher stays in step. --}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
    x-bind:aria-label="$store.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
    x-bind:title="$store.theme === 'dark' ? 'Light mode' : 'Dark mode'"
    class="mv-theme-toggle"
>
    <span x-show="$store.theme === 'dark'" x-cloak>{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSun) }}</span>
    <span x-show="$store.theme !== 'dark'" x-cloak>{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedMoon) }}</span>
</button>
