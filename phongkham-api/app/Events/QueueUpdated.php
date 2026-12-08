<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QueueUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $maBacSi;
    public string $ngay;
    public ?int $soThuTuDangKham;
    public int $maLichKham;

    public function __construct(int $maBacSi, object $appointment)
    {
        $this->maBacSi = $maBacSi;
        $this->ngay = now()->toDateString();
        $this->soThuTuDangKham = isset($appointment->SoThuTu) ? (int) $appointment->SoThuTu : null;
        $this->maLichKham = (int) $appointment->MaLichKham;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("waiting-room.{$this->maBacSi}.{$this->ngay}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'queue.updated';
    }
}
