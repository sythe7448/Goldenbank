<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Transaction extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'integer'];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Account::class,'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Account::class,'to_account_id');
    }
}
