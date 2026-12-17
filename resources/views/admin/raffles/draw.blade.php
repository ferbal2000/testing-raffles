<x-layouts.app>
    <section class="w-full max-w-3xl self-start space-y-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-8" aria-labelledby="draw-heading">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <header class="min-w-0 space-y-2">
                <p class="text-sm font-medium uppercase tracking-wide text-slate-500">{{ __('admin-raffles.draw.title') }}</p>
                <h1 id="draw-heading" class="text-3xl font-semibold [overflow-wrap:anywhere]">{{ $raffle->title }}</h1>
            </header>
            <a href="{{ route('admin.raffles.index') }}"
               class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700">
                {{ __('admin-raffles.draw.back') }}
            </a>
        </div>

        @if ($draw !== null)
            <section class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="draw-result">
                <h2 id="draw-result" class="text-lg font-semibold">{{ __('admin-raffles.draw.result') }}</h2>
                <dl class="space-y-2 text-slate-700">
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.winner') }}</dt> <dd class="inline">#{{ $draw->winner_registration_id }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.winner_name') }}</dt> <dd class="inline [overflow-wrap:anywhere]">{{ $winner->name }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.winner_email') }}</dt> <dd class="inline [overflow-wrap:anywhere]">{{ $winner->email }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.admin') }}</dt> <dd class="inline">#{{ $draw->drawn_by_admin_id }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.cutoff') }}</dt> <dd class="inline"><time datetime="{{ $draw->drawn_at->toIso8601String() }}">{{ $draw->drawn_at->format('Y-m-d H:i:s P') }}</time></dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.snapshot_count') }}</dt> <dd class="inline">{{ count($draw->eligible_registration_ids) }}</dd>
                    </div>
                </dl>
                <div class="space-y-2">
                    <h3 id="draw-snapshot" class="font-medium">{{ __('admin-raffles.draw.snapshot_ids') }}</h3>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-slate-700" role="list" aria-labelledby="draw-snapshot">
                        @foreach ($draw->eligible_registration_ids as $id)
                            <li>#{{ $id }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @else
            @error('draw')
                <p class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-900" role="alert">{{ $message }}</p>
            @enderror

            <section class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="draw-preview">
                <h2 id="draw-preview" class="text-lg font-semibold">{{ __('admin-raffles.draw.preview') }}</h2>
                <dl class="space-y-2 text-slate-700">
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.eligible') }}</dt> <dd class="inline">{{ $eligible }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-medium">{{ __('admin-raffles.draw.excluded') }}</dt> <dd class="inline">{{ $excluded }}</dd>
                    </div>
                </dl>
                <p class="text-sm text-slate-700">{{ __('admin-raffles.draw.preview_notice') }}</p>
            </section>

            @if ($eligible === 0)
                <p class="font-medium text-slate-700">{{ __('admin-raffles.draw.empty') }}</p>
            @else
                <form method="POST" action="{{ route('admin.raffles.draw.store', $raffle) }}" class="space-y-3" aria-describedby="draw-confirmation">
                    @csrf
                    <p id="draw-confirmation" class="text-sm text-slate-700">{{ __('admin-raffles.draw.confirmation') }}</p>
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-950 px-4 py-2 font-medium text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700">
                        {{ __('admin-raffles.draw.confirm') }}
                    </button>
                </form>
            @endif
        @endif
    </section>
</x-layouts.app>
