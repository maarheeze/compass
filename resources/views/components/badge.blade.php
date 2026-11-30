<span
    @class([
        'whitespace-nowrap rounded-full border px-2 text-xs font-medium',
        'border-red-600/40 text-red-700 dark:border-red-400/40 dark:text-red-400' => $badgeType === $badgeType::DANGER,
        'border-sky-600/40 text-sky-700 dark:border-sky-400/40 dark:text-sky-400' => $badgeType === $badgeType::INFO,
        'border-border text-foreground-muted' => $badgeType === $badgeType::NEUTRAL,
        'border-open/40 text-open' => $badgeType === $badgeType::SUCCESS,
        'border-amber-600/40 text-amber-700 dark:border-amber-400/40 dark:text-amber-400' => $badgeType === $badgeType::WARNING,
    ])
>{{ $slot }}</span>
