<?php

namespace App\Http\Controllers;

use App\Support\LegalDetails;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;

class LegalPageController extends Controller
{
    public function privacy(?string $locale = null): View
    {
        return $this->page('privacy', $locale);
    }

    public function deleteAccount(?string $locale = null): View
    {
        return $this->page('delete_account', $locale);
    }

    private function page(string $page, ?string $locale): View
    {
        // An unfinished policy is only ever visible as a local preview.
        abort_unless(LegalDetails::isComplete() || App::isLocal(), 404);

        if ($locale !== null) {
            App::setLocale($locale);
        }

        return view('storefront.legal', [
            'page' => $page,
            'replacements' => LegalDetails::replacements(),
            'missing' => LegalDetails::missing(),
        ]);
    }
}
