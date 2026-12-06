@props(['selected', 'sites', 'panel'])

{{-- Site switcher: "All sites" or one site. See Modules\Sites\Filament\SiteSwitcherPlugin. --}}
<div class="mv-site-switcher" style="margin-bottom: 0.75rem;">
    <x-filament::dropdown placement="bottom-start" width="xs" teleport>
        <x-slot name="trigger">
            <button type="button" class="fi-tenant-menu-trigger" style="width: 100%;">
                <x-filament::icon
                    :icon="$selected ? \Filament\Support\Icons\Heroicon::OutlinedNewspaper : \Filament\Support\Icons\Heroicon::OutlinedSquares2x2"
                    class="fi-size-lg"
                />
                <span class="fi-tenant-menu-trigger-text" x-show="$store.sidebar.isOpen">
                    <span class="fi-tenant-menu-trigger-current-tenant-label">Managing</span>
                    <span class="fi-tenant-menu-trigger-tenant-name">{{ $selected?->name ?? 'All sites' }}</span>
                </span>
                <x-filament::icon
                    :icon="\Filament\Support\Icons\Heroicon::ChevronDown"
                    class="fi-size-sm"
                    x-show="$store.sidebar.isOpen"
                />
            </button>
        </x-slot>

        <x-filament::dropdown.list>
            <x-filament::dropdown.list.item
                tag="a"
                :href="$panel->route('switch-site', ['site' => 'all'])"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2"
                :color="$selected ? 'gray' : 'primary'"
            >
                All sites
            </x-filament::dropdown.list.item>
        </x-filament::dropdown.list>

        <x-filament::dropdown.list>
            @forelse ($sites as $site)
                <x-filament::dropdown.list.item
                    tag="a"
                    :href="$panel->route('switch-site', ['site' => $site->id])"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedNewspaper"
                    :color="$selected?->id === $site->id ? 'primary' : 'gray'"
                    :badge="$site->status->getLabel()"
                    :badge-color="$site->status->getColor()"
                >
                    {{ $site->name }}
                </x-filament::dropdown.list.item>
            @empty
                <x-filament::dropdown.list.item disabled>No sites yet</x-filament::dropdown.list.item>
            @endforelse
        </x-filament::dropdown.list>

        @if ($selected?->url())
            <x-filament::dropdown.list>
                <x-filament::dropdown.list.item
                    tag="a"
                    :href="$selected->url()"
                    target="_blank"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowTopRightOnSquare"
                >
                    Open {{ $selected->name }}
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>
        @endif
    </x-filament::dropdown>
</div>
