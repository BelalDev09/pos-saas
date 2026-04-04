{{-- File: resources/views/layouts/pos.blade.php --}}

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} POS</title>

    {{-- Store + session config for JavaScript --}}
    <script>
        window.POS_CONFIG = {
            storeId: {
                {
                    session('active_store_id', auth() - > user() - > store_id ?? 0)
                }
            },
            storeCurrency: '{{ auth()->user()->store?->currency ?? '
            USD ' }}',
            tenantId: {
                {
                    auth() - > user() - > tenant_id ?? 0
                }
            },
            userId: {
                {
                    auth() - > id() ?? 0
                }
            },
            csrfToken: '{{ csrf_token() }}',
            routes: {
                cart: '{{ route('
                pos.cart.show ') }}',
                addItem: '{{ route('
                pos.cart.items.add ') }}',
                checkout: '{{ route('
                pos.checkout ') }}',
                search: '{{ route('
                api.products.search ') }}',
                barcode: '/api/v1/products/barcode/',
            }
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 overflow-hidden" x-data>

    <div id="pos-app" class="flex h-screen">
        @yield('content')
    </div>

    {{-- Global notification toast --}}
    <div id="toast-container"
        class="fixed top-4 right-4 z-50 space-y-2"
        x-data="toastManager()">
        <template x-for="toast in toasts" :key="toast.id">
            <div class="px-4 py-3 rounded-lg shadow-lg text-white flex items-center gap-3 min-w-64"
                :class="{
                 'bg-green-600': toast.type === 'success',
                 'bg-red-600':   toast.type === 'error',
                 'bg-blue-600':  toast.type === 'info',
             }"
                x-show="toast.visible"
                x-transition>
                <span x-text="toast.message"></span>
            </div>
        </template>
    </div>

    @stack('modals')
    @stack('scripts')
</body>

</html>