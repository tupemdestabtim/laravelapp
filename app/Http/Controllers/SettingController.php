<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function mobile()
    {
        $settings = Setting::where('group', 'mobile')->pluck('value', 'key');
        return view('admin.settings.mobile', compact('settings'));
    }

    public function updateMobile(Request $request)
    {
        // ... (existing updateMobile code)
    }

    public function apiIndex()
    {
        $settings = Setting::where('group', 'mobile')->pluck('value', 'key');
        
        return response()->json([
            'nama_desa' => $settings['nama_desa'] ?? 'Pemerintah Desa',
            'app_logo_url' => isset($settings['app_logo']) ? asset('storage/' . $settings['app_logo']) : null,
            'version_code' => (int)($settings['app_version_code'] ?? 1),
            'force_update' => (bool)($settings['app_force_update'] ?? false),
            'download_url' => $settings['app_download_url'] ?? null,
        ]);
    }
}
