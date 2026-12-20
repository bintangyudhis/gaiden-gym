<x-filament-panels::page>
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label for="tanggal" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</label>
            <input id="tanggal" type="date" wire:model.live="tanggal" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
        </div>
        <button type="button" wire:click="unduhCsv" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-500">
            Unduh CSV
        </button>
        <p class="text-sm text-gray-500 dark:text-gray-400">Omzet adalah penjualan paket, sesi, dan cafe. Top up adalah deposit saldo, jadi tidak dihitung omzet.</p>
    </div>

    @if ($report === null)
        <div class="rounded-lg border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
            Belum ada warnet. Buat mitra dulu dari menu Mitra.
        </div>
    @else
        <div class="mb-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['Omzet total', $report['omzet']],
                ['Omzet sesi', $report['omzet_sesi']],
                ['Omzet paket', $report['omzet_paket']],
                ['Omzet cafe', $report['omzet_cafe']],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900 dark:text-gray-100">Rp{{ number_format($value, 0, ',', '.') }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-2 font-semibold text-gray-900 dark:text-gray-100">Omzet per PC</h3>
                @forelse ($report['per_pc'] as $row)
                    <div class="flex justify-between border-b border-gray-100 py-1 text-sm dark:border-gray-700">
                        <span class="text-gray-700 dark:text-gray-200">{{ $row['pc'] }} ({{ $row['sesi'] }} sesi, {{ $row['menit'] }} menit)</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100">Rp{{ number_format($row['omzet'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada sesi selesai hari ini.</p>
                @endforelse
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-2 font-semibold text-gray-900 dark:text-gray-100">Omzet per paket</h3>
                @forelse ($report['per_paket'] as $row)
                    <div class="flex justify-between border-b border-gray-100 py-1 text-sm dark:border-gray-700">
                        <span class="text-gray-700 dark:text-gray-200">{{ $row['paket'] }} ({{ $row['terjual'] }} terjual)</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100">Rp{{ number_format($row['omzet'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada paket terjual hari ini.</p>
                @endforelse
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-2 font-semibold text-gray-900 dark:text-gray-100">Kas per metode bayar</h3>
                @forelse ($report['per_metode_bayar'] as $row)
                    <div class="flex justify-between border-b border-gray-100 py-1 text-sm dark:border-gray-700">
                        <span class="text-gray-700 dark:text-gray-200">{{ ucfirst($row['metode']) }}</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100">Masuk Rp{{ number_format($row['masuk'], 0, ',', '.') }}, keluar Rp{{ number_format($row['keluar'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada kas tercatat hari ini. Catat dari menu Kasir Shift.</p>
                @endforelse
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-2 font-semibold text-gray-900 dark:text-gray-100">Shift hari ini</h3>
                @forelse ($report['shift'] as $row)
                    <div class="border-b border-gray-100 py-1 text-sm dark:border-gray-700">
                        <span class="text-gray-700 dark:text-gray-200">{{ $row['operator'] }}: {{ $row['status'] }}, kas awal Rp{{ number_format($row['kas_awal'], 0, ',', '.') }}</span>
                        @if ($row['selisih'] !== null && $row['selisih'] !== 0)
                            <span class="font-semibold text-red-600 dark:text-red-400">selisih Rp{{ number_format($row['selisih'], 0, ',', '.') }}</span>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada shift dibuka hari ini.</p>
                @endforelse
            </div>
        </div>
    @endif
</x-filament-panels::page>
