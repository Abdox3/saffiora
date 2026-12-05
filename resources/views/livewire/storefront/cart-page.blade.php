@php
    use App\Support\Locale;
    $locale = Locale::current();
@endphp

<div class="space-y-8">
    <div class="border-b border-stone-200/80 pb-4 flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $locale === 'ar' ? 'سلة التسوق' : 'SHOPPING CART' }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-950 mt-1">{{ __('naqsha.cart.title') }}</h1>
        </div>
        @if ($this->lines->isNotEmpty())
            <span class="text-xs font-bold text-stone-500 bg-stone-100 px-3.5 py-1.5 rounded-full">
                {{ $this->lines->count() }} {{ $locale === 'ar' ? 'عناصر' : 'Items' }}
            </span>
        @endif
    </div>

    @if ($this->lines->isEmpty())
        <div class="rounded-3xl border border-dashed border-stone-300 bg-white p-14 text-center space-y-4 shadow-xs">
            <div class="h-16 w-16 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto text-2xl">
                🛍️
            </div>
            <p class="text-base font-bold text-stone-900">{{ __('naqsha.cart.empty') }}</p>
            <p class="text-xs text-stone-500 max-w-sm mx-auto">{{ $locale === 'ar' ? 'تصفح تشكيلتنا الملكية من علب الضيافة والهدايا المخصصة وابدأ بالتسوق الآن.' : 'Explore our royal collection of cans and custom gifts.' }}</p>
            <a href="{{ route('storefront.home') }}"
               class="mt-2 inline-block rounded-full bg-stone-900 px-8 py-3 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all">
                {{ __('naqsha.cart.empty_cta') }}
            </a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_22rem] items-start">
            <div class="space-y-4">
                @foreach ($this->lines as $line)
                    <article class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="flex gap-4">
                                <div class="h-20 w-20 shrink-0 rounded-2xl overflow-hidden border border-stone-100 bg-stone-50 p-1">
                                    <x-storefront.product-image :product="$line->can" class="h-full w-full object-cover rounded-xl" />
                                </div>
                                <div>
                                    <h2 class="font-bold text-stone-950 text-base">{{ $line->can->name }}</h2>
                                    @unless ($line->isEmpty())
                                        <p class="text-xs text-stone-500 mt-0.5">{{ $line->source->label() }}</p>
                                        @if ($line->set)
                                            <p class="text-xs font-semibold text-amber-700 mt-0.5">✨ {{ $line->set->name }}</p>
                                        @endif
                                    @endunless
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <x-storefront.quantity-stepper
                                    :value="$line->quantity"
                                    :min="$line->can->minOrderQty()"
                                    decrement="decrement('{{ $line->id }}')"
                                    increment="increment('{{ $line->id }}')" />
                                <button type="button" wire:click="remove('{{ $line->id }}')"
                                        class="text-xs font-bold text-red-600 hover:text-red-700 hover:underline px-2 py-1 transition">
                                    {{ __('naqsha.common.remove') }}
                                </button>
                            </div>
                        </div>

                        @if (!empty($line->customFields))
                            <div class="rounded-2xl bg-stone-50 border border-stone-200/70 p-3.5 text-xs space-y-1.5">
                                <span class="font-bold text-stone-900 block text-[11px] uppercase tracking-wider">{{ __('naqsha.builder.custom_fields') }}:</span>
                                <div class="grid gap-1.5 sm:grid-cols-2 text-stone-800">
                                    @foreach ($line->customFields as $k => $v)
                                        <div class="bg-white px-2.5 py-1 rounded-lg border border-stone-200/60">
                                            <span class="font-semibold text-stone-500">{{ $k }}:</span>
                                            <span class="font-bold text-stone-900">{{ is_array($v) ? json_encode($v) : $v }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="border-t border-stone-100 pt-4">
                            @if ($line->isEmpty() && \App\Models\AppSetting::isCanItemsEnabled())
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-amber-50 px-4 py-2.5 border border-amber-200/80">
                                    <span class="text-xs font-bold text-amber-900">
                                        ⚠️ {{ __('naqsha.builder.not_filled') }}
                                    </span>
                                    <a href="{{ route('storefront.fill', $line->id) }}" wire:navigate
                                       class="rounded-xl bg-stone-900 px-3.5 py-1.5 text-xs font-extrabold text-amber-300 hover:bg-amber-600 hover:text-white transition">
                                        {{ __('naqsha.builder.fill_now') }} →
                                    </a>
                                </div>
                            @elseif ($line->items->isNotEmpty())
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <h3 class="text-xs font-bold text-stone-700 uppercase tracking-wider">
                                        {{ __('naqsha.cart.can_contents') }}
                                    </h3>
                                    @if (\App\Models\AppSetting::isCanItemsEnabled())
                                        <a href="{{ route('storefront.fill', $line->id) }}" wire:navigate
                                           class="text-xs font-semibold text-amber-700 hover:underline">
                                            {{ __('naqsha.builder.edit_contents') }}
                                        </a>
                                    @endif
                                </div>
                                <ul class="grid gap-2 text-xs sm:grid-cols-2">
                                    @foreach ($line->items as $row)
                                        <li class="flex justify-between items-center gap-2 bg-stone-50 px-3 py-1.5 rounded-xl border border-stone-100">
                                            <span class="truncate font-medium text-stone-800">{{ $row['product']->name }}</span>
                                            <span class="numeric font-bold text-amber-800">
                                                × {{ $row['quantity'] * $line->quantity }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="flex items-center justify-between border-t border-stone-100 pt-4">
                            @if ($line->discount() > 0)
                                <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                                    {{ __('naqsha.common.discount') }} − <x-storefront.price :amount="$line->discount()" />
                                </span>
                            @else
                                <span></span>
                            @endif
                            <x-storefront.price :amount="$line->total()" class="text-xl font-black text-stone-950" />
                        </div>
                    </article>
                @endforeach

                <button type="button" wire:click="clear" class="text-xs font-bold text-stone-500 hover:text-red-600 transition underline py-2">
                    {{ __('naqsha.cart.clear') }}
                </button>
            </div>

            {{-- Checkout Summary Aside --}}
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="space-y-5 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.checkout.summary') }}</h2>

                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('naqsha.common.subtotal') }}</dt>
                            <dd><x-storefront.price :amount="$subtotal" class="font-bold text-stone-900" /></dd>
                        </div>
                        @if ($discountTotal > 0)
                            <div class="flex justify-between text-emerald-700 font-bold">
                                <dt>{{ __('naqsha.common.discount') }}</dt>
                                <dd>− <x-storefront.price :amount="$discountTotal" /></dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-stone-100 pt-3 text-base font-extrabold text-stone-950">
                            <dt>{{ __('naqsha.common.total') }}</dt>
                            <dd><x-storefront.price :amount="$total" class="text-2xl font-black" /></dd>
                        </div>
                    </dl>

                    <p class="text-[11px] text-stone-500 bg-stone-50 p-2.5 rounded-xl border border-stone-100">
                        🛵 {{ __('naqsha.common.delivery_fee') }}: {{ __('naqsha.checkout.zone') }}
                    </p>

                    <a href="{{ route('storefront.checkout') }}"
                       class="block w-full rounded-2xl bg-stone-900 py-4 text-center text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all">
                        {{ __('naqsha.cart.proceed') }} →
                    </a>

                    @if (! auth()->check())
                        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 text-xs text-stone-800 space-y-2.5">
                            <p class="font-medium text-[11px] leading-relaxed">{{ \App\Support\ShamCash::isAvailable() ? __('naqsha.cart.save_cart_note') : __('naqsha.cart.save_cart_note_default') }}</p>
                            <button type="button" wire:click="toggleAuthModal"
                                    class="w-full rounded-xl border border-stone-200 bg-white py-2 text-center text-xs font-bold text-stone-900 hover:bg-stone-50 shadow-2xs transition">
                                🔐 {{ __('naqsha.cart.login_to_save') }}
                            </button>
                        </div>
                    @else
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-800 flex items-center gap-2 font-medium">
                            <span>✓</span>
                            <span>{{ __('naqsha.cart.cart_saved') }} ({{ auth()->user()->name }})</span>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    @endif

    {{-- Auth Modal for Cart Saving --}}
    @if ($showAuthModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-3xl bg-white p-7 shadow-2xl border border-stone-200">
                <div class="flex items-center justify-between pb-4 border-b border-stone-100">
                    <h3 class="text-lg font-extrabold text-stone-950">{{ $isRegister ? 'إنشاء حساب جديد' : 'تسجيل الدخول' }}</h3>
                    <button type="button" wire:click="toggleAuthModal" class="h-8 w-8 rounded-full bg-stone-100 text-stone-500 hover:text-stone-900 flex items-center justify-center font-bold">✕</button>
                </div>

                @if ($authError)
                    <p class="mt-4 rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 border border-red-200">{{ $authError }}</p>
                @endif

                <form wire:submit="{{ $isRegister ? 'register' : 'login' }}" class="mt-4 space-y-4">
                    @if ($isRegister)
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">الاسم الكامل</label>
                            <input type="text" wire:model="auth_name" required
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-xs focus:border-amber-500 focus:outline-none">
                            @error('auth_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">البريد الإلكتروني</label>
                        <input type="email" wire:model="auth_email" required dir="ltr"
                               class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-xs focus:border-amber-500 focus:outline-none">
                        @error('auth_email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">كلمة المرور</label>
                        <input type="password" wire:model="auth_password" required dir="ltr"
                               class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-xs focus:border-amber-500 focus:outline-none">
                        @error('auth_password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                            class="w-full rounded-2xl bg-stone-900 py-3.5 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all">
                        {{ $isRegister ? 'إنشاء حساب وحفظ السلة' : 'دخول وحفظ السلة' }}
                    </button>

                    <div class="text-center pt-2">
                        <button type="button" wire:click="$toggle('isRegister')" class="text-xs font-semibold text-amber-700 hover:underline">
                            {{ $isRegister ? 'لديك حساب بالفعل؟ سجّل دخولك' : 'ليس لديك حساب؟ سجّل الآن' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>


