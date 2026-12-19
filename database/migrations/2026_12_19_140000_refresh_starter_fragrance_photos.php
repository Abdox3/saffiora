<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $slugs = [
            'damask-rose',
            'amber-nights',
            'sham-oud',
            'citrus-breeze',
            'vanilla-silk',
            'jasmine-musk',
            'velvet-saffron',
            'midnight-leather',
        ];

        $disk = config('filesystems.media_disk', 'public');

        foreach ($slugs as $slug) {
            $product = Product::where('slug', $slug)->first();
            $imagePath = database_path("seeders/assets/fragrances/{$slug}.jpg");

            if (! $product || ! is_file($imagePath)) {
                continue;
            }

            $product->clearMediaCollection('primary_image');
            $product->addMedia($imagePath)
                ->preservingOriginal()
                ->toMediaCollection('primary_image', $disk);
        }
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
