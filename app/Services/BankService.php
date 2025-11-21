<?php
// app/Services/BankService.php
namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankService
{
    /** Deposit to a user's account (admin only) */
    public function deposit(User $admin, Account $to, int $amount, ?string $memo = null, ?string $idempotencyKey = null): Transaction
    {
        if ($amount <= 0) throw ValidationException::withMessages(['amount' => 'Amount must be positive.']);

        return DB::transaction(function () use ($admin, $to, $amount, $memo, $idempotencyKey) {
            // Lock target account
            $to = Account::whereKey($to->id)->lockForUpdate()->first();

            // Create transaction
            $tx = Transaction::create([
                'type'            => 'deposit',
                'amount'          => $amount,
                'memo'            => $memo,
                'performed_by'    => $admin->id,
                'to_account_id'   => $to->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            // Update cached balance
            $to->increment('balance', $amount);

            return $tx->fresh('entries');
        });
    }

    /** Withdraw from a user's account (admin only) */
    public function withdraw(User $admin, Account $from, int $amount, ?string $memo = null, ?string $idempotencyKey = null): Transaction
    {
        if ($amount <= 0) throw ValidationException::withMessages(['amount' => 'Amount must be positive.']);

        return DB::transaction(function () use ($admin, $from, $amount, $memo, $idempotencyKey) {
            $from = Account::whereKey($from->id)->lockForUpdate()->first();

            if ($from->balance < $amount) {
                throw ValidationException::withMessages(['amount' => 'Insufficient funds.']);
            }

            $tx = Transaction::create([
                'type'            => 'withdrawal',
                'amount'          => $amount,
                'memo'            => $memo,
                'performed_by'    => $admin->id,
                'from_account_id' => $from->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            $from->decrement('balance', $amount);

            return $tx->fresh('entries');
        });
    }

    /** User-to-user transfer */
    public function transfer(Account $from, Account $to, int $amount, ?string $memo = null, ?string $idempotencyKey = null): Transaction
    {
        if ($amount <= 0) throw ValidationException::withMessages(['amount' => 'Amount must be positive.']);
        if ($from->id === $to->id) throw ValidationException::withMessages(['to' => 'Cannot transfer to the same account.']);

        return DB::transaction(function () use ($from, $to, $amount, $memo, $idempotencyKey) {
            // Lock both accounts in a deterministic order to prevent deadlocks
            $ids = collect([$from->id, $to->id])->sort()->values();
            $locked = Account::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $from = $locked[$from->id];
            $to   = $locked[$to->id];

            if ($from->balance < $amount) {
                throw ValidationException::withMessages(['amount' => 'Insufficient funds.']);
            }

            $tx = Transaction::create([
                'type'            => 'transfer',
                'amount'          => $amount,
                'memo'            => $memo,
                'from_account_id' => $from->id,
                'to_account_id'   => $to->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            $from->decrement('balance', $amount);
            $to->increment('balance', $amount);

            return $tx->fresh('entries');
        });
    }
}
