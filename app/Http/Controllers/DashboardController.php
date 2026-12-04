<?php

namespace App\Http\Controllers;

use App\BillstackClient;
use App\Models\BillstackAccount;
use App\Models\SiteSetting;
use App\ServiceAvailability;
use App\ServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

class DashboardController extends Controller
{
    private const VERIFICATION_ROUTES = [
        'nin-v1' => 'nin.v1',
        'nin-modification' => 'nin.modification',
        'personalization' => 'personalization',
        'demographics-search' => 'demographics.search',
        'nin-v2' => 'nin.v2',
        'bvn-verification' => 'bvn.verify',
        'bvn-verification-v2' => 'bvn.v2',
        'bvn-modification' => 'bvn.modification',
        'bvn-license-onboarding' => 'bvn.onboarding',
        'ipe-clearing' => 'ipe.clearing',
        'instant-ipe' => 'ipe.instant',
        'mod-ipe' => 'ipe.mod',
        'bvn retrival' => 'bvn.retrieval',
        'validations' => 'validations',
        'delinking' => 'delinking',
    ];

    public function show(Request $request): View
    {
        return $this->portal($request);
    }

    public function transactions(Request $request): View
    {
        return $this->portal($request, view('portal.transaction-history', [
            'transactions' => $request->user()->walletTransactions()->latest('id')->paginate(20),
        ]));
    }

    public function portal(Request $request, ?View $content = null): View
    {
        $services = array_diff_key(ServiceCatalog::dashboardServices(), ServiceAvailability::disabledServices());
        $section = array_search(str_replace('.submit', '', (string) $request->route()?->getName()), self::VERIFICATION_ROUTES, true);
        $title = match (true) {
            $request->routeIs('transactions') => 'Transactions',
            $request->routeIs('complaints') => 'Complains',
            $content !== null && $section !== false => $services[$section]['name'] ?? 'Service',
            default => 'Dashboard',
        };

        return view('dashboard', [
            'content' => $content === null ? null : new HtmlString($content->render()),
            'services' => $services,
            'navigationServices' => array_intersect_key($services, self::VERIFICATION_ROUTES),
            'verificationRoutes' => self::VERIFICATION_ROUTES,
            'unavailableServices' => ServiceAvailability::unavailableServices(),
            'pageTitle' => $title,
            'showTransactions' => $request->routeIs('transactions'),
            'showComplaints' => $request->routeIs('complaints'),
            'billstackAvailable' => $content === null && app(BillstackClient::class)->available(),
            'walletFundingFeePercent' => $content === null ? SiteSetting::walletFundingFeePercent() : '0',
            'billstackAccounts' => $content === null ? BillstackAccount::query()->where('user_id', $request->user()->id)->get()->keyBy('bank') : collect(),
            'walletBalance' => $request->user()->wallet_balance,
            'whatsappUrl' => $this->whatsappUrl(),
        ]);
    }

    private function whatsappUrl(): ?string
    {
        $url = trim((string) config('services.whatsapp.url', ''));
        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return $url;
        }
        $number = preg_replace('/\\D+/', '', (string) config('services.whatsapp.number', ''));

        return preg_match('/\\A[0-9]{7,15}\\z/', $number) === 1 ? 'https://wa.me/'.$number : null;
    }
}
