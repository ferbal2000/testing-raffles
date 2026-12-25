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

        <section
            class="space-y-4 rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200"
            aria-labelledby="account-history-title"
        >
            <header class="space-y-1">
                <h2 id="account-history-title" class="text-xl font-semibold text-slate-950">{{ __('public-auth.account.history.title') }}</h2>
                <p class="text-sm text-slate-600">{{ __('public-auth.account.history.description') }}</p>
            </header>

            @if ($registrations->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6">
                    <p class="text-base font-medium text-slate-950">{{ __('public-auth.account.history.empty') }}</p>
                </div>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[28rem] divide-y divide-slate-200 text-left text-sm text-slate-700">
                        <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('public-auth.account.history.columns.raffle') }}</th>
                                <th scope="col" class="px-4 py-3 font-medium">{{ __('public-auth.account.history.columns.registered_at') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($registrations as $registration)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-950">
                                        @if ($registration->raffle->status === \App\Enums\RaffleStatus::Published)
                                            <a
                                                href="{{ route('public.raffles.show', $registration->raffle) }}"
                                                class="underline hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700"
                                            >{{ $registration->raffle->title }}</a>
                                        @else
                                            <span>{{ $registration->raffle->title }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $registration->created_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($registrations->hasPages())
                    <nav
                        aria-label="{{ __('public-auth.account.history.pagination_label') }}"
                        class="flex flex-wrap items-center justify-between gap-3 text-sm"
                    >
                        <div>
                            @if (! $registrations->onFirstPage())
                                <a
                                    href="{{ route('public.account', $registrations->currentPage() > 2 ? ['page' => $registrations->currentPage() - 1] : []) }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-medium text-slate-950 transition hover:bg-slate-50"
                                >
                                    {{ __('public-auth.account.history.previous') }}
                                </a>
                            @endif
                        </div>

                        <p class="text-slate-600">
                            {{ __('public-auth.account.history.page', ['current' => $registrations->currentPage(), 'last' => $registrations->lastPage()]) }}
                        </p>

                        <div>
                            @if ($registrations->hasMorePages())
                                <a
                                    href="{{ route('public.account', ['page' => $registrations->currentPage() + 1]) }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-medium text-slate-950 transition hover:bg-slate-50"
                                >
                                    {{ __('public-auth.account.history.next') }}
                                </a>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </section>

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
