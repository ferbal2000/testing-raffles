<x-layouts.admin>
    <section class="w-full min-w-0 self-start space-y-6 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ __('admin-products.index.title') }}</h1>
            <p class="text-slate-600">{{ __('admin-products.index.description') }}</p>
        </header>

        <div class="flex items-center justify-between gap-4">
            <a
                href="{{ route('admin.products.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-slate-950 px-4 py-2 font-medium text-white transition hover:bg-slate-800"
            >
                {{ __('admin-products.index.actions.create') }}
            </a>
        </div>

        @if (session('admin.products.create_success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('admin.products.create_success') }}
            </div>
        @endif

        @if (session('admin.products.update_success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('admin.products.update_success') }}
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6">
                <p class="text-lg font-medium text-slate-900">{{ __('admin-products.index.empty.title') }}</p>
                <p class="mt-2 text-sm text-slate-600">{{ __('admin-products.index.empty.description') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('admin-products.index.columns.name') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('admin-products.index.columns.description') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('admin-products.index.columns.price') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('admin-products.index.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($products as $product)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-950">{{ $product->name }}</td>
                                <td class="px-4 py-3">{{ $product->description ?? __('admin-products.index.placeholder_description') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">USD {{ $product->formattedPrice() }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a
                                        href="{{ route('admin.products.edit', $product) }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700"
                                    >
                                        {{ __('admin-products.index.actions.edit') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
