<?php
namespace App\Policies;
use App\Models\TransactionCategory;
use App\Models\User;
class TransactionCategoryPolicy {
    public function update(User $user, TransactionCategory $model): bool { return $user->id === $model->user_id; }
    public function delete(User $user, TransactionCategory $model): bool { return $user->id === $model->user_id; }
}
