<?php
namespace App\Policies;
use App\Models\TransactionTag;
use App\Models\User;
class TransactionTagPolicy {
    public function update(User $user, TransactionTag $model): bool { return $user->id === $model->user_id; }
    public function delete(User $user, TransactionTag $model): bool { return $user->id === $model->user_id; }
}
