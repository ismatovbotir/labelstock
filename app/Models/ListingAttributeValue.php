<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingAttributeValue extends Model
{
    public $timestamps = false;

    protected $fillable = ['listing_id', 'attribute_id', 'attribute_option_id', 'label_shape_id', 'value_number', 'value_number_2', 'value_text'];

    protected function casts(): array
    {
        return ['value_number' => 'float', 'value_number_2' => 'float'];
    }

    /** The raw form value: option/shape id, number, text, or ['w' => .., 'h' => ..] for a size. */
    public function formValue(): mixed
    {
        if ($this->value_number_2 !== null) {
            return ['w' => $this->value_number, 'h' => $this->value_number_2];
        }

        return $this->attribute_option_id ?? $this->label_shape_id ?? $this->value_number ?? $this->value_text;
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'attribute_option_id');
    }

    public function shape(): BelongsTo
    {
        return $this->belongsTo(LabelShape::class, 'label_shape_id');
    }
}
