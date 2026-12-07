<nav class="flex items-center gap-1 text-sm text-foreground-muted">
    <a href="{{ $subjectListUrl }}" class="hover:text-accent hover:underline">{{ $subjectListLabel }}</a>
    <span>›</span>
    <x-compass::alert-subject-link :alert-subject="$alertSubject" />
</nav>
