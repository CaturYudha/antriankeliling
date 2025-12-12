<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Models\Queue;
use App\Models\QueueLog;
use App\Models\Setting;
use Filament\Pages\Page;

class DashboardKiosk extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static string $view = 'filament.pages.dashboard-kiosk';

    protected static string $layout = 'filament.layouts.base-kiosk';

    protected static ?string $navigationLabel = 'Kiosk Ruang Tunggu';

    protected static ?string $navigationGroup = 'Display Kiosk';

    public ?int $eventId = null;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'petugas']);
    }

    public function mount(): void
    {
        $this->eventId = Event::active()->orderBy('starts_at')->first()?->id;
    }

    public function updatedEventId(): void
    {
        // trigger refresh
    }

    public function getViewData(): array
    {
        $events = Event::active()->orderBy('starts_at')->get();
        $event = null;

        if ($this->eventId) {
            $event = Event::active()->with('services')->find($this->eventId);
        } elseif ($events->isNotEmpty()) {
            $event = $events->first();
            $this->eventId = $event->id;
        }

        $serviceCards = collect();
        $recentCalls = collect();

        if ($event) {
            $serviceCards = $event->services->map(function ($service) use ($event) {
                return [
                    'service' => $service,
                    'current' => Queue::where('event_id', $event->id)
                        ->where('service_id', $service->id)
                        ->whereIn('status', [Queue::STATUS_CALLED, Queue::STATUS_SERVING])
                        ->whereDate('created_at', now()->format('Y-m-d'))
                        ->latest('called_at')
                        ->first(),
                    'lastFinished' => Queue::where('event_id', $event->id)
                        ->where('service_id', $service->id)
                        ->where('status', Queue::STATUS_DONE)
                        ->whereDate('created_at', now()->format('Y-m-d'))
                        ->latest('finished_at')
                        ->first(),
                    'waiting' => Queue::where('event_id', $event->id)
                        ->where('service_id', $service->id)
                        ->where('status', Queue::STATUS_WAITING)
                        ->whereDate('created_at', now()->format('Y-m-d'))
                        ->orderBy('created_at')
                        ->limit(5)
                        ->get(),
                ];
            });

            $recentCalls = QueueLog::where('event_id', $event->id)
                ->with(['queue', 'service', 'user'])
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->latest()
                ->limit(10)
                ->get();
        }

        return [
            'events' => $events,
            'activeEvent' => $event,
            'serviceCards' => $serviceCards,
            'recentCalls' => $recentCalls,
            'setting' => Setting::first(),
        ];
    }
}
