<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionTag extends Model
{
    protected $fillable = ['user_id', 'name'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->belongsToMany(Transaction::class, 'transaction_tag_pivot');
    }
}
