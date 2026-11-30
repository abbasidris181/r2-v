<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ServicePageController;
use App\Models\AdminAudit;
use App\Models\SiteSetting;
use App\ServiceAvailability;
use App\ServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AvailabilityController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        if ($request->old() !== []) {
            $this->readCheckboxes($request->old(), ['visibility', 'paused', 'methods']);
        }
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSave(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readCheckboxes($request->all(), ['visibility', 'paused', 'methods']);
        $this->save();

        return $this->finish($request, 'admin.availability', []);
    }

    public array $visibility = [];

    public array $paused = [];

    public array $methods = [];

    private function initialize(): void
    {
        $disabled = ServiceAvailability::disabledServices();
        $paused = ServiceAvailability::unavailableServices();
        $methods = ServiceAvailability::unavailableTypes();

        foreach (ServiceCatalog::all() as $service => $group) {
            $this->visibility[$service] = ! isset($disabled[$service]);
            $this->paused[$service] = isset($paused[$service]);
        }
        foreach (ServiceCatalog::pricedGroups() as $service => $group) {
            foreach ($group['methods'] as $method => $label) {
                $this->methods[$service][$method] = isset($methods[$service][$method]);
            }
        }
    }

    private function save(): void
    {
        Gate::authorize('availability.edit');
        $rules = [];
        foreach (ServiceCatalog::all() as $service => $group) {
            $rules["visibility.$service"] = ['required', 'boolean'];
            $rules["paused.$service"] = ['required', 'boolean'];
        }
        foreach (ServiceCatalog::pricedGroups() as $service => $group) {
            foreach ($group['methods'] as $method => $label) {
                $rules["methods.$service.$method"] = ['required', 'boolean'];
            }
        }
        $values = $this->validate($rules);

        DB::transaction(function () use ($values): void {
            $settings = [];
            foreach (ServiceCatalog::all() as $service => $group) {
                $settings[ServiceAvailability::settingKey($service)] = ! $values['visibility'][$service];
                $settings[ServiceAvailability::unavailableSettingKey($service)] = $values['paused'][$service];
            }
            foreach (ServiceCatalog::pricedGroups() as $service => $group) {
                foreach ($group['methods'] as $method => $label) {
                    $settings[ServiceAvailability::unavailableSettingKey($service, $method)] = $values['methods'][$service][$method];
                }
            }
            $existing = SiteSetting::query()->whereIn('key', array_keys($settings))->pluck('value', 'key');
            $changed = [];
            foreach ($settings as $key => $enabled) {
                $value = $enabled ? '1' : '0';
                if ($existing->get($key, '0') !== $value) {
                    SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                    $changed[$key] = $value;
                }
            }
            if ($changed !== []) {
                AdminAudit::create(['actor_id' => Auth::id(), 'event' => 'services.availability_updated', 'details' => $changed]);
            }
        });

        session()->flash('status', 'Service availability saved.');
    }

    protected function render(): View
    {
        return view('portal.admin.availability', ['catalog' => ServiceCatalog::pricedGroups(), 'services' => ServiceCatalog::all()]);
    }
}
