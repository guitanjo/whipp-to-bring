<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f9fc] font-sans text-slate-950 antialiased dark:bg-zinc-950 dark:text-slate-100">
        <div class="relative isolate flex min-h-svh flex-col overflow-hidden">
            <div class="pointer-events-none absolute -left-40 top-28 -z-10 size-96 rounded-full bg-sky-200/40 blur-3xl dark:bg-sky-900/30"></div>
            <div class="pointer-events-none absolute -right-36 top-0 -z-10 size-96 rounded-full bg-orange-100/70 blur-3xl dark:bg-orange-950/20"></div>

            <header class="mx-auto flex w-full max-w-7xl items-center px-5 py-5 sm:px-8 lg:px-10">
                <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="Telegram to Bring! Startseite" wire:navigate>
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-sky-600 text-white shadow-sm ring-1 ring-slate-200/70 dark:bg-sky-500 dark:text-slate-950">
                        <x-app-logo-icon class="size-8" />
                    </span>
                    <span class="text-lg font-bold tracking-tight">Telegram <span class="text-sky-600 dark:text-sky-400">to Bring!</span></span>
                </a>
            </header>

            <main class="flex flex-1 items-center justify-center px-5 pb-12 sm:px-8">
                <div class="w-full max-w-md rounded-3xl border border-white bg-white/90 p-6 shadow-xl shadow-slate-900/10 backdrop-blur-sm sm:p-9 dark:border-zinc-800 dark:bg-zinc-900/90">
                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </main>

            <footer class="px-5 pb-6 text-center text-sm text-slate-500 dark:text-slate-400">
                Einkaufslisten direkt von Telegram nach Bring!
            </footer>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
