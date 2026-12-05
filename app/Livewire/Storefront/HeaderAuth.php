<?php

namespace App\Livewire\Storefront;

use App\Models\User;
use App\Services\Orders\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

class HeaderAuth extends Component
{
    public bool $showModal = false;

    public bool $isRegister = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public ?string $errorMessage = null;

    #[On('open-auth-modal')]
    public function open(bool $register = false): void
    {
        $this->isRegister = $register;
        $this->showModal = true;
        $this->errorMessage = null;
        $this->reset(['name', 'email', 'password']);
    }

    public function close(): void
    {
        $this->showModal = false;
        $this->errorMessage = null;
    }

    public function login(): void
    {
        $this->errorMessage = null;
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if (! auth()->attempt(['email' => $this->email, 'password' => $this->password], remember: true)) {
            $this->errorMessage = __('auth.failed') ?: 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';

            return;
        }

        session()->regenerate();
        app(Cart::class)->syncWithUser(auth()->user());
        $this->showModal = false;
        $this->dispatch('naqsha-toast', message: __('naqsha.auth.logged_in') ?? 'تم تسجيل الدخول بنجاح');
        $this->dispatch('user-authenticated');
        $this->js('window.location.reload()');
    }

    public function register(): void
    {
        $this->errorMessage = null;
        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'locale' => app()->getLocale(),
            'is_active' => true,
        ]);

        auth()->login($user, remember: true);
        session()->regenerate();
        app(Cart::class)->syncWithUser($user);
        $this->showModal = false;
        $this->dispatch('naqsha-toast', message: __('naqsha.auth.registered') ?? 'تم إنشاء الحساب بنجاح');
        $this->dispatch('user-authenticated');
        $this->js('window.location.reload()');
    }

    public function logout(): void
    {
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->dispatch('naqsha-toast', message: __('naqsha.auth.logged_out') ?? 'تم تسجيل الخروج');
        $this->js('window.location.reload()');
    }

    public function render()
    {
        return view('livewire.storefront.header-auth');
    }
}
