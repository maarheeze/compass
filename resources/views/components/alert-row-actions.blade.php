@props(['alert'])

<x-compass::alert-assign-button :alert="$alert" data-compass-sends-without-refresh="replace">
    <x-compass::icon-button :label="__('compass::alert.assign_to_me')">
        <x-compass::icons.person-add />
    </x-compass::icon-button>
</x-compass::alert-assign-button>
<x-compass::alert-unassign-button :alert="$alert" data-compass-sends-without-refresh="replace">
    <x-compass::icon-button :label="__('compass::alert.unassign')">
        <x-compass::icons.person-slash />
    </x-compass::icon-button>
</x-compass::alert-unassign-button>
<x-compass::alert-mute-button :alert="$alert" data-compass-sends-without-refresh="replace">
    <x-compass::icon-button :label="__('compass::alert.mute')">
        <x-compass::icons.bell-slash />
    </x-compass::icon-button>
</x-compass::alert-mute-button>
<x-compass::alert-unmute-button :alert="$alert" data-compass-sends-without-refresh="replace">
    <x-compass::icon-button :label="__('compass::alert.unmute')">
        <x-compass::icons.bell />
    </x-compass::icon-button>
</x-compass::alert-unmute-button>
<x-compass::alert-mark-done-button :alert="$alert" data-compass-sends-without-refresh="remove">
    <x-compass::icon-button :label="__('compass::alert.mark_done')">
        <x-compass::icons.check />
    </x-compass::icon-button>
</x-compass::alert-mark-done-button>
<x-compass::alert-reopen-button :alert="$alert" data-compass-sends-without-refresh="replace">
    <x-compass::icon-button :label="__('compass::alert.reopen')">
        <x-compass::icons.issue-reopened />
    </x-compass::icon-button>
</x-compass::alert-reopen-button>
