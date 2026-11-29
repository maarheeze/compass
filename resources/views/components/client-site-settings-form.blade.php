<form method="POST" action="{{ $updateUrl }}" class="space-y-4 rounded-md border border-border bg-canvas px-4 py-3 text-sm">
    @csrf
    @method('PATCH')

    <div class="space-y-1">
        <label for="path" class="block font-medium text-foreground">{{ __('compass::client-site-settings.path') }}</label>
        <input
            id="path"
            name="path"
            type="text"
            value="{{ $path }}"
            placeholder="{{ __('compass::client-site-settings.path_placeholder') }}"
            class="w-full rounded-md border border-border bg-canvas px-2 py-1 font-mono text-sm text-foreground" />
        <p class="text-xs text-foreground-muted">{{ __('compass::client-site-settings.path_hint') }}</p>
        @error('path')
            <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2">
        <x-compass::button>{{ __('compass::client-site-settings.save') }}</x-compass::button>
        <a href="{{ $cancelUrl }}" class="text-foreground-muted hover:underline">{{ __('compass::client-site-settings.cancel') }}</a>
    </div>
</form>
