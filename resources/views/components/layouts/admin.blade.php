<x-layouts.app>
    @include('admin.partials.navigation')

    <div class="w-full pt-32 sm:pt-12">
        {{ $slot }}
    </div>
</x-layouts.app>
