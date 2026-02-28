<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id', 'type', 'category_id', 'account_id',
        'to_account_id', 'amount', 'to_amount',
        'transaction_date', 'comment', 'location',
        'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'to_amount' => 'decimal:2',
            'transaction_date' => 'datetime',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category()
    {
        return $this->belongsTo(TransactionCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(TransactionTag::class, 'transaction_tag_pivot');
    }
}
