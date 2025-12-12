<div class="min-h-screen bg-gradient-to-br from-slate-50 via-gray-50 to-blue-50" wire:poll.5s>
    <div class="max-w-5xl mx-auto px-6 py-12 space-y-8">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Kiosk Cetak Antrian</p>
                <h1 class="text-3xl font-bold text-gray-900">Ambil Nomor Antrian</h1>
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
                @if($activeEvent?->assignedUser?->name)
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                        Petugas: {{ $activeEvent->assignedUser->name }}
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($services as $service)
                <button wire:click="print({{ $service->id }})" class="group relative rounded-2xl border border-gray-100 bg-white shadow-sm p-5 text-left hover:-translate-y-1 hover:shadow-lg transition">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-semibold text-gray-900">{{ $service->name }}</h3>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700">{{ $service->prefix }}</span>
                    </div>
                    <p class="text-sm text-gray-500">Tekan untuk cetak nomor</p>
                    <div class="absolute inset-0 rounded-2xl border-2 border-blue-100 opacity-0 group-hover:opacity-100 transition"></div>
                </button>
            @empty
                <div class="col-span-full text-gray-600">Belum ada layanan aktif untuk event ini.</div>
            @endforelse
        </div>
    </div>
</div>
