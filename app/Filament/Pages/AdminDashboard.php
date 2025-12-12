<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Models\EventUserService;
use App\Models\Queue;
use App\Models\Service;
use App\Models\User;
use Filament\Pages\Page;

class AdminDashboard extends Page
{
    protected static string $view = 'filament.pages.admin-dashboard';

    protected static ?string $navigationLabel = 'Dashboard Admin';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Admin';

    public static function canAccess(): bool
    {
        return auth()->user()->role === 'admin';
    }

    public function getViewData(): array
    {
        $todayQueues = Queue::whereDate('created_at', now()->format('Y-m-d'));

        $stats = [
            'total' => (clone $todayQueues)->count(),
            'waiting' => (clone $todayQueues)->where('status', Queue::STATUS_WAITING)->count(),
            'called' => (clone $todayQueues)->where('status', Queue::STATUS_CALLED)->count(),
            'serving' => (clone $todayQueues)->where('status', Queue::STATUS_SERVING)->count(),
            'done' => (clone $todayQueues)->where('status', Queue::STATUS_DONE)->count(),
            'canceled' => (clone $todayQueues)->where('status', Queue::STATUS_CANCELED)->count(),
            'no_show' => (clone $todayQueues)->where('status', Queue::STATUS_NO_SHOW)->count(),
        ];

        return [
            'activeEvents' => Event::active()->with('assignedUser')->get(),
            'serviceCount' => Service::count(),
            'petugasCount' => User::where('role', 'petugas')->count(),
            'activePetugas' => EventUserService::whereNull('ended_at')->with(['event', 'user', 'service'])->get(),
            'stats' => $stats,
            'queuePerService' => $this->queuePerService(),
        ];
    }

    protected function queuePerService()
    {
        return Queue::selectRaw('service_id, 
            COUNT(*) as total, 
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as waiting, 
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as serving, 
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as done', [
                Queue::STATUS_WAITING,
                Queue::STATUS_SERVING,
                Queue::STATUS_DONE,
            ])
            ->with('service')
            ->whereDate('created_at', now()->format('Y-m-d'))
            ->groupBy('service_id')
            ->get();
    }
}
