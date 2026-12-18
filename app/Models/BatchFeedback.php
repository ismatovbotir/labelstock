<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer's feedback on a batch, left after scanning the QR code on a box label. Seen only by the seller (and admins). */
class BatchFeedback extends Model
{
    protected $table = 'batch_feedback';

    protected $fillable = ['box', 'rating', 'message', 'phone', 'locale'];

    protected function casts(): array
    {
        return ['box' => 'integer', 'rating' => 'integer'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** "★★★★☆", or null without a rating. */
    public function stars(): ?string
    {
        return $this->rating ? str_repeat('★', $this->rating).str_repeat('☆', 5 - $this->rating) : null;
    }
}
