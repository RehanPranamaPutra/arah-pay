<?php

namespace App\Models;

use App\Models\Concerns\HasDateColumn;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kasbon. */
class CashAdvance extends Model
{
    use HasDateColumn, HasFactory;

    protected $fillable = ['worker_id', 'date', 'amount', 'note'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
