<div>
    @if (auth()->check())
        <div class="relative flex items-center gap-1.5 sm:gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1.5 text-xs font-semibold text-stone-800 border border-stone-200 shadow-2xs">
                <svg class="h-3.5 w-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="max-w-[120px] truncate">{{ auth()->user()->name }}</span>
            </span>
            <button wire:click="logout" type="button" title="{{ __('naqsha.nav.logout') }}"
                    class="rounded-full border border-stone-200 bg-stone-50/80 p-2 text-stone-500 hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition-colors cursor-pointer active:scale-95">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </button>
        </div>
    @else
        <button wire:click="open(false)"
                type="button"
                aria-label="{{ __('naqsha.nav.login') }}"
                title="{{ __('naqsha.nav.login') }}"
                class="group relative inline-flex items-center justify-center rounded-full border border-stone-200 bg-stone-50/80 p-2 text-stone-800 shadow-xs hover:border-amber-400 hover:bg-white focus:outline-none focus:ring-2 focus:ring-amber-400/40 transition-all active:scale-95 cursor-pointer">
            <svg class="h-4 w-4 text-stone-700 transition group-hover:scale-110 group-hover:text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </button>
    @endif

    {{-- Quick Auth Modal --}}
    @if ($showModal)
        <template x-teleport="body">
            <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm overflow-y-auto"
                 wire:click.self="close">
                <div class="relative w-full max-w-md my-auto rounded-3xl bg-white p-6 sm:p-8 shadow-2xl border border-stone-200 animate-in fade-in zoom-in duration-150">
                    <div class="flex items-center justify-between pb-4 border-b border-stone-100">
                        <div class="flex items-center gap-2.5">
                            <div class="h-8 w-8 rounded-full bg-amber-500/10 flex items-center justify-center text-amber-700">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-bold text-stone-900">
                                {{ $isRegister ? __('naqsha.nav.register') : __('naqsha.nav.login') }}
                            </h3>
                        </div>
                        <button type="button" wire:click="close" class="rounded-lg p-1.5 text-stone-400 hover:text-stone-600 hover:bg-stone-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    @if ($errorMessage)
                        <div class="mt-4 rounded-xl bg-red-50 p-3 text-xs font-medium text-red-700 border border-red-200">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    <form wire:submit="{{ $isRegister ? 'register' : 'login' }}" class="mt-5 space-y-4">
                        @if ($isRegister)
                            <div>
                                <label class="block text-xs font-semibold text-stone-800 mb-1.5">{{ __('naqsha.checkout.name') }}</label>
                                <input type="text" wire:model="name" required autofocus
                                       class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-400/20 focus:outline-none transition">
                                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-stone-800 mb-1.5">{{ __('naqsha.auth.email') }}</label>
                            <input type="email" wire:model="email" required dir="ltr"
                                   class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-400/20 focus:outline-none transition">
                            @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-stone-800 mb-1.5">{{ __('naqsha.auth.password') }}</label>
                            <input type="password" wire:model="password" required dir="ltr"
                                   class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-400/20 focus:outline-none transition">
                            @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 py-3 text-sm font-bold text-white shadow-md transition active:scale-[0.99] cursor-pointer">
                            {{ $isRegister ? __('naqsha.nav.register') : __('naqsha.nav.login') }}
                        </button>

                        <div class="text-center pt-2">
                            <button type="button" wire:click="$toggle('isRegister')" class="text-xs font-medium text-amber-800 hover:text-amber-900 underline transition cursor-pointer">
                                {{ $isRegister ? __('naqsha.auth.have_account') : __('naqsha.auth.dont_have_account') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    @endif
</div>
