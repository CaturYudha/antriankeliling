@php
    use Illuminate\Support\Facades\Storage;
@endphp
<div class="min-h-screen bg-gradient-to-br from-slate-50 via-gray-50 to-blue-50 text-gray-900" wire:poll.5s>
    <div class="max-w-7xl mx-auto px-6 py-10 space-y-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1">
                <p class="text-sm text-gray-500">Display Ruang Tunggu</p>
                <h1 class="text-3xl font-bold text-gray-900">Antrian Layanan</h1>
                @if($activeEvent)
                    <p class="text-sm text-gray-600">Event: {{ $activeEvent->name }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <div>
                    <label class="text-xs text-gray-500">Pilih Event</label>
                    <select wire:model="eventId" class="rounded-lg border-gray-200 bg-white shadow-sm px-3 py-2">
                        <option value="">-</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}">{{ $event->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($setting?->image)
                    <img src="{{ Storage::url($setting->image) }}" class="h-12 w-12 rounded-full border border-gray-200 shadow-sm" />
                @endif
            </div>
        </div>

        @if($activeEvent)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @forelse($serviceCards as $card)
                    <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-5">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <p class="text-xs text-gray-500">Layanan</p>
                                <h3 class="text-xl font-semibold text-gray-900">{{ $card['service']->name }}</h3>
                            </div>
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700">{{ $card['service']->prefix }}</span>
                        </div>

                        <div class="space-y-2">
                            <div class="bg-blue-50 rounded-lg p-3">
                                <p class="text-xs text-blue-800">Sedang dipanggil / dilayani</p>
                                <p class="text-3xl font-bold text-blue-900">
                                    {{ $card['current']?->number ?? '—' }}
                                </p>
                                @if($card['current'])
                                    <p class="text-xs text-blue-800 mt-1">{{ $card['current']->status_label }} • {{ $card['current']->updated_at->format('H:i') }}</p>
                                @endif
                            </div>

                            <div class="bg-emerald-50 rounded-lg p-3">
                                <p class="text-xs text-emerald-800">Terakhir selesai</p>
                                <p class="text-2xl font-semibold text-emerald-900">{{ $card['lastFinished']?->number ?? '—' }}</p>
                                @if($card['lastFinished'])
                                    <p class="text-xs text-emerald-800 mt-1">{{ $card['lastFinished']->finished_at?->format('H:i') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3">
                            <p class="text-xs text-gray-500 mb-1">Menunggu</p>
                            <div class="flex flex-wrap gap-2">
                                @forelse($card['waiting'] as $queue)
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">{{ $queue->number }}</span>
                                @empty
                                    <span class="text-xs text-gray-400">Kosong</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-gray-600">Belum ada layanan aktif untuk event ini.</div>
                @endforelse
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-lg font-semibold text-gray-900">Daftar menunggu</h4>
                    </div>
                    <div class="space-y-2 max-h-80 overflow-y-auto pr-2">
                        @forelse($serviceCards as $card)
                            @foreach($card['waiting'] as $queue)
                                <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-gray-100">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">{{ $queue->number }}</p>
                                        <p class="text-xs text-gray-500">{{ $card['service']->name }} • {{ $queue->created_at->format('H:i') }}</p>
                                    </div>
                                    <span class="text-xs text-gray-500">Menunggu</span>
                                </div>
                            @endforeach
                        @empty
                            <p class="text-sm text-gray-500">Tidak ada data.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-lg font-semibold text-gray-900">Riwayat panggilan</h4>
                    </div>
                    <div class="space-y-2 max-h-80 overflow-y-auto pr-2">
                        @forelse($recentCalls as $log)
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-gray-100">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">{{ $log->queue->number ?? '-' }} • {{ $log->service->name ?? '-' }}</p>
                                    <p class="text-xs text-gray-500">{{ ucfirst(str_replace('_',' ',$log->action)) }} • {{ $log->created_at->format('H:i') }}</p>
                                </div>
                                @if($log->user)
                                    <span class="text-xs text-gray-500">{{ $log->user->name }}</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Belum ada riwayat.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 text-gray-600">
                Pilih event aktif untuk menampilkan antrian.
            </div>
        @endif
    </div>
</div>
