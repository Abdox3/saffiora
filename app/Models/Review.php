<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    /** A blank name marks a review whose author deleted their account. */
    protected function customerName(): Attribute
    {
        return Attribute::get(fn (?string $value): string => filled($value) ? $value : __('naqsha.reviews.deleted_account'));
    }

    /**
     * Lets the app hide every review by one author without learning who they are.
     * Keyed with the app key, so it can't be turned back into an account or email.
     */
    public function authorKey(): string
    {
        $author = match (true) {
            $this->user_id !== null => "user:{$this->user_id}",
            filled($this->customer_email) => 'email:'.mb_strtolower($this->customer_email),
            default => "order:{$this->order_id}",
        };

        return substr(hash_hmac('sha256', "review-author:{$author}", (string) config('app.key')), 0, 32);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }
}
