@if (! isset($raffle) || $raffle->canPublish())
    <div class="space-y-2">
        <label for="prize_product_id" class="text-sm font-medium text-slate-700">{{ __('raffle-prizes.product') }}</label>
        <select id="prize_product_id" name="prize_product_id" aria-describedby="prize-help"
            @error('prize_product_id') aria-invalid="true" @enderror
            class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="">{{ __('raffle-prizes.none') }}</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected((string) old('prize_product_id', $raffle->prize_product_id ?? '') === (string) $product->id)>{{ $product->name }} — #{{ $product->id }} — USD {{ $product->formattedPrice() }}</option>
            @endforeach
        </select>
        <p id="prize-help" class="text-sm text-slate-500">{{ __('raffle-prizes.draft_help') }}</p>
        @if ($products->isEmpty())
            <p class="text-sm text-slate-600">{{ __('raffle-prizes.empty_catalog') }}</p>
        @endif
        <a href="{{ route('admin.products.index') }}" class="underline">{{ __('raffle-prizes.catalog') }}</a>
        @error('prize_product_id')
            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
        @enderror
    </div>
@elseif ($raffle->prize !== null)
    <section class="space-y-2" aria-label="{{ __('raffle-prizes.title') }}">
        <h2 class="text-xl font-semibold">{{ __('raffle-prizes.title') }}</h2>
        <p>{{ $raffle->prize->name }}</p>
        @if ($raffle->prize->description !== null)
            <p class="whitespace-pre-line">{{ $raffle->prize->description }}</p>
        @endif
        <p>{{ __('raffle-prizes.reference_price', ['price' => $raffle->prize->formattedPrice()]) }}</p>
        @if ($raffle->prize->image_mime !== null)
            <img src="{{ route('admin.raffles.prize.image', $raffle) }}" alt="{{ __('raffle-prizes.image_alt', ['name' => $raffle->prize->name]) }}" class="max-h-64 max-w-full rounded-lg" loading="lazy">
        @endif
        <p class="text-sm text-slate-500">{{ __('raffle-prizes.frozen') }}</p>
    </section>
@else
    <p class="text-sm text-slate-500">{{ __('raffle-prizes.legacy') }}</p>
@endif
