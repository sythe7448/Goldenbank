{{-- resources/views/livewire/transfer-form.blade.php --}}
<div x-data="{ open: false }" class="space-y-6">
    @if (session('status'))
        <div class="rounded-md bg-green-600/10 border border-green-600/30 px-4 py-2 text-green-300">
            {{ session('status') }}
        </div>
    @endif

    {{-- Recipient autocomplete --}}
    <div class="space-y-2 relative" @click.outside="open = false">
        <label class="block text-sm font-medium text-gray-200">Recipient</label>

        @if ($toAccountId)
            <div class="flex items-center justify-between rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2">
                <div>{{ $toName }}</div>
                <button type="button" wire:click="clearRecipient" class="text-sm text-gray-400 hover:text-gray-200">Change</button>
            </div>
        @else
            <input
                type="text"
                wire:model.debounce.300ms="search"
                @focus="open = true"
                placeholder="Type a name or email…"
                class="w-full rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2 focus:outline-none focus:ring focus:ring-indigo-500/50"
            />

            {{-- Results dropdown --}}
            @if ($results && count($results))
                <ul class="absolute z-10 mt-1 w-full rounded-md border border-gray-700 bg-gray-900/95 shadow-lg overflow-hidden" x-show="open">
                    @foreach ($results as $r)
                        <li>
                            <button
                                type="button"
                                wire:click="pickRecipient({{ $r['id'] }}, @js($r['name']))"
                                class="w-full text-left px-3 py-2 hover:bg-gray-800">
                                {{ $r['name'] }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            @elseif (mb_strlen($search) >= 2)
                <div class="absolute z-10 mt-1 w-full rounded-md border border-gray-700 bg-gray-900/95 px-3 py-2 text-sm text-gray-400" x-show="open">
                    No matches.
                </div>
            @endif
        @endif

        @error('toAccountId') <div class="text-sm text-red-400">{{ $message }}</div> @enderror
    </div>

    {{-- Amount (6-part) --}}
    <div class="space-y-2">
        <label class="block text-sm font-medium text-gray-200">Amount</label>
        <div class="grid grid-cols-6 gap-2">
            <input type="number" min="0" wire:model.debounce.300ms="bar"    placeholder="Bar"    class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
            <input type="number" min="0" wire:model.debounce.300ms="crown"  placeholder="Crown"  class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
            <input type="number" min="0" wire:model.debounce.300ms="bit"    placeholder="Bit"    class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
            <input type="number" min="0" wire:model.debounce.300ms="piece"  placeholder="Piece"  class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
            <input type="number" min="0" wire:model.debounce.300ms="tower"  placeholder="Tower"  class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
            <input type="number" min="0" wire:model.debounce.300ms="copper" placeholder="Copper" class="rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2" />
        </div>
        <div class="text-sm text-gray-400">
            Total: <span class="font-semibold text-gray-200">{{ \App\Support\Currency::format($this->amountCopper) }}</span>
        </div>
        @error('amount') <div class="text-sm text-red-400">{{ $message }}</div> @enderror
    </div>

    {{-- Memo --}}
    <div class="space-y-2">
        <label class="block text-sm font-medium text-gray-200">Memo (optional)</label>
        <input type="text" wire:model.live="memo"
               class="w-full rounded-md bg-gray-900/40 border border-gray-700 px-3 py-2 focus:outline-none focus:ring focus:ring-indigo-500/50" />
        @error('memo') <div class="text-sm text-red-400">{{ $message }}</div> @enderror
    </div>

    <div>
        <button wire:click="submit"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-500 focus:outline-none focus:ring focus:ring-indigo-500/50">
            Send
        </button>
    </div>
</div>

{{-- Minimal input component for nicer number fields (optional) --}}
@once
    @push('components')
        @php
            /* make a tiny inline blade component */
        @endphp
    @endpush
@endonce
