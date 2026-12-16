<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\WhatsappGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $directory = WhatsappGatewayService::buildDirectoryContext();
        $options = [];
        $seenValues = [];

        // Groups first
        $groups = $directory['groups'] ?? [];
        asort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($groups as $jid => $name) {
            if (! is_string($jid) || ! str_ends_with($jid, '@g.us') || trim((string) $name) === '') {
                continue;
            }
            if (isset($seenValues[$jid])) {
                continue;
            }
            $seenValues[$jid] = true;
            $options[] = [
                'value' => $jid,
                'label' => '[Grup] ' . trim((string) $name),
            ];
        }

        // Contacts with valid phone numbers
        $contacts = [];
        foreach (($directory['contacts'] ?? []) as $key => $name) {
            $cleanName = trim((string) $name);
            if ($cleanName === '' || str_contains((string) $key, '@g.us') || str_contains((string) $key, '@lid')) {
                continue;
            }
            $digits = WhatsappGatewayService::normalizePhoneDigits((string) $key);
            if (! $digits || strlen($digits) < 9 || strlen($digits) > 15) {
                continue;
            }
            $val = '+' . $digits;
            if (! isset($contacts[$val])) {
                $contacts[$val] = $cleanName;
            }
        }
        asort($contacts, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($contacts as $phone => $name) {
            if (isset($seenValues[$phone])) {
                continue;
            }
            $seenValues[$phone] = true;
            $options[] = [
                'value' => $phone,
                'label' => $name . ' (' . $phone . ')',
            ];
        }

        return Inertia::render('Admin/Settings', [
            'settings' => AppSetting::branding(),
            'waRecipients' => AppSetting::whatsappRecipients(),
            'waDirectoryOptions' => $options,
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
            'wa_dc_visit_approval_to' => ['nullable', 'string', 'max:1000'],
            'wa_metro_reminder_to' => ['nullable', 'string', 'max:1000'],
            'wa_order_teknisi_tangerang' => ['nullable', 'string', 'max:500'],
            'wa_order_teknisi_kebumen' => ['nullable', 'string', 'max:500'],
            'wa_order_teknisi_karanganyar' => ['nullable', 'string', 'max:500'],
            'wa_order_noc' => ['nullable', 'string', 'max:500'],
            'wa_order_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'brand_name.required' => 'Nama brand wajib diisi.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'favicon.mimes' => 'Favicon harus berformat ICO, PNG, SVG, WEBP, atau JPG.',
            'favicon.max' => 'Ukuran favicon maksimal 1 MB.',
        ]);

        AppSetting::setValue('brand_name', trim($data['brand_name']));
        AppSetting::setValue('brand_subtitle', trim((string) ($data['brand_subtitle'] ?? '')));

        foreach ([
            'wa_dc_visit_approval_to',
            'wa_metro_reminder_to',
            'wa_order_teknisi_tangerang',
            'wa_order_teknisi_kebumen',
            'wa_order_teknisi_karanganyar',
            'wa_order_noc',
            'wa_order_admin',
        ] as $waKey) {
            if (array_key_exists($waKey, $data)) {
                AppSetting::setValue($waKey, trim((string) ($data[$waKey] ?? '')) ?: null);
            }
        }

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

        return back()->with('success', 'Pengaturan aplikasi & nomor tujuan WhatsApp berhasil disimpan.');
    }
}
