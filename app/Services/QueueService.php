<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Queue;
use App\Models\QueueLog;
use App\Models\Service;

class QueueService
{

    public function addQueue(int $eventId, int $serviceId): Queue
    {
        $event = Event::active()->findOrFail($eventId);

        $service = Service::findOrFail($serviceId);

        $number = $this->generateNumber($event->id, $service->id);

        $queue = Queue::create([
            'event_id' => $event->id,
            'service_id' => $service->id,
            'number' => $number,
            'status' => Queue::STATUS_WAITING,
        ]);

        $this->logAction($queue, 'created', 'Nomor dibuat via kiosk');

        return $queue;
    }

    public function generateNumber(int $eventId, int $serviceId): string
    {
        $service = Service::findOrFail($serviceId);

        $lastQueue = Queue::where('event_id', $eventId)
            ->where('service_id', $serviceId)
            ->whereDate('created_at', now()->format('Y-m-d'))
            ->orderByDesc('id')
            ->first();

        $lastQueueNumber = $lastQueue ? intval(
            substr($lastQueue->number, strlen($service->prefix))
        ) : 0;

        $maximumNumber = pow(10, $service->padding) - 1;

        $isMaximumNumber = $lastQueueNumber === $maximumNumber;

        if ($lastQueue && !$isMaximumNumber) {
            $newQueueNumber = $lastQueueNumber + 1;
        } else {
            $newQueueNumber = 1;
        }

        return $service->prefix . str_pad($newQueueNumber, $service->padding, "0", STR_PAD_LEFT);
    }

    public function callNextQueue(int $eventId, int $userId, int $serviceId): ?Queue
    {
        $event = Event::findOrFail($eventId);

        if ($event->assigned_user_id && $event->assigned_user_id !== $userId) {
            return null;
        }

        $nextQueue = Queue::where('event_id', $eventId)
            ->where('service_id', $serviceId)
            ->where('status', Queue::STATUS_WAITING)
            ->whereDate('created_at', now()->format('Y-m-d'))
            ->orderBy('id')
            ->first();

        if ($nextQueue) {
            $nextQueue->update([
                'user_id' => $userId,
                'status' => Queue::STATUS_CALLED,
                'called_at' => now(),
            ]);

            $this->logAction($nextQueue, Queue::STATUS_CALLED, 'Dipanggil dari dashboard petugas');
        }

        return $nextQueue;
    }
    
    public function serveQueue(Queue $queue, int $userId): void
    {
        if (!in_array($queue->status, [Queue::STATUS_CALLED, Queue::STATUS_WAITING])) {
            return;
        }

        $queue->update([
            'user_id' => $queue->user_id ?? $userId,
            'status' => Queue::STATUS_SERVING,
            'serving_at' => now(),
        ]);

        $this->logAction($queue, Queue::STATUS_SERVING, 'Mulai dilayani');
    }

    public function finishQueue(Queue $queue): void
    {
        if ($queue->status !== Queue::STATUS_SERVING) {
            return;
        }

        $queue->update([
            'status' => Queue::STATUS_DONE,
            'finished_at' => now(),
        ]);

        $this->logAction($queue, Queue::STATUS_DONE, 'Layanan selesai');
    }

    public function cancelQueue(Queue $queue, ?string $note = null): void
    {
        $queue->update([
            'status' => Queue::STATUS_CANCELED,
            'canceled_at' => now(),
        ]);

        $this->logAction($queue, Queue::STATUS_CANCELED, $note ?? 'Dibatalkan');
    }

    public function markNoShow(Queue $queue, ?string $note = null): void
    {
        $queue->update([
            'status' => Queue::STATUS_NO_SHOW,
            'no_show_at' => now(),
        ]);

        $this->logAction($queue, Queue::STATUS_NO_SHOW, $note ?? 'Tidak hadir');
    }

    protected function logAction(Queue $queue, string $action, ?string $note = null): void
    {
        QueueLog::create([
            'queue_id' => $queue->id,
            'event_id' => $queue->event_id,
            'service_id' => $queue->service_id,
            'user_id' => $queue->user_id,
            'action' => $action,
            'note' => $note,
        ]);
    }
}
