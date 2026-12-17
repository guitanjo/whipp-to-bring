<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Sende deine Einkaufsliste per Telegram und übertrage sie direkt in deine Bring!-Liste.">
        <meta name="theme-color" content="#f6f9fc">

        <title>Telegram to Bring! – Einkaufslisten von Telegram zu Bring!</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon-32x32.png') }}" type="image/png" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon-16x16.png') }}" type="image/png" sizes="16x16">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" sizes="180x180">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f6f9fc] font-sans text-slate-950 antialiased">
        <div class="relative isolate overflow-hidden">
            <div class="pointer-events-none absolute -left-40 top-28 -z-10 size-96 rounded-full bg-sky-200/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-36 top-0 -z-10 size-96 rounded-full bg-orange-100/70 blur-3xl"></div>

            <header class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 sm:px-8 lg:px-10">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="Telegram to Bring! Startseite">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-sky-600 text-white shadow-sm ring-1 ring-slate-200/70">
                        <x-app-logo-icon class="size-8" />
                    </span>
                    <span class="text-lg font-bold tracking-tight">Telegram <span class="text-sky-600">to Bring!</span></span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex" aria-label="Hauptnavigation">
                    <a href="#ablauf" class="transition hover:text-sky-700">So funktioniert's</a>
                    <a href="#funktionen" class="transition hover:text-sky-700">Funktionen</a>
                </nav>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-full bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">
                        Zum Dashboard
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-full bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">
                        Anmelden
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                @endauth
            </header>

            <main>
                <section class="mx-auto grid max-w-7xl items-center gap-14 px-5 pb-20 pt-10 sm:px-8 sm:pt-16 lg:grid-cols-[1.02fr_0.98fr] lg:gap-16 lg:px-10 lg:pb-28 lg:pt-20">
                    <div class="max-w-2xl">
                        <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-sky-200 bg-white/80 px-4 py-2 text-sm font-semibold text-sky-800 shadow-sm shadow-sky-950/5">
                            <span class="relative flex size-2.5">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-50"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span>
                            </span>
                            Telegram trifft Bring!
                        </div>

                        <h1 class="text-5xl font-bold leading-[1.04] tracking-tight text-slate-950 sm:text-6xl lg:text-7xl">
                            Deine Liste.<br>
                            <span class="text-sky-600">Direkt in Bring!</span>
                        </h1>
                        <p class="mt-7 max-w-xl text-lg leading-8 text-slate-600 sm:text-xl">
                            Schick deinem persönlichen Telegram-Bot eine Einkaufsliste als Nachricht oder Foto. Telegram to Bring! erkennt die Artikel und bringt sie direkt in deine Bring!-Liste.
                        </p>

                        <div class="mt-9 flex flex-col gap-4 sm:flex-row sm:items-center">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-7 py-4 text-base font-semibold text-white shadow-lg shadow-sky-600/20 transition hover:-translate-y-0.5 hover:bg-sky-700">
                                    Zum Dashboard
                                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-5"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-7 py-4 text-base font-semibold text-white shadow-lg shadow-sky-600/20 transition hover:-translate-y-0.5 hover:bg-sky-700">
                                    Jetzt loslegen
                                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-5"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </a>
                            @endauth
                            <span class="text-sm text-slate-500">Einfach anmelden und Integrationen verbinden</span>
                        </div>

                        <div class="mt-10 flex flex-wrap gap-x-7 gap-y-3 text-sm font-medium text-slate-600">
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-5 text-emerald-600"><path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                Text und Fotos
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-5 text-emerald-600"><path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                Dein persönlicher Bot
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-5 text-emerald-600"><path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                Importbestätigung in Telegram
                            </span>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl">
                        <div class="absolute -inset-4 rounded-[2.5rem] bg-gradient-to-br from-sky-200/70 via-white to-orange-100/80 blur-xl"></div>
                        <div class="relative min-h-[420px] overflow-hidden rounded-[2rem] border border-white bg-gradient-to-br from-sky-100 via-white to-orange-50 p-5 shadow-2xl shadow-slate-900/10 sm:min-h-[480px] sm:p-8">
                            <div class="absolute -right-14 -top-20 size-64 rounded-full border-[34px] border-white/40"></div>
                            <div class="absolute -bottom-28 -left-20 size-72 rounded-full bg-sky-200/40"></div>

                            <div class="absolute left-5 top-8 z-20 w-[77%] rounded-2xl border border-slate-100 bg-white p-4 shadow-xl shadow-slate-900/10 sm:left-8 sm:top-10 sm:w-[70%] sm:p-5">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#2aabee] text-white">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M21.5 4.5 18.3 20c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L5.7 13.6.8 12.1c-1.1-.3-1.1-1 .2-1.5L20 3.2c.9-.3 1.7.2 1.5 1.3Z" /></svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-900">Dein Telegram-Bot</p>
                                        <p class="text-xs text-slate-500">Einkaufsliste · gerade eben</p>
                                    </div>
                                    <span class="size-2 rounded-full bg-emerald-500"></span>
                                </div>
                                <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-700">
                                    Milch<br>Tomaten<br>2 × Haferdrink
                                </div>
                                <div class="mt-3 flex items-center justify-end gap-1 text-[11px] font-medium text-slate-400">
                                    gesendet
                                    <svg aria-hidden="true" viewBox="0 0 16 16" fill="none" class="size-3.5 text-sky-500"><path d="m2 8 3 3 5-6m-1 6 5-6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </div>
                            </div>

                            <div class="absolute bottom-8 right-5 z-20 w-[78%] rounded-2xl border border-emerald-100 bg-white p-4 shadow-xl shadow-slate-900/10 sm:bottom-10 sm:right-8 sm:w-[72%] sm:p-5">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5"><path d="m5 12 4.2 4.2L19 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-bold text-slate-900">Bring! ist aktualisiert</p>
                                        <p class="mt-1 text-sm leading-5 text-slate-600">3 Artikel zu deiner Liste hinzugefügt.</p>
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 text-xs font-medium text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Bestätigung direkt in Telegram
                                </div>
                            </div>

                            <span aria-hidden="true" class="absolute left-1/2 top-1/2 z-10 flex size-32 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-[1.75rem] bg-sky-600 text-white shadow-2xl shadow-sky-950/20 ring-4 ring-white sm:size-40">
                                <x-app-logo-icon class="size-20 sm:size-24" />
                            </span>
                        </div>
                    </div>
                </section>

                <section id="funktionen" class="border-y border-slate-200/80 bg-white/70">
                    <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:px-10 lg:py-24">
                        <div class="max-w-2xl">
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-sky-700">Weniger Tippen, mehr erledigt</p>
                            <h2 class="mt-4 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Alles, was deine Einkaufsliste braucht.</h2>
                            <p class="mt-4 text-lg leading-7 text-slate-600">Ein kurzer Weg von deiner Nachricht bis zum fertigen Eintrag in Bring!.</p>
                        </div>

                        <div class="mt-12 grid gap-5 md:grid-cols-3">
                            <article class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm shadow-slate-900/[0.03]">
                                <span class="flex size-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold text-slate-900">Dein Bot, dein Chat</h3>
                                <p class="mt-2 leading-7 text-slate-600">Verbinde deinen persönlichen Telegram-Bot und verknüpfe deinen Chat sicher mit einem einmaligen Code.</p>
                            </article>

                            <article class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm shadow-slate-900/[0.03]">
                                <span class="flex size-12 items-center justify-center rounded-2xl bg-orange-100 text-orange-700">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6"><rect x="3" y="3" width="18" height="18" rx="3" stroke="currentColor" stroke-width="1.7" /><circle cx="8.5" cy="8.5" r="1.5" stroke="currentColor" stroke-width="1.7" /><path d="m21 15-5-5L5 21" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold text-slate-900">Text oder Foto senden</h3>
                                <p class="mt-2 leading-7 text-slate-600">Schick deine Liste so, wie du sie gerade hast. Telegram to Bring! erkennt Artikel und Mengen aus Textnachrichten; Fotos lassen sich mit der optionalen Gemini-Bildanalyse importieren.</p>
                            </article>

                            <article class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm shadow-slate-900/[0.03]">
                                <span class="flex size-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6"><path d="M6 7h15l-1.5 9h-12L6 7Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /><path d="M6 7 5 3H2m6 17a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm10 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold text-slate-900">Direkt in Bring!</h3>
                                <p class="mt-2 leading-7 text-slate-600">Erkannte Einträge werden gesammelt in deine Bring!-Liste übernommen. Der Bot meldet zurück, wenn der Import fertig ist.</p>
                            </article>
                        </div>
                    </div>
                </section>

                <section id="ablauf" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:px-10 lg:py-24">
                    <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:items-start">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-sky-700">In drei Schritten</p>
                            <h2 class="mt-4 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Einmal verbinden.<br>Dann einfach schicken.</h2>
                            <p class="mt-5 max-w-md leading-7 text-slate-600">Deine Bring!-Verbindung und dein Telegram-Bot werden in deinen Einstellungen eingerichtet.</p>
                            <a href="https://github.com/guitanjo/whipp-to-bring#integrationen-verbinden" class="mt-7 inline-flex items-center gap-2 text-sm font-semibold text-sky-700 transition hover:text-sky-900">
                                Einrichtung im Detail ansehen
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </a>
                        </div>

                        <ol class="grid gap-4 sm:grid-cols-3">
                            <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                <span class="flex size-10 items-center justify-center rounded-full bg-slate-950 text-sm font-bold text-white">01</span>
                                <h3 class="mt-5 font-bold text-slate-900">Bring! verbinden</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Hinterlege deine Bring!-Zugangsdaten in den Integrationseinstellungen.</p>
                            </li>
                            <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                <span class="flex size-10 items-center justify-center rounded-full bg-slate-950 text-sm font-bold text-white">02</span>
                                <h3 class="mt-5 font-bold text-slate-900">Telegram verknüpfen</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Verbinde deinen Bot und sende den persönlichen Start-Code im Chat.</p>
                            </li>
                            <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                <span class="flex size-10 items-center justify-center rounded-full bg-slate-950 text-sm font-bold text-white">03</span>
                                <h3 class="mt-5 font-bold text-slate-900">Liste losschicken</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Sende Text oder Foto – die importierten Artikel erscheinen in Bring!.</p>
                            </li>
                        </ol>
                    </div>
                </section>

                <section class="px-5 pb-20 sm:px-8 lg:px-10 lg:pb-24">
                    <div class="mx-auto flex max-w-7xl flex-col gap-8 overflow-hidden rounded-[2rem] bg-slate-950 px-7 py-10 text-white sm:px-10 sm:py-12 lg:flex-row lg:items-center lg:justify-between lg:px-14">
                        <div class="max-w-2xl">
                            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-sky-300">Deine Liste ist schon fast fertig</p>
                            <h2 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Mach aus Nachrichten deine Einkaufsliste.</h2>
                            <p class="mt-4 leading-7 text-slate-300">Melde dich an, verbinde deine Integrationen und schick deine nächste Liste einfach per Telegram.</p>
                        </div>
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-sm font-bold text-slate-950 transition hover:bg-sky-100">
                                Zum Dashboard
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-sm font-bold text-slate-950 transition hover:bg-sky-100">
                                Jetzt anmelden
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </a>
                        @endauth
                    </div>
                </section>
            </main>

            <footer class="border-t border-slate-200 bg-white/60">
                <div class="mx-auto flex max-w-7xl flex-col gap-4 px-5 py-7 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                    <p class="font-medium text-slate-600">Telegram to Bring! <span class="font-normal text-slate-400">· Einkaufslisten über Telegram nach Bring!</span></p>
                    <a href="https://github.com/guitanjo/whipp-to-bring" class="font-medium transition hover:text-sky-700">Auf GitHub ansehen</a>
                </div>
            </footer>
        </div>
    </body>
</html>