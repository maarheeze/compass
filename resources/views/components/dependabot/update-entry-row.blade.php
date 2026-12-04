<tr>
    <td class="px-4 py-2">
        <div class="flex items-center justify-between gap-4">
            <span class="truncate font-mono text-foreground">{{ $dependabotUpdateEntry->packageEcosystem() }}</span>
            @if ($dependabotUpdateEntry->targetBranch() !== null)
                <span class="shrink-0 font-mono text-foreground-muted">{{ $dependabotUpdateEntry->targetBranch() }}</span>
            @endif
        </div>
        @if ($brokenRuleMessages->isNotEmpty())
            <dl class="mt-1 grid grid-cols-2 gap-x-4 gap-y-0.5 text-xs">
                @foreach ($brokenRuleMessages as $setting => $settingMessages)
                    <dt class="break-all font-mono text-foreground-muted">{{ $setting }}</dt>
                    <dd class="text-red-700 dark:text-red-400">
                        @foreach ($settingMessages as $settingMessage)
                            <div>{{ $settingMessage }}</div>
                        @endforeach
                    </dd>
                @endforeach
            </dl>
        @endif
    </td>
</tr>
