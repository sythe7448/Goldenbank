<?php

namespace App\Livewire;

use App\Models\Account;
use App\Models\User;
use App\Services\BankService;
use App\Support\Currency;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class TransferForm extends Component
{
    public string $search = '';
    public array $results = [];          // [{ id, name }]
    public ?int $toAccountId = null;
    public ?string $toName = null;

    // Amount (your denominations)
    public int $bar = 0, $crown = 0, $bit = 0, $piece = 0, $tower = 0, $copper = 0;

    public ?string $memo = null;

    protected function rules(): array
    {
        return [
            'toAccountId' => ['required', 'integer', 'exists:accounts,id'],
            'memo'        => ['nullable', 'string', 'max:255'],
            'bar'    => ['nullable','integer','min:0'],
            'crown'  => ['nullable','integer','min:0'],
            'bit'    => ['nullable','integer','min:0'],
            'piece'  => ['nullable','integer','min:0'],
            'tower'  => ['nullable','integer','min:0'],
            'copper' => ['nullable','integer','min:0'],
        ];
    }

    #[Computed]
    public function amountCopper(): int
    {
        return Currency::toCopper([
            'bar' => $this->bar, 'crown' => $this->crown, 'bit' => $this->bit,
            'piece' => $this->piece, 'tower' => $this->tower, 'copper' => $this->copper,
        ]);
    }

    // Autocomplete as user types
    public function updatedSearch(): void
    {
        $term = trim($this->search);
        if (mb_strlen($term) < 2) {
            $this->results = [];
            return;
        }

        // Find up to 8 users (excluding me) that have an account
        $me = auth()->id();

        $this->results = User::query()
            ->where('id', '!=', $me)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->with('account:id,user_id')     // eager-load account
            ->take(8)
            ->get()
            ->filter(fn ($u) => $u->account) // must have an account
            ->map(fn ($u) => ['id' => $u->account->id, 'name' => $u->name])
            ->values()
            ->all();
    }

    public function pickRecipient(int $accountId, string $name): void
    {
        $this->toAccountId = $accountId;
        $this->toName = $name;
        $this->search = $name;
        $this->results = [];
    }

    public function clearRecipient(): void
    {
        $this->reset(['toAccountId', 'toName', 'search', 'results']);
    }

    public function submit(BankService $bank)
    {
        $this->validate();

        if ($this->amountCopper < 1) {
            throw ValidationException::withMessages(['amount' => 'Enter a positive amount.']);
        }

        $from = auth()->user()->account;
        $to   = Account::findOrFail($this->toAccountId);

        // Prevent sending to self
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['toAccountId' => 'You cannot transfer to yourself.']);
        }

        $bank->transfer($from, $to, $this->amountCopper, $this->memo);

        session()->flash('status', 'Transfer sent: ' . Currency::format($this->amountCopper));
        // reset amount fields
        $this->reset(['bar','crown','bit','piece','tower','copper','memo']);
    }

    public function render()
    {
        return view('livewire.transfer-form');
    }
}
