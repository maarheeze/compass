<form method="POST" action="{{ $updateUrl }}" class="space-y-4 rounded-md border border-border bg-canvas px-4 py-3 text-sm">
    @csrf
    @method('PATCH')

    <div class="space-y-1">
        <label for="path" class="block font-medium text-foreground">{{ __('compass::site-client-settings.path') }}</label>
        <input
            id="path"
            name="path"
            type="text"
            value="{{ $path }}"
            placeholder="{{ __('compass::site-client-settings.path_placeholder') }}"
            class="w-full rounded-md border border-border bg-canvas px-2 py-1 font-mono text-sm text-foreground" />
        <p class="text-xs text-foreground-muted">{{ __('compass::site-client-settings.path_hint') }}</p>
        @error('path')
            <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
        @enderror
    </div>

    <fieldset class="space-y-1">
        <legend class="block font-medium text-foreground">{{ __('compass::site-client-settings.check') }}</legend>
        <div class="flex flex-wrap items-center gap-4">
            @foreach ($checks as $siteClientSettingsCheck)
                <label class="flex cursor-pointer items-center gap-2 text-foreground-muted">
                    <input
                        type="radio"
                        name="check"
                        value="{{ $siteClientSettingsCheck->value }}"
                        @checked($siteClientSettingsCheck === $check)
                        class="size-4 cursor-pointer" />
                    <x-compass::enum-label :labelled-enum="$siteClientSettingsCheck" />
                </label>
            @endforeach
        </div>
        <p class="text-xs text-foreground-muted">{{ __('compass::site-client-settings.check_hint') }}</p>
        @error('check')
            <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="flex items-center gap-2">
        <x-compass::button>{{ __('compass::site-client-settings.save') }}</x-compass::button>
        <a href="{{ $cancelUrl }}" class="text-foreground-muted hover:underline">{{ __('compass::site-client-settings.cancel') }}</a>
    </div>
</form>
