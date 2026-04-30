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
            'app_logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'nama_desa' => 'required|string|max:255',
            'app_version_code' => 'required|integer|min:1',
            'app_force_update' => 'required|boolean',
            'app_download_url' => 'nullable|url',
        ]);

        $data = $request->only(['nama_desa', 'app_version_code', 'app_force_update', 'app_download_url']);

        if ($request->hasFile('app_logo')) {
            $oldLogo = Setting::getValue('app_logo');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
            $data['app_logo'] = $request->file('app_logo')->store('settings', 'public');
        }

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'mobile']);
        }

        return back()->with('success', 'Pengaturan mobile berhasil diperbarui.');
    }
}
