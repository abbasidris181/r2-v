<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ServicePageController;
use App\Models\AdminAudit;
use App\Models\ServicePrice;
use App\Money;
use App\ServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PricesController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        if ($request->old() !== []) {
            $this->readInput($request->old(), ['prices']);
            $this->readCheckboxes($request->old(), ['chargeErrors']);
        }
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSave(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['prices']);
        $this->readCheckboxes($request->all(), ['chargeErrors']);
        $this->save();

        return $this->finish($request, 'admin.prices', []);
    }

    public array $prices = [];

    public array $chargeErrors = [];

    private function initialize(): void
    {
        $existing = ServicePrice::all()->keyBy(fn (ServicePrice $price): string => $price->service.'.'.$price->method);
        foreach (ServiceCatalog::pricedGroups() as $service => $group) {
            foreach ($group['methods'] as $method => $label) {
                $price = $existing->get($service.'.'.$method);
                $this->prices[$service][$method] = $price?->amount === null
                    ? (isset(ServiceCatalog::slips()[$service]) && $price === null ? '0.00' : '')
                    : Money::decimal($price->amount);
                if (in_array($service, ServicePrice::NIN_SERVICES, true)) {
                    $this->chargeErrors[$service][$method] = (bool) $price?->charge_errors;
                }
            }
        }
    }

    private function save(): void
    {
        Gate::authorize('prices.edit');
        $catalog = ServiceCatalog::pricedGroups();
        $rules = [];
        foreach ($catalog as $service => $group) {
            foreach ($group['methods'] as $method => $label) {
                $rules["prices.$service.$method"] = ['present', 'nullable', 'string', 'regex:'.Money::INPUT_PATTERN];
                if (in_array($service, ServicePrice::NIN_SERVICES, true)) {
                    $rules["chargeErrors.$service.$method"] = ['required', 'boolean'];
                }
            }
        }
        $values = $this->validate($rules, ['regex' => 'Enter a non-negative amount with at most two decimal places.']);

        DB::transaction(function () use ($catalog, $values): void {
            $changed = [];
            foreach ($catalog as $service => $group) {
                foreach ($group['methods'] as $method => $label) {
                    $input = $values['prices'][$service][$method];
                    $price = ServicePrice::firstOrNew(compact('service', 'method'));
                    $price->amount = $input === null || $input === '' ? null : Money::parse($input);
                    $price->charge_errors = (bool) ($values['chargeErrors'][$service][$method] ?? false);
                    if ($price->isDirty() || ! $price->exists) {
                        $price->save();
                        $changed[] = $service.'.'.$method;
                    }
                }
            }
            if ($changed !== []) {
                AdminAudit::create(['actor_id' => Auth::id(), 'event' => 'prices.updated', 'details' => $changed]);
            }
        });

        session()->flash('status', 'Prices saved.');
    }

    protected function render(): View
    {
        return view('portal.admin.prices', ['catalog' => ServiceCatalog::pricedGroups(), 'verificationServices' => ServicePrice::NIN_SERVICES]);
    }
}
