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
        $request->validate([
            'nama_desa' => 'required|string|max:255',
            'app_version_code' => 'required|integer',
            'app_force_update' => 'required|boolean',
            'app_download_url' => 'nullable|url',
            'app_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->only([
            'nama_desa',
            'app_version_code',
            'app_force_update',
            'app_download_url'
        ]);

        if ($request->hasFile('app_logo')) {
            $oldLogo = Setting::where('key', 'app_logo')->first();
            if ($oldLogo && $oldLogo->value) {
                Storage::disk('public')->delete($oldLogo->value);
            }
            $path = $request->file('app_logo')->store('settings', 'public');
            $data['app_logo'] = $path;
        }

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'group' => 'mobile'],
                ['value' => $value]
            );
        }

        return redirect()->back()->with('success', 'Pengaturan mobile berhasil diperbarui!');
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
