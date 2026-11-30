<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ServicePageController;
use App\Models\AdminAudit;
use App\Models\SiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SettingsController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->old(), ['siteName', 'supportEmail', 'supportPhone', 'whatsappNumber', 'whatsappUrl', 'loginDisabled', 'registrationDisabled']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSave(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['siteName', 'supportEmail', 'supportPhone', 'whatsappNumber', 'whatsappUrl']);
        $this->readCheckboxes($request->all(), ['loginDisabled', 'registrationDisabled']);
        $this->save();

        return $this->finish($request, 'admin.settings', []);
    }

    public string $siteName = '';

    public string $supportEmail = '';

    public string $supportPhone = '';

    public string $whatsappNumber = '';

    public string $whatsappUrl = '';

    public bool $loginDisabled = false;

    public bool $registrationDisabled = false;

    private function initialize(): void
    {
        $settings = SiteSetting::query()->pluck('value', 'key');
        $this->siteName = $settings->get('site_name') ?: config('app.name');
        $this->supportEmail = $settings->get('support_email') ?? '';
        $this->supportPhone = $settings->get('support_phone') ?? '';
        $this->whatsappNumber = $settings->get('whatsapp_number') ?? '';
        $this->whatsappUrl = $settings->get('whatsapp_url') ?? '';
        $this->loginDisabled = $settings->get('login_disabled') === '1';
        $this->registrationDisabled = $settings->get('registration_disabled') === '1';
    }

    private function save(): void
    {
        Gate::authorize('settings.edit');
        $this->siteName = trim($this->siteName);
        $this->supportEmail = trim($this->supportEmail);
        $this->supportPhone = trim($this->supportPhone);
        $this->whatsappNumber = trim($this->whatsappNumber);
        $this->whatsappUrl = trim($this->whatsappUrl);
        $this->validate([
            'siteName' => ['required', 'string', 'max:100'],
            'supportEmail' => ['nullable', 'email', 'max:255'],
            'supportPhone' => ['nullable', 'string', 'max:30', 'regex:/\A[+0-9 ()-]+\z/'],
            'whatsappUrl' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'whatsappNumber' => ['nullable', 'string', 'max:25', 'regex:/\A\+?[0-9]{7,15}\z/'],
            'loginDisabled' => ['boolean'],
            'registrationDisabled' => ['boolean'],
        ]);

        DB::transaction(function (): void {
            $settings = [
                'site_name' => $this->siteName, 'support_email' => $this->supportEmail,
                'support_phone' => $this->supportPhone, 'whatsapp_number' => $this->whatsappNumber,
                'whatsapp_url' => $this->whatsappUrl,
                'login_disabled' => $this->loginDisabled ? '1' : '0',
                'registration_disabled' => $this->registrationDisabled ? '1' : '0',
            ];

            foreach ($settings as $key => $value) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
            }

            AdminAudit::create(['actor_id' => Auth::id(), 'event' => 'settings.updated', 'details' => ['keys' => array_keys($settings)]]);
        });

        config(['app.name' => $this->siteName, 'services.whatsapp.number' => $this->whatsappNumber, 'services.whatsapp.url' => $this->whatsappUrl]);
        session()->flash('status', 'Site settings saved.');
    }

    protected function render(): View
    {
        return view('portal.admin.settings');
    }
}
