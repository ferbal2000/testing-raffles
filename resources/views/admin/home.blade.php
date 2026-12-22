<x-layouts.admin>
    <section class="w-full space-y-6">
        <div class="space-y-4">
        <h1 class="text-3xl font-semibold">{{ __('home.admin.title') }}</h1>
        <p class="text-slate-600">{{ __('home.admin.description') }}</p>

            @auth('admin')
                <p class="text-sm text-slate-500">{{ auth('admin')->user()->email }}</p>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('admin.raffles.index') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-slate-950 px-4 py-2 font-medium text-white transition hover:bg-slate-800"
                    >
                        {{ __('home.admin.raffles_link') }}
                    </a>

                    <a
                        href="{{ route('admin.products.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 transition hover:bg-slate-100"
                    >
                        {{ __('home.admin.products_link') }}
                    </a>
                </div>
            @endauth
        </div>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf

            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 transition hover:bg-slate-100"
            >
                {{ __('admin-auth.logout') }}
            </button>
        </form>
    </section>
</x-layouts.admin>
