<?php

namespace App\Http\Controllers;

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\BankService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TransferController extends Controller
{
    public function create()
    {
        // Blade just renders the Livewire component
        return view('transfers.create');
    }

// Optional (non-Livewire submit)
    public function store(Request $request, BankService $bank)
    {
        $data = $request->validate([
            'to_account_id' => ['required','exists:accounts,id'],
            'bar' => 'nullable|integer|min:0',
            'crown' => 'nullable|integer|min:0',
            'bit' => 'nullable|integer|min:0',
            'piece' => 'nullable|integer|min:0',
            'tower' => 'nullable|integer|min:0',
            'copper' => 'nullable|integer|min:0',
            'memo' => 'nullable|string|max:255',
        ]);

        $amount = Currency::toCopper($data);
        abort_if($amount < 1, 422, 'Enter a positive amount.');

        $from = auth()->user()->account;
        $to   = Account::findOrFail($data['to_account_id']);
        abort_if($from->id === $to->id, 422, 'You cannot transfer to yourself.');

        $bank->transfer($from, $to, $amount, $data['memo'] ?? null);

        return back()->with('status', 'Transfer sent!');
    }
}
