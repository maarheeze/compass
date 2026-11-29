<form method="POST" action="{{ $deleteUrl }}" data-compass-sends-without-refresh {{ $attributes }}>
    @csrf
    @method('DELETE')
    <x-compass::button>{{ __('compass::failed-job.delete') }}</x-compass::button>
</form>
