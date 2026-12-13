
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Timewise') </title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Navigation Stylesheet -->
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/navigation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-motion.css') }}">
    <link rel="stylesheet" href="{{ asset('css/timewise-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/request-loading.css') }}">
    
    {{-- Each page adds its own stylesheet here with @push('styles') --}}
    @stack('styles')
    <style>
        @keyframes account-restored-countdown {
            to { transform: scaleX(0); }
        }

        .account-restored-backdrop {
            background: rgba(47, 33, 28, .42);
            backdrop-filter: blur(4px);
        }

        .account-restored-modal {
            position: relative;
            width: min(100%, 520px);
            min-height: 260px;
            max-height: calc(100vh - 2rem);
            border-color: var(--tw-line);
            background: var(--tw-bg);
            color: var(--tw-ink);
            font-family: var(--tw-font);
            box-shadow: 0 18px 42px rgba(58, 39, 29, .18);
        }

        @media (max-height: 500px) {
            .account-restored-modal {
                min-height: 0;
                padding: 18px;
            }
        }

        .account-restored-modal__icon {
            background: var(--tw-green-bg);
            color: var(--tw-green);
        }

        .account-restored-modal__title {
            color: var(--tw-brown);
        }

        .account-restored-modal__copy {
            color: var(--tw-muted);
        }

        .account-restored-modal__details {
            background: var(--tw-card);
            color: var(--tw-brown);
        }

        .account-restored-modal__close {
            position: absolute;
            top: 14px;
            right: 14px;
            z-index: 1;
            color: var(--tw-muted);
        }

        .account-restored-modal__close:hover {
            background: var(--tw-peach-soft);
            color: var(--tw-brown);
        }

        .account-restored-timer-track {
            background: var(--tw-line);
        }

        .account-restored-countdown {
            display: block;
            height: 100%;
            transform-origin: left;
            animation: account-restored-countdown 5s linear forwards;
            background: var(--tw-green);
        }
    </style>
</head>

<body class="font-sans antialiased">

    <div class="tw-app">

        {{-- Breeze navigation customized as TimeWise sidebar --}}
        @include('layouts.navigation')

        <div class="tw-app-content">

            {{-- Mobile top bar --}}
            <header class="tw-topbar">
                <button type="button"
                    class="tw-topbar-btn"
                    id="twNavOpen"
                    aria-controls="twSidebar"
                    aria-expanded="false"
                    aria-label="Open navigation">

                    <svg width="22" height="22" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round"
                        aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <span class="tw-topbar-brand">Timewise</span>
            </header>

            {{-- Page Heading --}}
            @if (isset($header))
                <header>
                    {{ $header }}
                </header>
            @endif

            {{-- Page Content --}}
            <main>

                @if (session('account_restored'))
                    <div
                        x-data="{
                            visible: true,
                            backdropVisible: true,
                            timerStarted: false,
                            timerId: null,
                            modalDimensions: {},
                            syncCardSize() {
                                const planCard = document.getElementById('twPlanYourDayCard');
                                if (!planCard) return;

                                const { width, height } = planCard.getBoundingClientRect();
                                this.modalDimensions = {
                                    width: `${width}px`,
                                    height: `${height}px`,
                                    minHeight: '0',
                                    maxHeight: 'calc(100vh - 2rem)'
                                };
                            },
                            dismiss() {
                                if (!this.visible) return;
                                clearTimeout(this.timerId);
                                this.visible = false;
                                setTimeout(() => this.backdropVisible = false, 550);
                            }
                        }"
                        x-init="$nextTick(() => requestAnimationFrame(() => {
                            syncCardSize();
                            timerStarted = true;
                            timerId = setTimeout(() => dismiss(), 5000);
                        }))"
                        x-show="backdropVisible"
                        x-on:keydown.escape.window="dismiss()"
                        x-on:resize.window="syncCardSize()"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="account-restored-backdrop fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
                        role="presentation"
                    >
                        <section
                            x-show="visible"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-3"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-500"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-8"
                            x-bind:style="modalDimensions"
                            class="account-restored-modal relative flex flex-col justify-center overflow-hidden rounded-[18px] border p-[22px] text-center"
                            role="status"
                            aria-live="polite"
                        >
                            <button
                                type="button"
                                x-on:click="dismiss()"
                                class="account-restored-modal__close absolute right-4 top-4 rounded-full p-2 transition"
                                aria-label="Dismiss message"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>

                            <div class="account-restored-modal__icon mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full">
                                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>

                            <h2 class="account-restored-modal__title mb-2 text-xl font-bold">
                                Account restored
                            </h2>

                            <p class="account-restored-modal__copy mb-5 text-sm leading-relaxed">
                                {{ session('account_restored') }}
                            </p>

                            <div class="account-restored-modal__details rounded-xl px-4 py-3">
                                <p class="mb-0 text-xs leading-relaxed">
                                    Welcome back! You can now access your TIMEWISE account
                                    and continue managing your academic activities.
                                </p>
                            </div>

                            <div class="account-restored-timer-track absolute inset-x-0 bottom-0 h-1" aria-hidden="true">
                                <span x-bind:class="timerStarted ? 'account-restored-countdown' : ''"></span>
                            </div>
                        </section>
                    </div>
                @endif


                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>

        </div>
    </div>

    @include('components.request-loading-overlay')

    <script src="{{ mix('js/app.js') }}" defer></script>
    <script src="{{ asset('js/navigation.js') }}" defer></script>
    <script src="{{ asset('js/page-motion.js') }}" defer></script>
    <script src="{{ asset('js/request-loading.js') }}" defer></script>

</body>
</html>
