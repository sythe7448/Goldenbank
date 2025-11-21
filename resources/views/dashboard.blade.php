<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Balance card --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                @php
                    $balanceCopper = (int) (auth()->user()->account->balance ?? 0);
                    $pretty = \App\Support\Currency::format($balanceCopper);
                @endphp
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Current Balance</h3>
                        <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $pretty }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Recent Transactions</h3>

                {{-- Filament root & body wrappers for scoped CSS --}}
                <div class="fi" data-theme="filament">
                    <div class="fi-body">
                        <livewire:user-transactions-table />
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
