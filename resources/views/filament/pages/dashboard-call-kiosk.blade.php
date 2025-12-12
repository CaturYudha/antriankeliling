<x-filament-panels::page>
    <div class="space-y-6" wire:poll.5s>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-gray-900 shadow-sm border border-gray-100/80 dark:border-gray-800 rounded-xl p-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-sm text-gray-500">Mulai Event</p>
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Pilih event & layanan</h2>
                    </div>
                    @if($activeEvent)
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-200">
                            Aktif
                        </span>
                    @endif
                </div>

                <form wire:submit.prevent="startDuty" class="space-y-4">
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Event</label>
                        <select wire:model="eventId" class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                            <option value="">Pilih event aktif</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}">
                                    {{ $event->name }} @if($event->starts_at) — {{ $event->starts_at?->format('d M H:i') }} @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Layanan yang dilayani</label>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($services as $service)
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2 cursor-pointer">
                                    <input type="checkbox" value="{{ $service->id }}" wire:model="serviceIds" class="rounded text-blue-600 focus:ring-blue-500">
                                    <span class="text-sm text-gray-800 dark:text-gray-100">{{ $service->name }} ({{ $service->prefix }})</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500">Multi-select diperbolehkan.</p>
                    </div>

                    <div class="flex gap-3">
                        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold shadow hover:bg-blue-700">
                            Mulai Bertugas
                        </button>
                        <button type="button" wire:click="endDuty" class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
                            Akhiri
                        </button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-gradient-to-br from-blue-50 to-indigo-100 dark:from-blue-900/30 dark:to-indigo-900/30 border border-blue-100/60 dark:border-blue-900/30 rounded-xl p-5">
                    @if($activeEvent)
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                            <div>
                                <p class="text-sm text-blue-700/80 dark:text-blue-200/80">Event aktif</p>
                                <h3 class="text-2xl font-semibold text-blue-900 dark:text-white">{{ $activeEvent->name }}</h3>
                                <p class="text-sm text-blue-900/70 dark:text-blue-100/70 mt-1">
                                    {{ $activeEvent->starts_at?->format('d M H:i') }} @if($activeEvent->ends_at) - {{ $activeEvent->ends_at?->format('d M H:i') }} @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($serviceIds as $sid)
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-white/90 text-blue-700 border border-blue-200 shadow-sm">
                                        {{ $serviceLookup[$sid]->name ?? 'Layanan' }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="text-gray-600 dark:text-gray-100">
                            <p class="font-semibold text-lg">Belum ada event aktif</p>
                            <p class="text-sm text-gray-500">Pilih event terlebih dahulu untuk memulai.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if($activeEvent && $serviceStats->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($serviceStats as $serviceId => $stat)
                    <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <p class="text-xs text-gray-500">Layanan</p>
                                <h4 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $serviceLookup[$serviceId]->name ?? 'Layanan' }}</h4>
                            </div>
                            <button wire:click="callNext({{ $serviceId }})" class="px-3 py-1 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                                Panggil berikutnya
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-sm">
                            <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-2">
                                <p class="text-[11px] text-gray-500">Menunggu</p>
                                <p class="text-lg font-semibold text-blue-700 dark:text-blue-200">{{ $stat['waiting'] }}</p>
                            </div>
                            <div class="bg-amber-50 dark:bg-amber-900/30 rounded-lg p-2">
                                <p class="text-[11px] text-gray-500">Dipanggil</p>
                                <p class="text-lg font-semibold text-amber-700 dark:text-amber-200">{{ $stat['called'] + $stat['serving'] }}</p>
                            </div>
                            <div class="bg-emerald-50 dark:bg-emerald-900/30 rounded-lg p-2">
                                <p class="text-[11px] text-gray-500">Selesai</p>
                                <p class="text-lg font-semibold text-emerald-700 dark:text-emerald-200">{{ $stat['done'] }}</p>
                            </div>
                        </div>
                        <div class="flex gap-2 text-xs text-gray-500 mt-2">
                            <span>Dibatalkan: {{ $stat['canceled'] }}</span>
                            <span>|</span>
                            <span>No show: {{ $stat['no_show'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white">Sedang dipanggil / dilayani</h4>
                    </div>
                    <div class="space-y-2">
                        @forelse($activeQueues as $queue)
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/70">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $queue->number }} • {{ $queue->service->name }}</p>
                                    <p class="text-xs text-gray-500">Status: {{ $queue->status_label }}</p>
                                </div>
                                <div class="flex gap-2">
                                    @if($queue->status === \App\Models\Queue::STATUS_CALLED)
                                        <button wire:click="markServing({{ $queue->id }})" class="px-3 py-1 text-xs rounded-lg bg-amber-500 text-white">Mulai</button>
                                    @endif
                                    <button wire:click="markDone({{ $queue->id }})" class="px-3 py-1 text-xs rounded-lg bg-emerald-600 text-white">Selesai</button>
                                    <button wire:click="markNoShow({{ $queue->id }})" class="px-3 py-1 text-xs rounded-lg bg-orange-500 text-white">No show</button>
                                    <button wire:click="markCancel({{ $queue->id }})" class="px-3 py-1 text-xs rounded-lg bg-gray-200 text-gray-800">Batal</button>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Belum ada panggilan aktif.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white">Daftar menunggu</h4>
                    </div>
                    <div class="space-y-2 max-h-80 overflow-y-auto pr-2">
                        @forelse($waitingQueues as $queue)
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-gray-100 dark:border-gray-800">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $queue->number }} • {{ $queue->service->name }}</p>
                                    <p class="text-xs text-gray-500">Masuk: {{ $queue->created_at->format('H:i') }}</p>
                                </div>
                                <button wire:click="callNext({{ $queue->service_id }})" class="px-3 py-1 text-xs rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                                    Panggil
                                </button>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Tidak ada antrian menunggu.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white">Riwayat panggilan</h4>
                </div>
                <div class="space-y-2">
                    @forelse($logs as $log)
                        <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-gray-100 dark:border-gray-800">
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $log->queue->number ?? '-' }} • {{ $log->service->name ?? '-' }}</p>
                                <p class="text-xs text-gray-500">{{ ucfirst(str_replace('_',' ',$log->action)) }} — {{ $log->created_at->format('H:i') }}</p>
                            </div>
                            @if($log->user)
                                <p class="text-xs text-gray-500">Petugas: {{ $log->user->name }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada riwayat.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
