<footer>
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-2 px-4 py-6 text-xs text-foreground-muted md:px-6 lg:px-8">
        <x-compass::source-link :source-url="$organisationUrl">{{ $organisation }}</x-compass::source-link>
        <span>&middot;</span>
        <x-compass::source-link :source-url="$releaseUrl">Compass {{ $compassVersion }}</x-compass::source-link>
        <span>&middot;</span>
        <x-compass::source-link :source-url="$repositoryUrl">{{ __('compass::footer.source_code') }}</x-compass::source-link>
        <span>&middot;</span>
        <x-compass::source-link :source-url="$issuesUrl">{{ __('compass::footer.report_bug') }}</x-compass::source-link>
    </div>
</footer>
