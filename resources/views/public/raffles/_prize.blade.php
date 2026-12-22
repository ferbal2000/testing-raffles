@if ($raffle->prize !== null)
    <section class="space-y-3 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" aria-label="{{ __('raffle-prizes.title') }}">
        <h2 class="text-xl font-semibold">{{ __('raffle-prizes.title') }}</h2>
        <p class="font-medium">{{ $raffle->prize->name }}</p>
        @if ($raffle->prize->description !== null)
            <p class="whitespace-pre-line">{{ $raffle->prize->description }}</p>
        @endif
        @if ($raffle->prize->image_mime !== null)
            <img src="{{ route('public.raffles.prize.image', $raffle) }}" alt="{{ __('raffle-prizes.image_alt', ['name' => $raffle->prize->name]) }}" class="max-h-96 max-w-full rounded-lg" loading="lazy">
        @endif
    </section>
@endif
