<nav
    aria-label="{{ __('admin-navigation.label') }}"
    class="fixed right-3 top-3 z-50 max-w-[calc(100%-1.5rem)] rounded-xl border border-slate-300 bg-white p-1 shadow-sm"
>
    <ul class="flex flex-wrap justify-end gap-1">
        @foreach ([
            ['route' => 'admin.home', 'pattern' => 'admin.home', 'label' => 'dashboard'],
            ['route' => 'admin.raffles.index', 'pattern' => 'admin.raffles.*', 'label' => 'raffles'],
            ['route' => 'admin.products.index', 'pattern' => 'admin.products.*', 'label' => 'products'],
        ] as $item)
            <li>
                <a
                    href="{{ route($item['route']) }}"
                    @if (request()->routeIs($item['pattern'])) aria-current="page" @endif
                    @class([
                        'inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-950',
                        'bg-slate-950 text-white' => request()->routeIs($item['pattern']),
                        'text-slate-700 hover:bg-slate-100' => ! request()->routeIs($item['pattern']),
                    ])
                >
                    {{ __('admin-navigation.'.$item['label']) }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
