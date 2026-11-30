<x-compass::layouts.app>
    <x-slot:title>{{ $title }}</x-slot:title>
    <main class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm space-y-6 rounded-md border border-border bg-canvas p-8">
            {{ $slot }}
        </div>
    </main>
</x-compass::layouts.app>
