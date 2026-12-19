@php
    use App\Support\Locale;

    $current = Locale::current();
    $target = $current === 'ar' ? 'en' : 'ar';
    $label = $target === 'ar' ? 'العربية' : 'English';
@endphp

<form method="POST" action="{{ route('locale.switch') }}" class="flex items-center">
    @csrf
    <input type="hidden" name="locale" value="{{ $target }}">
    <button
        type="submit"
        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 cursor-pointer"
        title="{{ $label }}"
    >
        <svg class="h-3.5 w-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ $label }}</span>
    </button>
</form>
