<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Models\Setting;
use App\Models\Service;
use App\Services\QueueService;
use App\Services\ThermalPrinterService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class QueueKiosk extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-printer';

    protected static string $view = 'filament.pages.queue-kiosk';

    protected static string $layout = 'filament.layouts.base-kiosk';

    protected static ?string $navigationLabel = 'Kiosk Cetak Antrian';

    protected static ?string $navigationGroup = 'Display Kiosk';

    public ?int $eventId = null;

    protected ThermalPrinterService $thermalPrinterService;

    protected QueueService $queueService;

    public function __construct()
    {
        $this->thermalPrinterService = app(ThermalPrinterService::class);

        $this->queueService = app(QueueService::class);
    }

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

        $services = ($event && $event->services->count() > 0)
            ? $event->services
            : Service::where('is_active', true)->get();

        return [
            'events' => $events,
            'activeEvent' => $event,
            'services' => $services,
        ];
    }

    public function print($serviceId)
    {
        if (!$this->eventId) {
            Notification::make()->danger()->title('Pilih event terlebih dahulu')->send();
            return;
        }

        $setting = Setting::first();
        $event = Event::active()->find($this->eventId);
        $settingName = $setting->name ?? 'Antrian';
        $settingAddress = $setting->address ?? '';
        $settingPhone = $setting->phone ?? '';

        $newQueue = $this->queueService->addQueue($this->eventId, $serviceId);

        $text = $this->thermalPrinterService->createText([
            ['text' => $settingName, 'align' => 'center', 'style' => 'double-h'],
            ['text' => $settingAddress, 'align' => 'center'],
            ['text' => '-----------------', 'align' => 'center'],
            ['text' => $event?->name ?? 'Event', 'align' => 'center'],
            ['text' => 'NOMOR ANTRIAN', 'align' => 'center'],
            ['text' => ''],
            ['text' => $newQueue->number, 'align' => 'center', 'style' => 'double-all'],
            ['text' => ''],
            ['type' => 'qrcode', 'data' => route('queue.status', ['id' => generate_id($newQueue->id)]), 'size' => 5, 'align' => 'center'],
            ['text' => '-----------------', 'align' => 'center'],
            ['text' => 'Scan QR Code di atas', 'align' => 'center'],
            ['text' => 'untuk melihat status antrian', 'align' => 'center'],
            ['text' => '-----------------', 'align' => 'center'],
            ['text' => 'CS:'.$settingPhone, 'align' => 'center']
        ]);

        $this->dispatch("print-start", $text);

        Notification::make()->success()->title("Nomor {$newQueue->number} dicetak")->send();
    }
}
