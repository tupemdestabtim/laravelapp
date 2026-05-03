<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Models\WajibPajak;
use App\Models\User;
use App\Notifications\NewTransactionNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class TransaksiController extends Controller
{
    public function sync(Request $request)
    {
        $request->validate([
            'transactions' => 'required|array',
            'transactions.*.id_client' => 'required|uuid',
            'transactions.*.wajib_pajak_id_client' => 'required|uuid',
            'transactions.*.nominal_bayar' => 'required|numeric',
            'transactions.*.metode_pembayaran' => 'required|string',
            'transactions.*.latitude' => 'required|numeric',
            'transactions.*.longitude' => 'required|numeric',
            'transactions.*.created_at' => 'required|date_format:Y-m-d H:i:s',    
            // File dalam format base64
            'transactions.*.foto_bukti_base64' => 'required|string',
            'transactions.*.tanda_tangan_wp_base64' => 'required|string',
            'transactions.*.tanda_tangan_kadus_base64' => 'required|string',      
            'transactions.*.bukti_transfer_base64' => 'nullable|string',
        ]);

        $user = $request->user();
        $syncedIds = [];
        $errors = [];

        foreach ($request->transactions as $item) {
            try {
                // Idempotency check: jika id_client sudah ada, lewati atau update status
                $existing = Transaksi::where('id_client', $item['id_client'])->first();
                if ($existing) {
                    $syncedIds[] = $item['id_client'];
                    continue;
                }

                $wp = WajibPajak::where('id_client', $item['wajib_pajak_id_client'])->first();
                if (!$wp) {
                    $errors[] = [
                        'id_client' => $item['id_client'],
                        'error' => "Wajib Pajak with id_client {$item['wajib_pajak_id_client']} not found."
                    ];
                    continue;
                }

                // P0-3 Fix: Enforce scoping by dusun_id for non-admins
                if ($user->role !== 'admin' && $wp->dusun_id !== $user->dusun_id) {
                    $errors[] = [
                        'id_client' => $item['id_client'],
                        'error' => "Unauthorized to sync transaction for this Wajib Pajak."
                    ];
                    continue;
                }

                // Decode dan simpan file
                $fotoPath = $this->saveBase64Image($item['foto_bukti_base64'], 'bukti');
                $ttdWPPath = $this->saveBase64Image($item['tanda_tangan_wp_base64'], 'ttd');
                $ttdKadusPath = $this->saveBase64Image($item['tanda_tangan_kadus_base64'], 'ttd');

                $buktiTransferPath = null;
                if (!empty($item['bukti_transfer_base64'])) {
                    $buktiTransferPath = $this->saveBase64Image($item['bukti_transfer_base64'], 'transfer');
                }

                $isKurangBayar = $item['nominal_bayar'] < $wp->total;

                $transaksi = Transaksi::create([
                    'id_client'          => $item['id_client'],
                    'wajib_pajak_id'     => $wp->id,
                    'user_id'            => $user->id,
                    'nominal_bayar'      => $item['nominal_bayar'],
                    'is_kurang_bayar'    => $isKurangBayar,
                    'metode_pembayaran'  => $item['metode_pembayaran'],
                    'foto_bukti'         => $fotoPath,
                    'bukti_transfer'     => $buktiTransferPath,
                    'tanda_tangan_wp'    => $ttdWPPath,
                    'tanda_tangan_kadus' => $ttdKadusPath,
                    'latitude'           => $item['latitude'],
                    'longitude'          => $item['longitude'],
                    'status'             => 'proses',
                    'status_setoran'     => 'di_kadus',
                    'created_at'         => $item['created_at'],
                ]);

                // Notify Admins
                $admins = User::where('role', 'admin')->get();
                Notification::send($admins, new NewTransactionNotification($transaksi));

                $syncedIds[] = $item['id_client'];

            } catch (\Exception $e) {
                $errors[] = [
                    'id_client' => $item['id_client'],
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'synced_ids' => $syncedIds,
            'errors' => $errors
        ]);
    }
    private function saveBase64Image($base64String, $folder)
    {
        // Hilangkan header data:image/png;base64, jika ada
        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $match)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
        }

        $decodedBytes = base64_decode($base64String, true);

        if ($decodedBytes === false) {
            throw new \Exception('Invalid Base64 encoding.');
        }

        // Limit size to ~5MB
        if (strlen($decodedBytes) > 5 * 1024 * 1024) {
            throw new \Exception('Image size exceeds 5MB limit.');
        }

        // Strict mime validation via Magic Bytes
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($decodedBytes);

        $allowedMimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!array_key_exists($mimeType, $allowedMimeTypes)) {
            throw new \Exception("Invalid image type ($mimeType). Only JPEG, PNG, and WebP are allowed.");
        }

        $extension = $allowedMimeTypes[$mimeType];
        $fileName = \Illuminate\Support\Str::uuid() . '.' . $extension;
        $path = $folder . '/' . $fileName;

        Storage::disk('local')->put($path, $decodedBytes);

        return $path;
    }

    public function index(Request $request)
    {
        return response()->json($request->user()->transaksi()->with('wajibPajak')->latest()->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'wajib_pajak_id'     => 'required|exists:wajib_pajak,id',
            'nominal_bayar'      => 'required|numeric',
            'metode_pembayaran'  => 'required|string',
            'foto_bukti'         => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
            'bukti_transfer'     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'tanda_tangan_wp'    => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'tanda_tangan_kadus' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'latitude'           => 'required|numeric',
            'longitude'          => 'required|numeric',
        ]);

        $user = $request->user();
        $query = WajibPajak::query();

        // P0-2 Fix: Enforce scoping by dusun_id for non-admins
        if ($user->role !== 'admin') {
            $query->where('dusun_id', $user->dusun_id);
        }

        $wp = $query->findOrFail($request->wajib_pajak_id);

        // P2-2 Fix: Prevent duplicate transactions
        $existingTrx = Transaksi::where('wajib_pajak_id', $wp->id)
            ->whereIn('status', ['proses', 'lunas'])
            ->first();
        
        if ($existingTrx) {
            return response()->json([
                'message' => 'Sudah ada transaksi aktif atau lunas untuk Wajib Pajak ini.',
                'status' => $existingTrx->status
            ], 422);
        }

        // Cek apakah kurang bayar
        $isKurangBayar = $request->nominal_bayar < $wp->total;

        // Simpan File
        $fotoPath   = $request->file('foto_bukti')->store('bukti', 'local');
        $ttdWPPath  = $request->file('tanda_tangan_wp')->store('ttd', 'local');
        $ttdKadusPath = $request->file('tanda_tangan_kadus')->store('ttd', 'local');

        $buktiTransferPath = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiTransferPath = $request->file('bukti_transfer')->store('transfer', 'local');
        }

        $transaksi = Transaksi::create([
            'wajib_pajak_id'     => $request->wajib_pajak_id,
            'user_id'            => $request->user()->id,
            'nominal_bayar'      => $request->nominal_bayar,
            'is_kurang_bayar'    => $isKurangBayar,
            'metode_pembayaran'  => $request->metode_pembayaran,
            'foto_bukti'         => $fotoPath,
            'bukti_transfer'     => $buktiTransferPath,
            'tanda_tangan_wp'    => $ttdWPPath,
            'tanda_tangan_kadus' => $ttdKadusPath,
            'latitude'           => $request->latitude,
            'longitude'          => $request->longitude,
            'status'             => 'proses',
            'status_setoran'     => 'di_kadus',
        ]);

        // Notify Admins
        $admins = User::where('role', 'admin')->get();
        Notification::send($admins, new NewTransactionNotification($transaksi));

        return response()->json($transaksi->load('wajibPajak'));
    }

    public function myTransactions(Request $request)
    {
        $status = $request->query('status');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = $request->user()->transaksi()
            ->with(['wajibPajak', 'wajibPajak.dusun']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        $transactions = $query->latest()->get();

        $data = $transactions->map(function ($trx) {
            return [
                'id' => $trx->id,
                'nomor_dokumen' => $trx->nomor_dokumen,
                'nominal_bayar' => $trx->nominal_bayar,
                'status' => $trx->status,
                'catatan_verifikasi' => $trx->catatan_verifikasi,
                'created_at' => $trx->created_at ? $trx->created_at->format('Y-m-d H:i:s') : null,
                'verified_at' => $trx->verified_at ? $trx->verified_at->format('Y-m-d H:i:s') : null,
                'wajib_pajak' => [
                    'nama' => $trx->wajibPajak->nama,
                    'nop' => $trx->wajibPajak->nop,
                    'dusun' => $trx->wajibPajak->dusun->nama_dusun ?? '-',
                ]
            ];
        });

        return response()->json($data);
    }

    public function performance(Request $request)
    {
        $user = $request->user();
        $range = $request->query('range', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if ($range !== 'all' || ($startDate && $endDate)) {
            $dates = $this->getDateRange($range, $startDate, $endDate);
            $startDate = $dates['start'];
            $endDate = $dates['end'];
        }

        $myDusunId = $user->dusun_id;
        
        $targetQuery = WajibPajak::where('dusun_id', $myDusunId);
        $realisasiQuery = Transaksi::where('user_id', $user->id)->where('status', 'lunas')
            ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id');

        if ($startDate && $endDate) {
            $realisasiQuery->whereBetween('transaksi.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        $target = $targetQuery->sum('wajib_pajak.total');
        $realisasi = $realisasiQuery->sum('wajib_pajak.total');

        $wp_lunas = Transaksi::where('user_id', $user->id)
            ->where('status', 'lunas')
            ->when($startDate && $endDate, function($q) use ($startDate, $endDate) {
                return $q->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            })
            ->count();

        $stats = [
            'target' => (double) $target,
            'realisasi' => (double) $realisasi,
            'persentase' => $target > 0 ? round(($realisasi / $target) * 100, 1) : 0,
            'wp_total' => $targetQuery->count(),
            'wp_lunas' => $wp_lunas,
            'wp_proses' => Transaksi::where('user_id', $user->id)
                ->where('status', 'proses')
                ->when($startDate && $endDate, function($q) use ($startDate, $endDate) {
                    return $q->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                })
                ->count(),
            'range' => $range,
            'start_date' => $startDate,
            'end_date' => $endDate
        ];

        return response()->json($stats);
    }

    private function getDateRange($range, $start = null, $end = null)
    {
        $now = now();
        switch ($range) {
            case 'today':
                return ['start' => $now->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '3days':
                return ['start' => $now->copy()->subDays(2)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '7days':
                return ['start' => $now->copy()->subDays(6)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '30days':
                return ['start' => $now->copy()->subDays(29)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case 'year':
                return ['start' => $now->copy()->startOfYear()->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case 'custom':
                return ['start' => $start, 'end' => $end];
            default:
                return ['start' => null, 'end' => null];
        }
    }

    /**
     * Generate dan stream PDF kwitansi untuk transaksi tertentu.
     * Hanya user pemilik transaksi yang boleh akses.
     */
    public function kwitansi(Request $request, $id)
    {
        $transaksi = Transaksi::with(['wajibPajak', 'user'])->findOrFail($id);

        // Pastikan hanya user pemilik atau admin yang bisa akses
        if ($transaksi->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Ambil Pengaturan
        $settings = \App\Models\Setting::where('group', 'mobile')->pluck('value', 'key');
        $namaDesa = $settings['nama_desa'] ?? 'PEMERINTAH DESA';
        $logoBase64 = null;

        if (isset($settings['app_logo'])) {
            $logoBase64 = $this->imageToBase64($settings['app_logo']);
        }

        // Konversi gambar ke base64 agar bisa embed di PDF DomPDF
        // Gunakan forceWhiteBackground = true untuk TTD agar tidak muncul kotak hitam (transparansi PNG)
        $ttdWpBase64    = $this->imageToBase64($transaksi->tanda_tangan_wp, true);
        $ttdKadusBase64 = $this->imageToBase64($transaksi->tanda_tangan_kadus, true);
        $fotoBuktiBase64 = $this->imageToBase64($transaksi->foto_bukti);

        // Generate QR Code lokal secara instan (tanpa koneksi internet external API)
        $verifyUrl = url('/kwitansi/verify/' . $transaksi->nomor_dokumen);
        $qrImage = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(1)->generate($verifyUrl);
        $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrImage);

        $pdf = Pdf::loadView('pdf.kwitansi', [
            'transaksi'       => $transaksi,
            'wp'              => $transaksi->wajibPajak,
            'petugas'         => $transaksi->user,
            'ttdWpBase64'     => $ttdWpBase64,
            'ttdKadusBase64'  => $ttdKadusBase64,
            'verifyUrl'       => $verifyUrl,
            'qrBase64'        => $qrBase64,
            'tahun'           => date('Y', strtotime($transaksi->created_at)),
            'namaDesa'        => $namaDesa,
            'logoBase64'      => $logoBase64,
        ]);

        $pdf->setPaper('A5', 'portrait');

        $filename = 'kwitansi-' . $transaksi->nomor_dokumen . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Konversi file dari storage public ke base64 string untuk embed di PDF.
     * Jika forceWhiteBackground true, transparansi akan diubah jadi putih (mencegah kotak hitam di DomPDF).
     */
    private function imageToBase64(?string $path, bool $forceWhiteBackground = false): ?string
    {
        if (!$path) return null;
        $fullPath = Storage::disk('local')->path($path);
        if (!file_exists($fullPath)) return null;

        $type = pathinfo($fullPath, PATHINFO_EXTENSION);
        $mime = 'image/' . (strtolower($type) === 'jpg' ? 'jpeg' : strtolower($type));

        if ($forceWhiteBackground) {
            // Gunakan GD untuk mengganti transparansi dengan putih
            try {
                $image = null;
                if (strtolower($type) === 'png') {
                    $image = imagecreatefrompng($fullPath);
                } elseif (strtolower($type) === 'jpg' || strtolower($type) === 'jpeg') {
                    $image = imagecreatefromjpeg($fullPath);
                } elseif (strtolower($type) === 'webp') {
                    $image = imagecreatefromwebp($fullPath);
                }

                if ($image) {
                    $width = imagesx($image);
                    $height = imagesy($image);
                    $outputImage = imagecreatetruecolor($width, $height);
                    $white = imagecolorallocate($outputImage, 255, 255, 255);
                    imagefill($outputImage, 0, 0, $white);
                    imagecopy($outputImage, $image, 0, 0, 0, 0, $width, $height);

                    ob_start();
                    imagejpeg($outputImage, null, 90);
                    $data = base64_encode(ob_get_clean());
                    imagedestroy($image);
                    imagedestroy($outputImage);
                    return "data:image/jpeg;base64,{$data}";
                }
            } catch (\Exception $e) {
                // Fallback ke normal jika GD gagal
            }
        }

        $data = base64_encode(file_get_contents($fullPath));
        return "data:{$mime};base64,{$data}";
    }
}
