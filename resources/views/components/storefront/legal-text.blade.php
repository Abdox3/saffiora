@props(['text', 'replacements'])
@php
    $html = e($text);

    foreach ($replacements as $key => $value) {
        // Unfilled blanks stand out in the local preview; the email reads left to right in both languages.
        $filled = match (true) {
            str_starts_with($value, '[') => '<mark class="rounded bg-amber-200 px-1">'.e($value).'</mark>',
            $key === 'email' => '<a href="mailto:'.e($value).'" dir="ltr" class="font-medium text-naqsha-700 underline underline-offset-4 hover:text-naqsha-900">'.e($value).'</a>',
            default => e($value),
        };

        $html = str_replace(':'.$key, $filled, $html);
    }
@endphp
{!! $html !!}
