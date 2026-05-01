<?php

namespace App\Notifications;

use App\Models\Transaksi;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewTransactionNotification extends Notification
{
    use Queueable;

    protected $transaksi;

    public function __construct(Transaksi $transaksi)
    {
        $this->transaksi = $transaksi->load('wajibPajak', 'user');
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'transaksi_id' => $this->transaksi->id,
            'nomor_dokumen' => $this->transaksi->nomor_dokumen,
            'nama_wp' => $this->transaksi->wajibPajak->nama,
            'nominal' => $this->transaksi->nominal_bayar,
            'kadus_name' => $this->transaksi->user->name,
            'title' => 'Transaksi Baru Masuk',
            'message' => "{$this->transaksi->user->name} telah mencatat penagihan baru untuk {$this->transaksi->wajibPajak->nama}.",
            'type' => 'incoming'
        ];
    }
}
