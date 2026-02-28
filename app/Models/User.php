<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username', 'email', 'nickname', 'password',
        'default_currency', 'first_day_of_week',
        'long_date_format', 'short_date_format',
        'long_time_format', 'short_time_format',
        'decimal_separator', 'digit_grouping_symbol',
        'timezone', 'language', 'avatar_color',
        'enable_two_factor', 'two_factor_secret',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'enable_two_factor' => 'boolean',
        ];
    }

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function transactionCategories()
    {
        return $this->hasMany(TransactionCategory::class);
    }

    public function transactionTags()
    {
        return $this->hasMany(TransactionTag::class);
    }
}
