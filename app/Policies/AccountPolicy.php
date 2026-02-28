<?php
namespace App\Policies;
use App\Models\Account;
use App\Models\User;
class AccountPolicy {
    public function update(User $user, Account $model): bool { return $user->id === $model->user_id; }
    public function delete(User $user, Account $model): bool { return $user->id === $model->user_id; }
}
