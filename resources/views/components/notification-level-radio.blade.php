<label class="flex cursor-pointer items-center justify-center">
    <input
        type="radio"
        name="notification_channels[{{ $notificationChannel->value }}]"
        value="{{ $alertLevel?->value }}"
        @checked($isChosen)
        class="size-4 cursor-pointer" />
</label>
