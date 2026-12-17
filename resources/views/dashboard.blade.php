<x-layouts::app :title="__('Dashboard')">
    <section class="mx-auto flex w-full max-w-7xl flex-col gap-8">
        <div class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-sky-600 to-sky-700 px-6 py-9 text-white shadow-xl shadow-sky-900/10 sm:px-10 sm:py-12">
            <div class="pointer-events-none absolute -right-12 -top-20 size-64 rounded-full border-[34px] border-white/10"></div>
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-sky-100">Telegram to Bring!</p>
            <h1 class="mt-3 max-w-2xl text-3xl font-bold tracking-tight sm:text-4xl">Deine Einkaufsliste. Direkt in Bring!</h1>
            <p class="mt-4 max-w-2xl leading-7 text-sky-50">Verbinde dein Bring!-Konto und deinen persönlichen Telegram-Bot. Danach kannst du Einkaufslisten als Nachricht oder Foto senden.</p>
            <a href="{{ route('integrations.edit') }}" class="mt-7 inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-semibold text-sky-700 shadow-sm transition hover:bg-sky-50" wire:navigate>
                Integrationen verwalten
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </a>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <span class="flex size-10 items-center justify-center rounded-xl bg-sky-100 text-sm font-bold text-sky-700 dark:bg-sky-900/50 dark:text-sky-300">01</span>
                <h2 class="mt-5 text-lg font-bold text-slate-900 dark:text-white">Bring! verbinden</h2>
                <p class="mt-2 leading-7 text-slate-600 dark:text-slate-300">Hinterlege deine Bring!-Zugangsdaten sicher in den Integrationen.</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <span class="flex size-10 items-center justify-center rounded-xl bg-sky-100 text-sm font-bold text-sky-700 dark:bg-sky-900/50 dark:text-sky-300">02</span>
                <h2 class="mt-5 text-lg font-bold text-slate-900 dark:text-white">Telegram verbinden</h2>
                <p class="mt-2 leading-7 text-slate-600 dark:text-slate-300">Verbinde deinen Bot aus BotFather und verknüpfe anschließend deinen Chat.</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <span class="flex size-10 items-center justify-center rounded-xl bg-sky-100 text-sm font-bold text-sky-700 dark:bg-sky-900/50 dark:text-sky-300">03</span>
                <h2 class="mt-5 text-lg font-bold text-slate-900 dark:text-white">Liste senden</h2>
                <p class="mt-2 leading-7 text-slate-600 dark:text-slate-300">Sende deinem Bot eine Textliste oder ein Foto – die Artikel werden zu Bring! hinzugefügt.</p>
            </article>
        </div>
    </section>
</x-layouts::app>
