{{ $alertSubject->server->name }} &middot; <x-compass::enum-label :labelled-enum="$alertSubject->type" /> {{ $alertSubject->operator->symbol() }} {{ $alertSubject->threshold }}%
