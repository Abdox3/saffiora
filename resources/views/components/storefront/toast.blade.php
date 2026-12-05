{{-- Flash messages sit at the block end so they never cover the navigation in either direction. --}}
<div x-data="{ show: false, message: '' }"
     x-on:naqsha-toast.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 3200)"
     x-show="show"
     x-cloak
     x-transition
     class="fixed inset-x-4 bottom-6 z-50 mx-auto max-w-sm rounded-xl bg-naqsha-800 px-4 py-3 text-center text-sm text-white shadow-lg">
    <span x-text="message"></span>
</div>

@if (session('naqsha.flash'))
    <div class="fixed inset-x-4 bottom-6 z-50 mx-auto max-w-sm rounded-xl bg-naqsha-800 px-4 py-3 text-center text-sm text-white shadow-lg">
        {{ session('naqsha.flash') }}
    </div>
@endif
