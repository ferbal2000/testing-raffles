<x-layouts.app>
    <section class="w-full space-y-6 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ __('public-auth.account.title') }}</h1>
            <p class="text-slate-600">{{ __('public-auth.account.description') }}</p>
        </header>

        <dl class="grid gap-4 text-sm text-slate-700 sm:grid-cols-2">
            <div class="space-y-1 rounded-2xl bg-slate-50 p-4">
                <dt class="font-medium text-slate-500">{{ __('public-auth.account.name_label') }}</dt>
                <dd class="text-base text-slate-950">{{ $user->name }}</dd>
            </div>

            <div class="space-y-1 rounded-2xl bg-slate-50 p-4">
                <dt class="font-medium text-slate-500">{{ __('public-auth.account.email_label') }}</dt>
                <dd class="text-base text-slate-950">{{ $user->email }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('public.logout') }}">
            @csrf

            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-slate-950 px-4 py-2 font-medium text-white transition hover:bg-slate-800"
            >
                {{ __('public-auth.account.logout') }}
            </button>
        </form>
    </section>
</x-layouts.app>
