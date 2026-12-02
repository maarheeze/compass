<a
    href="{{ $url }}"
    aria-label="{{ __('compass::site-client-settings.edit') }}"
    title="{{ __('compass::site-client-settings.edit') }}"
    {{ $attributes->merge(['class' => 'text-foreground-muted hover:text-accent']) }}>
    <x-compass::icons.gear />
</a>
