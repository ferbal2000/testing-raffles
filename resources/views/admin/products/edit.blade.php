<x-layouts.admin>
    <section class="w-full self-start space-y-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-8">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ __('admin-products.edit.title') }}</h1>
            <p class="text-slate-600">{{ __('admin-products.edit.description') }}</p>
            <p class="text-sm text-slate-500">{{ __('admin-products.edit.identity', ['id' => $product->id]) }}</p>
        </header>

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="max-w-2xl space-y-6">
            @csrf
            @method('PATCH')

            <div class="space-y-2">
                <label for="name" class="text-sm font-medium text-slate-700">{{ __('admin-products.edit.fields.name.label') }}</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    maxlength="100"
                    required
                    value="{{ old('name', $product->name) }}"
                    @error('name') aria-invalid="true" aria-describedby="name-help name-error" @else aria-describedby="name-help" @enderror
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-950 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"
                >
                <p id="name-help" class="text-sm text-slate-500">{{ __('admin-products.edit.fields.name.help') }}</p>
                @error('name')
                    <p id="name-error" role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="description" class="text-sm font-medium text-slate-700">{{ __('admin-products.edit.fields.description.label') }}</label>
                <textarea
                    id="description"
                    name="description"
                    maxlength="5000"
                    rows="6"
                    @error('description') aria-invalid="true" aria-describedby="description-help description-error" @else aria-describedby="description-help" @enderror
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-950 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"
                >{{ old('description', $product->description) }}</textarea>
                <p id="description-help" class="text-sm text-slate-500">{{ __('admin-products.edit.fields.description.help') }}</p>
                @error('description')
                    <p id="description-error" role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="price" class="text-sm font-medium text-slate-700">{{ __('admin-products.edit.fields.price.label') }}</label>
                <input
                    id="price"
                    name="price"
                    type="text"
                    inputmode="decimal"
                    required
                    value="{{ old('price', $product->formattedPrice()) }}"
                    @error('price') aria-invalid="true" aria-describedby="price-help price-error" @else aria-describedby="price-help" @enderror
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-950 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"
                >
                <p id="price-help" class="text-sm text-slate-500">{{ __('admin-products.edit.fields.price.help') }}</p>
                @error('price')
                    <p id="price-error" role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="image" class="text-sm font-medium text-slate-700">{{ __('admin-products.edit.fields.image.label') }}</label>
                @if ($product->hasImage())
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-slate-600">{{ __('admin-products.edit.image.current') }}</p>
                        <img
                            src="{{ route('admin.products.image.show', $product) }}"
                            alt="{{ __('admin-products.edit.image.alt', ['name' => $product->name]) }}"
                            class="h-24 w-24 rounded-lg object-cover ring-1 ring-slate-200"
                        >
                    </div>
                @endif
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @error('image') aria-invalid="true" aria-describedby="image-help image-error" @else aria-describedby="image-help" @enderror
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-950 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"
                >
                <p id="image-help" class="text-sm text-slate-500">{{ __('admin-products.edit.fields.image.help') }}</p>
                @error('image')
                    <p id="image-error" role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                <a
                    href="{{ route('admin.products.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 transition hover:bg-slate-100"
                >
                    {{ __('admin-products.edit.actions.cancel') }}
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-slate-950 px-4 py-2 font-medium text-white transition hover:bg-slate-800"
                >
                    {{ __('admin-products.edit.actions.submit') }}
                </button>
            </div>
        </form>
    </section>
</x-layouts.admin>
