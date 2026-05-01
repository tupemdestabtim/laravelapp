<?php

namespace App\Notifications;

use App\Models\Transaksi;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TransactionStatusNotification extends Notification
{
    use Queueable;

    protected $transaksi;
    protected $status;

    public function __construct(Transaksi $transaksi, $status)
    {
        $this->transaksi = $transaksi->load('wajibPajak');
        $this->status = $status;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        $statusText = $this->status === 'lunas' ? 'Diterima/Lunas' : 'Ditolak';
        return [
            'transaksi_id' => $this->transaksi->id,
            'nomor_dokumen' => $this->transaksi->nomor_dokumen,
            'nama_wp' => $this->transaksi->wajibPajak->nama,
            'status' => $this->status,
            'title' => 'Update Status Transaksi',
            'message' => "Transaksi {$this->transaksi->nomor_dokumen} ({$this->transaksi->wajibPajak->nama}) telah {$statusText}.",
            'type' => 'outgoing'
        ];
    }
}
