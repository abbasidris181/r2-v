<?php

namespace App\Http\Controllers\Services;

use App\BillstackFundingService;
use App\Http\Controllers\Controller;
use App\ProviderResponseLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BillstackFundingController extends Controller
{
    public function __invoke(Request $request, string $bank, BillstackFundingService $funding): RedirectResponse
    {
        $context = ['bank' => $bank, 'user_id' => $request->user()->getAuthIdentifier()];
        ProviderResponseLogger::event('billstack', 'Virtual account requested.', $context);

        try {
            $input = $request->validate([
                'idType' => ['nullable', 'string'],
                'idNumber' => ['nullable', 'string'],
            ]);
            $account = $funding->reserve($request->user(), $bank, $input['idType'] ?? null, $input['idNumber'] ?? null);
        } catch (ValidationException $exception) {
            ProviderResponseLogger::event('billstack', 'Virtual account request could not be completed.', [
                ...$context, 'error_fields' => implode(',', array_keys($exception->errors())),
            ]);

            throw $exception;
        }

        ProviderResponseLogger::event('billstack', 'Virtual account ready.', [...$context, 'reference' => $account->reference]);

        return to_route('dashboard', ['funding' => 1])->with('billstack_status', $account->bank_name.' account is ready.');
    }
}
