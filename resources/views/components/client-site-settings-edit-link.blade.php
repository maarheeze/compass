<a
    href="{{ $url }}"
    aria-label="{{ __('compass::client-site-settings.edit') }}"
    title="{{ __('compass::client-site-settings.edit') }}"
    {{ $attributes->merge(['class' => 'text-foreground-muted hover:text-accent']) }}>
    <x-compass::icons.gear />
</a>
