<x-compass::layouts.plain>
    <x-slot:title>{{ __('compass::authentication.sign_in') }}</x-slot:title>
    <div class="space-y-1">
        <h1 class="text-lg font-semibold text-foreground"><x-compass::brand /></h1>
        <p class="text-sm text-foreground-muted">{{ __('compass::authentication.tagline') }}</p>
    </div>

    @error('github')
        <p class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950 dark:text-red-300">{{ $message }}</p>
    @enderror

    <x-compass::git-hub-sign-in-link />

    <p class="text-xs text-foreground-muted">
        {!! __('compass::authentication.scopes', [
            'read_org' => '<code>read:org</code>',
            'user_email' => '<code>user:email</code>',
        ]) !!}
    </p>
</x-compass::layouts.plain>
