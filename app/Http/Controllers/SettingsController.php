<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * Menampilkan halaman pengaturan sistem.
     */
    public function index()
    {
        $settings = Setting::all()
            ->pluck('value', 'key')
            ->toArray();

        return view('settings.index', compact('settings'));
    }

    /**
     * Menyimpan pengaturan sistem.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:1000'],
            'company_website' => ['nullable', 'url', 'max:255'],
            'app_description' => ['nullable', 'string', 'max:500'],
        ], [
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'company_email.email' => 'Format email perusahaan tidak valid.',
            'company_website.url' => 'Format website tidak valid.',
        ]);

        $oldValues = Setting::whereIn('key', array_keys($validated))
            ->pluck('value', 'key')
            ->toArray();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $group = in_array($key, ['app_name', 'app_description'])
                    ? 'general'
                    : 'company';

                Setting::setValue($key, $value, $group);
            }
        });

        $newValues = $validated;

        app(AuditLogService::class)->updated(
            'Pengaturan Sistem',
            'Pengaturan sistem berhasil diperbarui.',
            $oldValues,
            $newValues
        );

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
