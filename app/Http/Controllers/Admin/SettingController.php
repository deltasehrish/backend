<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display the site and support settings edit screen.
     */
    public function index(): View
    {
        $whatsappNumber = Setting::get('whatsapp_number', (string) env('WHATSAPP_NUMBER', ''));
        $cleanNumber = preg_replace('/[^\d]/', '', (string) $whatsappNumber);

        return view('settings.index', [
            'whatsappNumber' => $whatsappNumber,
            'cleanNumber' => $cleanNumber,
            'whatsappUrl' => $cleanNumber !== '' ? 'https://wa.me/'.$cleanNumber : '',
        ]);
    }

    /**
     * Update the site settings.
     */
    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $whatsappNumber = trim((string) ($validated['whatsapp_number'] ?? ''));

        Setting::set(
            'whatsapp_number',
            $whatsappNumber,
            'Support and project redirect WhatsApp contact number'
        );

        return redirect()
            ->route('settings.index')
            ->with('status', 'Site settings updated successfully.');
    }
}
