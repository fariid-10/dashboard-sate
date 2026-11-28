<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Sate Ayam Ponorogo Mas Yudi') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900 bg-slate-50" x-data="{ sidebarOpen: false }">
    <div class="min-h-full flex">
        {{-- Mobile sidebar backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            style="display: none;"
        ></div>

        {{-- Dark Slate-900 Sidebar (Modern SaaS Analytics) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 flex flex-col border-r border-slate-800 transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto"
        >
            {{-- Brand Header --}}
            <div class="h-16 px-4 flex items-center justify-between border-b border-slate-800/80 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group min-w-0">
                    <img
                        src="{{ asset('images/logo.png') }}"
                        alt="Logo Sate Ayam Ponorogo Mas Yudi"
                        class="h-8 w-auto max-w-[40px] object-contain drop-shadow-sm shrink-0"
                    />
                    <div class="leading-tight truncate">
                        <div class="text-sm font-semibold text-white tracking-tight truncate">Mas Yudi Ops</div>
                        <div class="text-[11px] text-slate-400 truncate">Inventory &amp; Analytics</div>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-md text-slate-400 hover:text-white hover:bg-slate-800"
                    aria-label="Tutup menu navigasi"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Navigation Links --}}
            @php
                $lowStockBadgeCount = \App\Models\InventoryItem::lowStock()->count();
                $navGroups = [
                    'Analitik' => [
                        [
                            'label' => 'Dashboard',
                            'route' => 'dashboard',
                            'active' => request()->routeIs('dashboard'),
                            'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
                        ],
                    ],
                    'Inventori & Resep' => [
                        [
                            'label' => 'Stok Bahan & Tusukan',
                            'route' => 'inventory.index',
                            'active' => request()->routeIs('inventory.*'),
                            'badge' => $lowStockBadgeCount > 0 ? $lowStockBadgeCount : null,
                            'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
                        ],
                        [
                            'label' => 'Riwayat Mutasi Stok',
                            'route' => 'stock-logs.index',
                            'active' => request()->routeIs('stock-logs.*'),
                            'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'label' => 'Produk & Komposisi',
                            'route' => 'products.index',
                            'active' => request()->routeIs('products.*'),
                            'icon' => 'M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3',
                        ],
                    ],
                    'Keuangan' => [
                        [
                            'label' => 'Transaksi Penjualan',
                            'route' => 'sales.index',
                            'active' => request()->routeIs('sales.*'),
                            'icon' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
                        ],
                        [
                            'label' => 'Pengeluaran',
                            'route' => 'expenses.index',
                            'active' => request()->routeIs('expenses.*'),
                            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
                        ],
                    ],
                ];
            @endphp

            <nav class="flex-1 px-3 py-5 space-y-6 overflow-y-auto" aria-label="Navigasi utama">
                @foreach ($navGroups as $groupLabel => $links)
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            {{ $groupLabel }}
                        </div>
                        <ul class="space-y-1">
                            @foreach ($links as $item)
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ $item['active'] ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-indigo-100' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                            </svg>
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </span>
                                        @if (! empty($item['badge']))
                                            <span class="ml-2 inline-flex items-center justify-center px-1.5 py-0.5 text-[11px] font-semibold rounded-full tabular-nums {{ $item['active'] ? 'bg-white/20 text-white' : 'bg-rose-600 text-white' }}">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- User Footer --}}
            <div class="p-3 border-t border-slate-800 shrink-0">
                <div class="flex items-center justify-between gap-2 px-2 py-2 rounded-lg bg-slate-800/60">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-90">
                        <span class="w-8 h-8 rounded-full bg-slate-700 text-slate-200 flex items-center justify-center text-xs font-semibold shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </span>
                        <div class="min-w-0 leading-tight">
                            <div class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</div>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            aria-label="Keluar dari akun"
                            class="p-1.5 rounded-md text-slate-400 hover:text-white hover:bg-slate-700 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="h-16 bg-white border-b border-slate-200 sticky top-0 z-30 shrink-0">
                <div class="h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-2 -ml-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight truncate">
                                @yield('page-title', $header ?? 'Dashboard')
                            </h1>
                            @hasSection('page-subtitle')
                                <p class="text-xs text-slate-500 truncate hidden sm:block">
                                    @yield('page-subtitle')
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        @yield('header-actions')
                        <a
                            href="{{ route('sales.create') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-medium shadow-sm transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span class="hidden sm:inline">Catat Penjualan</span>
                            <span class="sm:hidden">Jual</span>
                        </a>
                    </div>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1440px] w-full mx-auto space-y-6">
                {{-- Flash Notifications --}}
                @if (session('success'))
                    <div role="status" class="flex items-start gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="flex items-start gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                        <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                        <div class="font-semibold mb-1">Terdapat kesalahan pada input:</div>
                        <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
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

    {{-- Reusable Native Confirmation Modal Dialog (modern-web-guidance: dialog) --}}
    <dialog
        id="confirm-delete-dialog"
        closedby="any"
        aria-labelledby="confirm-delete-title"
        class="p-0 rounded-2xl border border-slate-200 bg-white shadow-xl w-full max-w-md m-auto"
    >
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 id="confirm-delete-title" class="text-base font-semibold text-slate-900">
                        Konfirmasi Penghapusan
                    </h2>
                    <p data-delete-message class="text-sm text-slate-600">
                        Tindakan ini akan menghapus data secara permanen.
                    </p>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5 rounded-b-2xl">
            <form method="dialog">
                <button
                    type="submit"
                    value="cancel"
                    autofocus
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium transition-colors"
                >
                    Batal
                </button>
            </form>
            <form method="POST" action="#" data-delete-form>
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium shadow-sm transition-colors"
                >
                    Ya, Hapus
                </button>
            </form>
        </div>
    </dialog>

    @stack('scripts')
</body>
</html>
