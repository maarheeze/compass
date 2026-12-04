<x-compass::repository-file-page :repository="$repository" :repository-file="$repositoryFile">
    <x-compass::list>
        <x-slot:icon>
            <x-compass::icons.file-code />
        </x-slot:icon>
        <x-slot:title>dependabot.yml</x-slot:title>
        <x-slot:rows>
            @foreach ($repository->dependabotYml->update_entries as $dependabotUpdateEntry)
                <x-compass::dependabot.update-entry-row :repository="$repository" :dependabot-update-entry="$dependabotUpdateEntry" />
            @endforeach
        </x-slot:rows>
    </x-compass::list>
</x-compass::repository-file-page>
