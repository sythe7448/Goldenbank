<?php

namespace App\Livewire;

use App\Models\Transaction;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\Concerns\InteractsWithActions;

use Livewire\Component;

class UserTransactionsTable extends Component implements HasSchemas, HasTable, HasActions
{
    use InteractsWithSchemas;
    use InteractsWithTable;
    use InteractsWithActions;

    public function table(Table $table): Table
    {
        $aid = auth()->user()?->account?->id ?? 0;

        return $table
            ->query(
                Transaction::query()
                    ->with(['fromAccount.user:id,name','toAccount.user:id,name'])
                    ->where(fn ($q) => $q->where('from_account_id', $aid)->orWhere('to_account_id', $aid))
            )
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('type')
                    ->badge()
                    ->colors([
                        'success' => 'deposit',
                        'danger'  => 'withdrawal',
                        'warning' => 'transfer',
                    ])
                    ->sortable(),

                TextColumn::make('counterparty')
                    ->label('Counterparty')
                    ->state(function ($record) use ($aid) {
                        $fromUser = $record->fromAccount?->user?->name;
                        $toUser   = $record->toAccount?->user?->name;

                        if ($record->to_account_id === $aid && $fromUser) return $fromUser;
                        if ($record->from_account_id === $aid && $toUser) return $toUser;

                        return $fromUser ?: $toUser ?: 'System';
                    })
                    ->searchable(),

                // Signed amount from *this* user's perspective
                TextColumn::make('amount')
                    ->label('Amount')
                    ->state(function ($record) use ($aid) {
                        $amount = (int) $record->amount;

                        $sign = 0;
                        if ($record->type === 'transfer') {
                            $sign = $record->to_account_id === $aid ? +1 : -1;
                        } elseif ($record->type === 'deposit') {
                            $sign = $record->to_account_id === $aid ? +1 : -1;
                        } elseif ($record->type === 'withdrawal') {
                            $sign = $record->from_account_id === $aid ? -1 : +1;
                        }

                        $pretty = \App\Support\Currency::format(abs($amount));
                        return ($sign < 0 ? '-' : '+') . ' ' . $pretty;
                    })
                    ->sortable(),

                TextColumn::make('memo')
                    ->toggleable()
                    ->wrap()
                    ->limit(60),
            ])
            ->paginationPageOptions([10, 25, 50])
            ->striped();
    }

    public function render()
    {
        return view('livewire.user-transactions-table');
    }
}
