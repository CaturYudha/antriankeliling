<x-filament-panels::page>
    <div class="space-y-6" wire:poll.10s>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <p class="text-xs text-gray-500">Event aktif</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $activeEvents->count() }}</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <p class="text-xs text-gray-500">Petugas</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $petugasCount }}</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <p class="text-xs text-gray-500">Layanan</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $serviceCount }}</p>
            </div>
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <p class="text-xs text-gray-500">Antrian hari ini</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
                <div class="flex gap-2 text-[11px] text-gray-500 mt-2">
                    <span>Menunggu {{ $stats['waiting'] }}</span>
                    <span>|</span>
                    <span>Dilayani {{ $stats['serving'] }}</span>
                    <span>|</span>
                    <span>Selesai {{ $stats['done'] }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Event aktif</h3>
                </div>
                <div class="space-y-2">
                    @forelse($activeEvents as $event)
                        <div class="px-3 py-2 rounded-lg border border-gray-100 dark:border-gray-800">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $event->name }}</p>
                            <p class="text-xs text-gray-500">Petugas: {{ $event->assignedUser?->name ?? 'Belum ada' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Tidak ada event aktif.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Petugas bertugas</h3>
                </div>
                <div class="space-y-2 max-h-72 overflow-y-auto pr-2">
                    @forelse($activePetugas as $assignment)
                        <div class="px-3 py-2 rounded-lg border border-gray-100 dark:border-gray-800">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $assignment->user->name }}</p>
                            <p class="text-xs text-gray-500">{{ $assignment->event->name }} • {{ $assignment->service->name }}</p>
                            <p class="text-xs text-gray-400">Mulai: {{ $assignment->started_at?->format('d M H:i') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada petugas aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm p-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Statistik per layanan (hari ini)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2">Layanan</th>
                            <th class="py-2">Total</th>
                            <th class="py-2">Menunggu</th>
                            <th class="py-2">Dilayani</th>
                            <th class="py-2">Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($queuePerService as $row)
                            <tr>
                                <td class="py-2 text-gray-900 dark:text-white">{{ $row->service->name ?? '-' }}</td>
                                <td class="py-2">{{ $row->total }}</td>
                                <td class="py-2">{{ $row->waiting }}</td>
                                <td class="py-2">{{ $row->serving }}</td>
                                <td class="py-2">{{ $row->done }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-3 text-gray-500">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
