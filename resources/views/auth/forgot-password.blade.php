<x-guest-layout>
    <div class="mb-5 pb-4 border-b border-indigo-100">
        <h2 class="text-2xl font-black bg-gradient-to-r from-indigo-700 via-purple-700 to-indigo-950 bg-clip-text text-transparent tracking-tight">
            Reset Password
        </h2>
        <p class="mt-1 text-xs font-semibold text-indigo-900/80 leading-relaxed">
            Masukkan alamat email admin Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.
        </p>
    </div>

    <x-auth-session-status
        class="mb-4 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-bold"
        :status="session('status')"
    />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-bold text-indigo-950 mb-1.5">
                Email Admin
            </label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                spellcheck="false"
                enterkeyhint="done"
                placeholder="admin@satemasyudi.com"
                class="auth-input block w-full rounded-xl px-3.5 py-2.5 text-sm !text-indigo-950 font-semibold shadow-xs"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 !text-rose-600 font-bold text-xs" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-1">
            <a
                href="{{ route('login') }}"
                class="text-xs font-extrabold text-purple-700 hover:text-indigo-950 transition-colors"
            >
                &larr; Kembali ke Login
            </a>

            <button
                type="submit"
                class="inline-flex justify-center items-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 hover:from-indigo-700 hover:via-purple-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/35 transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
            >
                Kirim Tautan Reset
            </button>
        </div>
    </form>
</x-guest-layout>
