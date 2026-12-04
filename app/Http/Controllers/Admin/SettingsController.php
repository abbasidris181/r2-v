<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ServicePageController;
use App\Models\AdminAudit;
use App\Models\SiteSetting;
use App\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SettingsController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->old(), ['siteName', 'supportEmail', 'supportPhone', 'whatsappNumber', 'whatsappUrl', 'walletFundingFeePercent', 'loginDisabled', 'registrationDisabled']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSave(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['siteName', 'supportEmail', 'supportPhone', 'whatsappNumber', 'whatsappUrl', 'walletFundingFeePercent']);
        $this->readCheckboxes($request->all(), ['loginDisabled', 'registrationDisabled']);
        $upload = $request->validate([
            'siteLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);
        $this->save($upload['siteLogo'] ?? null);

        return $this->finish($request, 'admin.settings', []);
    }

    public string $siteName = '';

    public string $supportEmail = '';

    public string $supportPhone = '';

    public string $whatsappNumber = '';

    public string $whatsappUrl = '';

    public string $walletFundingFeePercent = '0';

    public bool $loginDisabled = false;

    public bool $registrationDisabled = false;

    private function initialize(): void
    {
        $settings = SiteSetting::query()->pluck('value', 'key');
        $this->siteName = $settings->get('site_name', '');
        $this->supportEmail = $settings->get('support_email') ?? '';
        $this->supportPhone = $settings->get('support_phone') ?? '';
        $this->whatsappNumber = $settings->get('whatsapp_number') ?? '';
        $this->whatsappUrl = $settings->get('whatsapp_url') ?? '';
        $this->walletFundingFeePercent = $settings->get(SiteSetting::WALLET_FUNDING_FEE_PERCENT) ?? '0';
        $this->loginDisabled = $settings->get('login_disabled') === '1';
        $this->registrationDisabled = $settings->get('registration_disabled') === '1';
    }

    public function logo(): StreamedResponse
    {
        $path = config('site.logo_path');
        $disk = Storage::disk('local');
        abort_unless(is_string($path) && preg_match('~\Asite-logos/[A-Za-z0-9]+\.(?:png|jpg|jpeg|webp)\z~', $path) && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function save(?UploadedFile $logo): void
    {
        Gate::authorize('settings.edit');
        $this->siteName = trim($this->siteName);
        $this->supportEmail = trim($this->supportEmail);
        $this->supportPhone = trim($this->supportPhone);
        $this->whatsappNumber = trim($this->whatsappNumber);
        $this->whatsappUrl = trim($this->whatsappUrl);
        $this->validate([
            'siteName' => ['nullable', 'string', 'max:100'],
            'supportEmail' => ['nullable', 'email', 'max:255'],
            'supportPhone' => ['nullable', 'string', 'max:30', 'regex:/\A[+0-9 ()-]+\z/'],
            'whatsappUrl' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'whatsappNumber' => ['nullable', 'string', 'max:25', 'regex:/\A\+?[0-9]{7,15}\z/'],
            'walletFundingFeePercent' => ['nullable', 'numeric', 'between:0,100', 'regex:'.Money::INPUT_PATTERN],
            'loginDisabled' => ['boolean'],
            'registrationDisabled' => ['boolean'],
        ]);

        $logoPath = $logo?->store('site-logos', 'local');
        if ($logoPath === false) {
            throw ValidationException::withMessages(['siteLogo' => 'The logo could not be saved. Please try again.']);
        }

        try {
            $previousLogo = DB::transaction(function () use ($logoPath): ?string {
                $settings = [
                    'site_name' => $this->siteName, 'support_email' => $this->supportEmail,
                    'support_phone' => $this->supportPhone, 'whatsapp_number' => $this->whatsappNumber,
                    'whatsapp_url' => $this->whatsappUrl,
                    SiteSetting::WALLET_FUNDING_FEE_PERCENT => Money::decimal(Money::parse($this->walletFundingFeePercent === '' ? '0' : $this->walletFundingFeePercent)),
                    'login_disabled' => $this->loginDisabled ? '1' : '0',
                    'registration_disabled' => $this->registrationDisabled ? '1' : '0',
                ];

                $previousLogo = null;
                if ($logoPath !== null) {
                    $previousLogo = SiteSetting::query()->where('key', 'site_logo_path')->lockForUpdate()->value('value');
                    $settings['site_logo_path'] = $logoPath;
                }

                foreach ($settings as $key => $value) {
                    SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                }

                AdminAudit::create(['actor_id' => Auth::id(), 'event' => 'settings.updated', 'details' => ['keys' => array_keys($settings)]]);

                return $previousLogo;
            });
        } catch (Throwable $exception) {
            if ($logoPath !== null) {
                Storage::disk('local')->delete($logoPath);
            }

            throw $exception;
        }

        if ($previousLogo !== null) {
            Storage::disk('local')->delete($previousLogo);
        }

        config(['services.whatsapp.number' => $this->whatsappNumber, 'services.whatsapp.url' => $this->whatsappUrl]);
        session()->flash('status', 'Site settings saved.');
    }

    protected function render(): View
    {
        return view('portal.admin.settings');
    }
}
