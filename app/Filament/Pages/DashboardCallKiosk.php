<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Models\EventUserService;
use App\Models\Queue;
use App\Models\QueueLog;
use App\Models\Service;
use App\Services\QueueService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class DashboardCallKiosk extends Page
{
    protected static string $view = 'filament.pages.dashboard-call-kiosk';

    protected static ?string $title = 'Dashboard Petugas';

    protected static ?string $navigationLabel = 'Dashboard Petugas';

    protected static ?string $navigationIcon = 'heroicon-o-speaker-wave';

    protected static ?string $navigationGroup = 'Petugas';

    public ?int $eventId = null;

    public array $serviceIds = [];

    protected QueueService $queueService;

    public function __construct()
    {
        $this->queueService = app(QueueService::class);
    }

    public static function canAccess(): bool
    {
        return auth()->user()->role === 'petugas' || auth()->user()->role === 'admin';
    }

    public function mount(): void
    {
        $this->eventId = session('active_event_id');
        $this->serviceIds = session('active_service_ids', []);

        if (!$this->eventId) {
            $this->eventId = Event::active()->orderBy('starts_at')->first()?->id;
        }
    }

    public function startDuty(): void
    {
        $this->validate([
            'eventId' => ['required', 'exists:events,id'],
            'serviceIds' => ['required', 'array', 'min:1'],
            'serviceIds.*' => ['exists:services,id'],
        ]);

        $event = Event::active()->findOrFail($this->eventId);

        if ($event->assigned_user_id && $event->assigned_user_id !== auth()->id()) {
            Notification::make()
                ->danger()
                ->title('Event sudah dipakai petugas lain')
                ->body('Setiap event hanya boleh 1 petugas aktif.')
                ->send();

            return;
        }

        $event->update(['assigned_user_id' => auth()->id()]);

        foreach ($this->serviceIds as $serviceId) {
            EventUserService::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'user_id' => auth()->id(),
                    'service_id' => $serviceId,
                ],
                [
                    'started_at' => now(),
                    'ended_at' => null,
                ]
            );
        }

        // Tutup layanan yang tidak dipilih lagi
        EventUserService::where('event_id', $event->id)
            ->where('user_id', auth()->id())
            ->whereNotIn('service_id', $this->serviceIds)
            ->update(['ended_at' => now()]);

        session([
            'active_event_id' => $event->id,
            'active_service_ids' => $this->serviceIds,
        ]);

        Notification::make()
            ->success()
            ->title('Mulai bertugas')
            ->body($event->name . ' • ' . $this->getServiceLabels()->implode(', '))
            ->send();
    }

    public function endDuty(): void
    {
        if (!$this->eventId) {
            return;
        }

        EventUserService::where('event_id', $this->eventId)
            ->where('user_id', auth()->id())
            ->whereNull('ended_at')
            ->update(['ended_at' => now()]);

        session()->forget(['active_event_id', 'active_service_ids']);

        Notification::make()
            ->title('Tugas diakhiri')
            ->body('Sesi event ditutup.')
            ->success()
            ->send();

        $this->eventId = null;
        $this->serviceIds = [];
    }

    public function callNext(int $serviceId): void
    {
        if (!$this->eventId) {
            return;
        }

        $queue = $this->queueService->callNextQueue($this->eventId, auth()->id(), $serviceId);

        if (!$queue) {
            Notification::make()->warning()->title('Tidak ada antrian menunggu')->send();
        }
    }

    public function markServing(int $queueId): void
    {
        $queue = Queue::where('event_id', $this->eventId)->find($queueId);

        if ($queue) {
            $this->queueService->serveQueue($queue, auth()->id());
        }
    }

    public function markDone(int $queueId): void
    {
        $queue = Queue::where('event_id', $this->eventId)->find($queueId);

        if ($queue) {
            $this->queueService->finishQueue($queue);
        }
    }

    public function markCancel(int $queueId): void
    {
        $queue = Queue::where('event_id', $this->eventId)->find($queueId);

        if ($queue) {
            $this->queueService->cancelQueue($queue);
        }
    }

    public function markNoShow(int $queueId): void
    {
        $queue = Queue::where('event_id', $this->eventId)->find($queueId);

        if ($queue) {
            $this->queueService->markNoShow($queue);
        }
    }

    public function getViewData(): array
    {
        $event = $this->eventId ? Event::active()->with('services')->find($this->eventId) : null;

        $serviceIds = $this->serviceIds;

        if (!$serviceIds && $event) {
            $serviceIds = $event->services->pluck('id')->toArray();
        }

        $waitingQueues = collect();
        $activeQueues = collect();
        $logs = collect();
        $serviceStats = collect();
        $serviceLookup = collect();

        if ($event && $serviceIds) {
            $waitingQueues = Queue::where('event_id', $event->id)
                ->whereIn('service_id', $serviceIds)
                ->where('status', Queue::STATUS_WAITING)
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->orderBy('created_at')
                ->get();

            $activeQueues = Queue::where('event_id', $event->id)
                ->whereIn('service_id', $serviceIds)
                ->whereIn('status', [Queue::STATUS_CALLED, Queue::STATUS_SERVING])
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->orderByDesc('updated_at')
                ->get();

            $logs = QueueLog::where('event_id', $event->id)
                ->with(['queue', 'service', 'user'])
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->latest()
                ->limit(10)
                ->get();

            $serviceStats = $this->buildServiceStats($event->id, $serviceIds);
            $serviceLookup = Service::whereIn('id', $serviceIds)->get()->keyBy('id');
        }

        return [
            'events' => Event::active()->orderBy('starts_at')->get(),
            'services' => Service::where('is_active', true)->get(),
            'activeEvent' => $event,
            'waitingQueues' => $waitingQueues,
            'activeQueues' => $activeQueues,
            'logs' => $logs,
            'serviceStats' => $serviceStats,
            'serviceLookup' => $serviceLookup,
        ];
    }

    protected function buildServiceStats(int $eventId, array $serviceIds): Collection
    {
        $rows = Queue::selectRaw('service_id, status, COUNT(*) as total')
            ->where('event_id', $eventId)
            ->whereIn('service_id', $serviceIds)
            ->whereDate('created_at', now()->format('Y-m-d'))
            ->groupBy('service_id', 'status')
            ->get()
            ->groupBy('service_id');

        return collect($serviceIds)->mapWithKeys(function ($serviceId) use ($rows) {
            $byStatus = $rows->get($serviceId, collect())->keyBy('status');

            return [$serviceId => [
                'waiting' => (int)($byStatus->get(Queue::STATUS_WAITING)->total ?? 0),
                'called' => (int)($byStatus->get(Queue::STATUS_CALLED)->total ?? 0),
                'serving' => (int)($byStatus->get(Queue::STATUS_SERVING)->total ?? 0),
                'done' => (int)($byStatus->get(Queue::STATUS_DONE)->total ?? 0),
                'canceled' => (int)($byStatus->get(Queue::STATUS_CANCELED)->total ?? 0),
                'no_show' => (int)($byStatus->get(Queue::STATUS_NO_SHOW)->total ?? 0),
            ]];
        });
    }

    protected function getServiceLabels(): Collection
    {
        return Service::whereIn('id', $this->serviceIds)->pluck('name');
    }
}
