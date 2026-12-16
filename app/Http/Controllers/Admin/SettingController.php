<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => AppSetting::branding(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:80'],
            'brand_subtitle' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg,webp,jpg,jpeg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ], [
            'brand_name.required' => 'Nama brand wajib diisi.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'favicon.mimes' => 'Favicon harus berformat ICO, PNG, SVG, WEBP, atau JPG.',
            'favicon.max' => 'Ukuran favicon maksimal 1 MB.',
        ]);

        AppSetting::setValue('brand_name', trim($data['brand_name']));
        AppSetting::setValue('brand_subtitle', trim((string) ($data['brand_subtitle'] ?? '')));

        $current = AppSetting::branding();

        // Handle Logo
        if (! empty($data['remove_logo'])) {
            if (! empty($current['logo_path']) && Storage::disk('public')->exists($current['logo_path'])) {
                Storage::disk('public')->delete($current['logo_path']);
            }
            AppSetting::setValue('logo_path', null);
        } elseif ($request->hasFile('logo')) {
            if (! empty($current['logo_path']) && Storage::disk('public')->exists($current['logo_path'])) {
                Storage::disk('public')->delete($current['logo_path']);
            }
            $path = $request->file('logo')->store('branding', 'public');
            AppSetting::setValue('logo_path', $path);
        }

        // Handle Favicon
        if (! empty($data['remove_favicon'])) {
            if (! empty($current['favicon_path']) && Storage::disk('public')->exists($current['favicon_path'])) {
                Storage::disk('public')->delete($current['favicon_path']);
            }
            AppSetting::setValue('favicon_path', null);
        } elseif ($request->hasFile('favicon')) {
            if (! empty($current['favicon_path']) && Storage::disk('public')->exists($current['favicon_path'])) {
                Storage::disk('public')->delete($current['favicon_path']);
            }
            $path = $request->file('favicon')->store('branding', 'public');
            AppSetting::setValue('favicon_path', $path);
        }

        return back()->with('success', 'Pengaturan brand, logo, dan favicon berhasil disimpan.');
    }
}
