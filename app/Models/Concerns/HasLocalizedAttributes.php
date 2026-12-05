<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\App;

/**
 * Arabic is the source of truth for content; English is optional and falls back to Arabic
 * so a half-translated catalogue never renders an empty label.
 */
trait HasLocalizedAttributes
{
    public function localized(string $attribute, ?string $locale = null): ?string
    {
        $locale = $locale ?? App::getLocale();
        $primary = $this->getAttribute($attribute.'_'.$locale);

        if (filled($primary)) {
            return $primary;
        }

        return $this->getAttribute($attribute.'_'.config('naqsha.default_content_locale', 'ar'));
    }
}
