<form method="POST" action="{{ $updateUrl }}" class="space-y-4">
    @csrf
    @method('PATCH')

    <div class="divide-y divide-border overflow-hidden rounded-md border border-border bg-canvas text-sm">
        <div class="grid gap-2 px-4 py-3 md:grid-cols-3 md:gap-6">
            <div class="space-y-1">
                <p id="check" class="font-medium text-foreground">{{ __('compass::site-client-settings.check') }}</p>
                <p class="text-xs text-foreground-muted">{{ __('compass::site-client-settings.check_hint') }}</p>
            </div>
            <div class="space-y-1 md:col-span-2">
                <div role="radiogroup" aria-labelledby="check" class="flex flex-wrap items-center gap-4">
                    @foreach ($checks as $siteClientSettingsCheck)
                        <label class="flex cursor-pointer items-center gap-2 text-foreground">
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
                @error('check')
                    <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-2 px-4 py-3 md:grid-cols-3 md:gap-6">
            <div class="space-y-1">
                <label for="key" class="block font-medium text-foreground">{{ __('compass::site-client-settings.key') }}</label>
                <p class="text-xs text-foreground-muted">{{ __('compass::site-client-settings.key_hint') }}</p>
            </div>
            <div class="space-y-1 md:col-span-2">
                <input
                    id="key"
                    name="key"
                    type="text"
                    value="{{ $key }}"
                    class="w-full rounded-md border border-border bg-canvas px-2 py-1 font-mono text-sm text-foreground" />
                @error('key')
                    <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-2 px-4 py-3 md:grid-cols-3 md:gap-6">
            <div class="space-y-1">
                <label for="path" class="block font-medium text-foreground">{{ __('compass::site-client-settings.path') }}</label>
                <p class="text-xs text-foreground-muted">{{ __('compass::site-client-settings.path_hint') }}</p>
            </div>
            <div class="space-y-1 md:col-span-2">
                <input
                    id="path"
                    name="path"
                    type="text"
                    value="{{ $path }}"
                    placeholder="{{ __('compass::site-client-settings.path_placeholder') }}"
                    class="w-full rounded-md border border-border bg-canvas px-2 py-1 font-mono text-sm text-foreground" />
                @error('path')
                    <p class="text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 text-sm">
        <x-compass::primary-button>{{ __('compass::site-client-settings.save') }}</x-compass::primary-button>
        <a href="{{ $cancelUrl }}" class="text-foreground-muted hover:underline">{{ __('compass::site-client-settings.cancel') }}</a>
    </div>
</form>
