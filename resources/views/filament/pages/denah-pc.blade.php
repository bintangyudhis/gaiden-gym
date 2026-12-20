<x-filament-panels::page>
    <div wire:poll.10s>
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="member" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Member untuk sesi baru</label>
                <select id="member" wire:model.live="memberId" class="w-64 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                    <option value="">Pilih member</option>
                    @foreach ($members as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="paket" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Paket (opsional)</label>
                <select id="paket" wire:model.live="packageId" class="w-64 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                    <option value="">Tanpa paket (hitung per menit)</option>
                    @foreach ($packages as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Pilih member, lalu tekan Mulai pada PC kosong. Denah diperbarui tiap 10 detik.</p>
        </div>

        @if (empty($layout))
            <div class="rounded-lg border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                Belum ada PC di warnet ini. Tambah PC dari menu PC.
            </div>
        @endif

        @foreach ($layout as $row)
            <div class="mb-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($row as $card)
                    @php
                        $statusClasses = match ($card['status']) {
                            'idle' => 'border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-950',
                            'dipakai' => 'border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-950',
                            'booking' => 'border-amber-200 bg-amber-50 dark:border-amber-800 dark:bg-amber-950',
                            'maintenance' => 'border-gray-300 bg-gray-100 dark:border-gray-700 dark:bg-gray-800',
                            default => 'border-gray-300 bg-gray-200 dark:border-gray-700 dark:bg-gray-800',
                        };
                        $statusLabel = match ($card['status']) {
                            'idle' => 'Kosong',
                            'dipakai' => 'Dipakai',
                            'booking' => 'Dibooking',
                            'maintenance' => 'Maintenance',
                            default => 'Mati',
                        };
                    @endphp
                    <div class="rounded-xl border p-4 {{ $statusClasses }}">
                        <div class="flex items-center justify-between">
                            <span class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $card['pc']->name }}</span>
                            <span class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ $statusLabel }}</span>
                        </div>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ ucfirst($card['pc']->type) }} &middot; Rp{{ number_format($card['pc']->rate(), 0, ',', '.') }}/jam</p>
                        @if ($card['is_locked'])
                            <p class="mt-2 inline-block rounded-full bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">Terkunci: {{ $card['locked_reason'] }}</p>
                        @endif
                        @if ($card['member_name'])
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $card['member_name'] }}</p>
                        @endif
                        @if ($card['package_name'])
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Paket {{ $card['package_name'] }}</p>
                        @endif
                        @if ($card['remaining_minutes'] !== null)
                            <p class="mt-1 text-sm text-gray-700 dark:text-gray-200">Sisa {{ $card['remaining_minutes'] }} menit</p>
                        @elseif ($card['elapsed_minutes'] !== null)
                            <p class="mt-1 text-sm text-gray-700 dark:text-gray-200">Jalan {{ $card['elapsed_minutes'] }} menit</p>
                        @endif
                        @if ($card['nearly_empty'])
                            <p class="mt-2 inline-block rounded-full bg-amber-500 px-2 py-0.5 text-xs font-semibold text-white">Hampir habis</p>
                        @endif
                        <div class="mt-3 flex gap-2">
                            @if ($card['status'] === 'idle' && ! $card['is_locked'])
                                <button type="button" wire:click="mulaiSesi({{ $card['pc']->id }})" wire:loading.attr="disabled" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50">Mulai</button>
                            @endif
                            @if ($card['status'] === 'dipakai')
                                <button type="button" wire:click="hentikanSesi({{ $card['pc']->id }})" wire:loading.attr="disabled" class="rounded-lg bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50">Hentikan</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
