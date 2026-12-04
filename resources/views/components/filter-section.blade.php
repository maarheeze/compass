<x-compass::sidebar-section :title="$filter->title">
    <ul class="-mx-2 space-y-1">
        @foreach ($filter->options as $filterOption)
            <x-compass::sidebar-link :url="$optionUrl($filterOption)" :is-selected="$isSelected($filterOption)" :count="$filterOption->count">
                @if ($filterOption->avatarUrl !== null)
                    <x-compass::avatar-image :name="$filterOption->label" :image-url="$filterOption->avatarUrl" class="size-5" />
                @endif
                <span class="min-w-0 break-words">{{ $filterOption->label }}</span>
            </x-compass::sidebar-link>
        @endforeach
    </ul>
    @if ($isFiltered)
        <a href="{{ $unfilteredUrl }}" class="text-accent hover:underline">{{ __('compass::filter.clear') }}</a>
    @endif
</x-compass::sidebar-section>
