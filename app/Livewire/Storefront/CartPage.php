<?php

namespace App\Livewire\Storefront;

use App\Models\User;
use App\Services\Orders\Cart;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class CartPage extends Component
{
    #[Computed]
    public function lines(): Collection
    {
        return app(Cart::class)->lines();
    }

    public function increment(string $lineId): void
    {
        $line = $this->lines->firstWhere('id', $lineId);

        if ($line) {
            app(Cart::class)->updateQuantity($lineId, $line->quantity + 1);
            unset($this->lines);
        }
    }

    public function decrement(string $lineId): void
    {
        $line = $this->lines->firstWhere('id', $lineId);

        if ($line) {
            app(Cart::class)->updateQuantity($lineId, $line->quantity - 1);
            unset($this->lines);
        }
    }

    public function remove(string $lineId): void
    {
        app(Cart::class)->remove($lineId);
        unset($this->lines);

        $this->dispatch('naqsha-toast', message: __('naqsha.cart.removed'));
    }

    public function clear(): void
    {
        app(Cart::class)->clear();
        unset($this->lines);
    }

    public bool $showAuthModal = false;

    public string $auth_email = '';

    public string $auth_password = '';

    public string $auth_name = '';

    public bool $isRegister = false;

    public ?string $authError = null;

    public function toggleAuthModal(): void
    {
        $this->showAuthModal = ! $this->showAuthModal;
        $this->authError = null;
    }

    public function login(): void
    {
        $this->authError = null;
        $this->validate([
            'auth_email' => ['required', 'email'],
            'auth_password' => ['required', 'string', 'min:6'],
        ]);

        if (! auth()->attempt(['email' => $this->auth_email, 'password' => $this->auth_password], remember: true)) {
            $this->authError = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';

            return;
        }

        session()->regenerate();
        app(Cart::class)->syncWithUser(auth()->user());
        unset($this->lines);
        $this->showAuthModal = false;
        $this->dispatch('naqsha-toast', message: __('naqsha.cart.cart_saved'));
    }

    public function register(): void
    {
        $this->authError = null;
        $this->validate([
            'auth_name' => ['required', 'string', 'min:3', 'max:120'],
            'auth_email' => ['required', 'email', 'unique:users,email'],
            'auth_password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $this->auth_name,
            'email' => $this->auth_email,
            'password' => $this->auth_password,
            'locale' => app()->getLocale(),
            'is_active' => true,
        ]);

        auth()->login($user, remember: true);
        session()->regenerate();
        app(Cart::class)->syncWithUser($user);
        unset($this->lines);
        $this->showAuthModal = false;
        $this->dispatch('naqsha-toast', message: __('naqsha.cart.cart_saved'));
    }

    public function render()
    {
        $cart = app(Cart::class);

        return view('livewire.storefront.cart-page', [
            'subtotal' => $cart->subtotal(),
            'discountTotal' => $cart->discountTotal(),
            'total' => $cart->total(),
        ])->title(__('naqsha.cart.title'))->layoutData([
            'robots' => 'noindex, nofollow',
        ]);
    }
}
