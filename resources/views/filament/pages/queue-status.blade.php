<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50" wire:poll.5000ms="loadData">
    <div class="relative pt-10 pb-6">
        <div class="relative container mx-auto px-4 text-center">
            <h1 class="text-3xl font-bold text-gray-900 mb-1">
                Status Antrian
            </h1>
            <p class="text-lg text-gray-600 font-medium">{{ $queue->service->name }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ $queue->event?->name }}</p>
        </div>
    </div>

    <div class="container mx-auto px-4 pb-8 max-w-2xl">
        <div class="bg-white/80 backdrop-blur-md rounded-3xl shadow-xl border border-white/40 p-8 mb-8">
            <div class="text-center mb-6">
                <h2 class="text-lg font-semibold text-gray-700 mb-4">Nomor Antrian Anda</h2>
                <div class="relative">
                    <div class="relative bg-gradient-to-r from-blue-500 to-indigo-600 rounded-2xl p-6 text-white shadow-lg">
                        <div class="text-6xl font-bold mb-2">{{ $queue->number }}</div>
                        <div class="inline-flex items-center px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm">
                            <div class="w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse"></div>
                            <span class="text-sm font-medium">{{ $this->getStatusLabel() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 text-sm text-gray-600">
                <div class="p-3 rounded-lg bg-gray-50">
                    <p class="text-xs text-gray-500">Diambil</p>
                    <p class="font-semibold">{{ $queue->created_at->format('d M H:i') }}</p>
                </div>
                <div class="p-3 rounded-lg bg-gray-50">
                    <p class="text-xs text-gray-500">Dipanggil</p>
                    <p class="font-semibold">{{ $queue->called_at?->format('d M H:i') ?? '—' }}</p>
                </div>
                <div class="p-3 rounded-lg bg-gray-50">
                    <p class="text-xs text-gray-500">Dilayani</p>
                    <p class="font-semibold">{{ $queue->serving_at?->format('d M H:i') ?? '—' }}</p>
                </div>
                <div class="p-3 rounded-lg bg-gray-50">
                    <p class="text-xs text-gray-500">Selesai</p>
                    <p class="font-semibold">{{ $queue->finished_at?->format('d M H:i') ?? '—' }}</p>
                </div>
            </div>
        </div>

        @if(!in_array($queue->status, ['done','canceled','no_show']))
            <div class="bg-white/80 backdrop-blur-md rounded-3xl shadow-xl border border-white/40 p-8">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-gray-800">Antrian Sedang Dilayani</h2>
                    @if ($waitingCount)
                        <div class="bg-orange-100 text-orange-800 px-4 py-2 rounded-full text-sm font-medium">
                            {{ $waitingCount }} antrian di depan Anda
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse ($currentQueues as $currentQueue)
                        <div class="relative bg-white/90 border border-gray-200 rounded-2xl p-6 text-center hover:shadow-lg transition-all duration-300">
                            <p class="text-xs text-gray-500 mb-1">{{ $currentQueue->service->name }}</p>
                            <p class="text-2xl font-bold text-blue-600">{{ $currentQueue->number }}</p>
                            <div class="mt-3 flex items-center justify-center">
                                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                                <span class="ml-2 text-xs text-gray-500">Sedang dilayani</span>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-6 text-gray-500">
                            Belum ada antrian yang sedang dilayani.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        <div class="text-center mt-8 p-4">
            <div class="inline-flex items-center px-4 py-2 bg-white/60 backdrop-blur-sm rounded-full border border-white/20">
                <div class="w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse"></div>
                <span class="text-sm text-gray-600">Memperbarui otomatis setiap 5 detik</span>
            </div>
        </div>
    </div>
</div>
