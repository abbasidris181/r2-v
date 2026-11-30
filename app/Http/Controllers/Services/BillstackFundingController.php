<?php

namespace App\Http\Controllers\Services;

use App\BillstackFundingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BillstackFundingController extends Controller
{
    public function __invoke(Request $request, string $bank, BillstackFundingService $funding): RedirectResponse
    {
        $input = $request->validate([
            'idType' => ['nullable', 'string'],
            'idNumber' => ['nullable', 'string'],
        ]);
        $account = $funding->reserve($request->user(), $bank, $input['idType'] ?? null, $input['idNumber'] ?? null);

        return to_route('dashboard', ['funding' => 1])->with('billstack_status', $account->bank_name.' account is ready.');
    }
}
