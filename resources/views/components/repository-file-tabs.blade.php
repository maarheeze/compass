<x-compass::sidebar-section :title="__('compass::repository.files')">
    <ul class="-mx-2 space-y-1">
        @foreach ($tabs as $tab)
            <x-compass::sidebar-link :url="$tab->url" :is-selected="$tab->isActive" :count="$tab->count">
                <span class="min-w-0 break-words">{{ $tab->label }}</span>
            </x-compass::sidebar-link>
        @endforeach
    </ul>
</x-compass::sidebar-section>
