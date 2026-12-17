<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="min-h-svh bg-[#f6f9fc] dark:bg-zinc-950">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
