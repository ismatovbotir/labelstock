<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question written to the LabelStock bot and the AI's answer (2026-12-18). */
class BotQuestion extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['searches' => 'array'];
    }
}
