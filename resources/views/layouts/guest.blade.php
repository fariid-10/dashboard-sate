<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk — {{ config('app.name', 'Sate Ayam Ponorogo Mas Yudi') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-100 antialiased bg-slate-950">
    @php
        $particles = [
            ['left' => '7%',  'size' => 4, 'color' => 'bg-indigo-400',  'dur' => '13s', 'delay' => '-2s',  'drift' => '28px',  'opacity' => '0.75'],
            ['left' => '15%', 'size' => 3, 'color' => 'bg-cyan-400',    'dur' => '16s', 'delay' => '-9s',  'drift' => '-20px', 'opacity' => '0.65'],
            ['left' => '23%', 'size' => 5, 'color' => 'bg-violet-400',  'dur' => '19s', 'delay' => '-5s',  'drift' => '34px',  'opacity' => '0.55'],
            ['left' => '31%', 'size' => 3, 'color' => 'bg-emerald-400', 'dur' => '14s', 'delay' => '-11s', 'drift' => '-26px', 'opacity' => '0.7'],
            ['left' => '41%', 'size' => 4, 'color' => 'bg-sky-300',     'dur' => '17s', 'delay' => '-3s',  'drift' => '18px',  'opacity' => '0.6'],
            ['left' => '52%', 'size' => 3, 'color' => 'bg-indigo-300',  'dur' => '15s', 'delay' => '-8s',  'drift' => '-30px', 'opacity' => '0.7'],
            ['left' => '61%', 'size' => 5, 'color' => 'bg-cyan-300',    'dur' => '20s', 'delay' => '-14s', 'drift' => '24px',  'opacity' => '0.5'],
            ['left' => '70%', 'size' => 3, 'color' => 'bg-violet-300',  'dur' => '12s', 'delay' => '-4s',  'drift' => '-22px', 'opacity' => '0.75'],
            ['left' => '78%', 'size' => 4, 'color' => 'bg-emerald-300', 'dur' => '18s', 'delay' => '-10s', 'drift' => '30px',  'opacity' => '0.65'],
            ['left' => '86%', 'size' => 3, 'color' => 'bg-indigo-400',  'dur' => '15s', 'delay' => '-6s',  'drift' => '-18px', 'opacity' => '0.7'],
            ['left' => '93%', 'size' => 4, 'color' => 'bg-sky-400',     'dur' => '16s', 'delay' => '-12s', 'drift' => '-28px', 'opacity' => '0.6'],
            ['left' => '47%', 'size' => 2, 'color' => 'bg-white',       'dur' => '11s', 'delay' => '-1s',  'drift' => '14px',  'opacity' => '0.8'],
        ];
    @endphp

    <div
        class="auth-stage flex flex-col justify-center items-center px-4 py-10"
        x-data="{ motionPaused: false }"
        :data-motion-paused="motionPaused ? 'true' : 'false'"
    >
        {{-- Decorative animated aurora, grid, light beams, and floating particles --}}
        <div aria-hidden="true" class="pointer-events-none select-none">
            <div class="auth-grid"></div>

            <div class="auth-orb auth-orb--indigo"></div>
            <div class="auth-orb auth-orb--cyan"></div>
            <div class="auth-orb auth-orb--violet"></div>
            <div class="auth-orb auth-orb--emerald"></div>

            <div class="auth-beam auth-beam--1"></div>
            <div class="auth-beam auth-beam--2"></div>
            <div class="auth-beam auth-beam--3"></div>

            @foreach ($particles as $p)
                <span
                    class="auth-particle {{ $p['color'] }} shadow-[0_0_10px_currentColor]"
                    style="left: {{ $p['left'] }}; width: {{ $p['size'] }}px; height: {{ $p['size'] }}px; --p-dur: {{ $p['dur'] }}; --p-delay: {{ $p['delay'] }}; --p-drift: {{ $p['drift'] }}; --p-opacity: {{ $p['opacity'] }};"
                ></span>
            @endforeach
        </div>

        {{-- Visible Pause / Play Motion Control (WCAG 2.2.2) --}}
        <div class="fixed top-4 right-4 z-20">
            <button
                type="button"
                @click="motionPaused = !motionPaused"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium text-slate-300 bg-slate-900/70 hover:bg-slate-800/85 border border-slate-700/70 backdrop-blur-md shadow-sm transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-400"
            >
                <svg x-show="!motionPaused" class="w-3.5 h-3.5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25v13.5m-7.5-13.5v13.5" />
                </svg>
                <svg x-show="motionPaused" style="display: none;" class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                </svg>
                <span x-text="motionPaused ? 'Putar Animasi' : 'Jeda Animasi'">Jeda Animasi</span>
            </button>
        </div>

        {{-- Centered Auth Container --}}
        <main class="relative z-10 w-full max-w-md space-y-6">
            {{-- Brand Identity --}}
            <div class="text-center space-y-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-400/30 text-indigo-200 text-xs font-medium backdrop-blur-md">
                    <span class="relative flex h-2 w-2" aria-hidden="true">
                        <span class="auth-status-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    <span>Mas Yudi Ops &middot; Live Analytics</span>
                </div>

                <div class="flex flex-col items-center gap-2">
                    <div class="relative group my-0.5">
                        <div class="absolute -inset-1.5 bg-gradient-to-r from-amber-500/20 via-rose-500/20 to-indigo-500/20 rounded-2xl blur-md opacity-60 group-hover:opacity-90 transition duration-300"></div>
                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="Logo Sate Ayam Ponorogo Mas Yudi"
                            class="relative h-14 sm:h-16 w-auto object-contain drop-shadow-lg select-none"
                        />
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-semibold text-indigo-200">
                            Dashboard Manajemen Stok &amp; Analitik Penjualan
                        </p>
                    </div>
                </div>
            </div>

            {{-- High-Contrast Luminous Card with Animated Rim --}}
            <div class="auth-card-shell">
                <div class="auth-card p-6 sm:p-8 text-indigo-950">
                    {{ $slot }}
                </div>
            </div>

            <p class="text-center text-xs text-indigo-300/80">
                &copy; {{ date('Y') }} Sate Ayam Ponorogo Mas Yudi &middot; Sistem Operasional Internal
            </p>
        </main>
    </div>
</body>
</html>
