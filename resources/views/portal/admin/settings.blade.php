<x-admin-shell title="Site settings" section="settings">
    <div class="page-banner mb-7"><h1>Site settings</h1><p class="mt-2 text-sm leading-6 text-slate-500">Manage account access, wallet funding, branding, and support.</p></div>
    <fieldset @disabled(! auth()->user()->can('settings.edit'))>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.save') }}" class="max-w-4xl space-y-6">@csrf
        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="mb-5">Website logo</h2>
            @if (config('site.logo_path'))
                <img src="{{ route('site.logo') }}" alt="Current website logo" class="mb-4 h-14 max-w-40 rounded-lg object-contain">
            @endif
            <label for="setting-site-logo" class="field-label">Upload logo</label>
            <input id="setting-site-logo" name="siteLogo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="site-logo-help @error('siteLogo') site-logo-error @enderror" class="field-input mt-2">
            <p id="site-logo-help" class="muted mt-2">PNG, JPG, or WebP up to 2 MB. Save settings to apply it.</p>
            @error('siteLogo')
                <p id="site-logo-error" class="field-error mt-2">{{ $message }}</p>
            @enderror
        </section>
        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2>Account access</h2>
            <div class="mt-5 flex flex-col gap-5">
                @foreach (['loginDisabled' => ['Disable user login', 'Block new sign-ins while keeping existing sessions active.'], 'registrationDisabled' => ['Disable new user registration', 'Stop new accounts from being created. Existing accounts are unaffected.']] as $field => $details)
                    <label for="setting-{{ $field }}" class="flex cursor-pointer items-start justify-between gap-5">
                        <span><span class="block text-sm font-semibold">{{ $details[0] }}</span><span id="help-{{ $field }}" class="mt-1 block text-xs leading-5 text-slate-500">{{ $details[1] }}</span></span>
                        <span class="relative mt-1 inline-flex shrink-0"><input id="setting-{{ $field }}" type="checkbox" role="switch" name="{{ $field }}" value="1" @checked(data_get($form, $field, '')) aria-describedby="help-{{ $field }}" class="peer sr-only"><span aria-hidden="true" class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-indigo-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-indigo-500"></span><span aria-hidden="true" class="pointer-events-none absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span></span>
                    </label>
                @endforeach
            </div>
        </section>
        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="mb-5">Brand and support</h2><div class="grid gap-5 sm:grid-cols-2">
<div><label for="setting-siteName" class="mb-2 block text-sm font-medium">Website name</label><input name="siteName" value="{{ data_get($form, 'siteName', '') }}" placeholder="{{ config('app.name') }}" id="setting-siteName" type="text" maxlength="100" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"><p class="muted mt-2">Leave blank to use APP_NAME.</p></div>
<div><label for="setting-supportEmail" class="mb-2 block text-sm font-medium">Support email</label><input name="supportEmail" value="{{ data_get($form, 'supportEmail', '') }}" placeholder="support@example.com" id="setting-supportEmail" type="email" maxlength="255"  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"></div>
<div><label for="setting-supportPhone" class="mb-2 block text-sm font-medium">Support phone</label><input name="supportPhone" value="{{ data_get($form, 'supportPhone', '') }}" placeholder="e.g. +2348012345678" id="setting-supportPhone" type="tel" maxlength="30"  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"></div>
<div><label for="setting-whatsappUrl" class="mb-2 block text-sm font-medium">WhatsApp link</label><input name="whatsappUrl" value="{{ data_get($form, 'whatsappUrl', '') }}" id="setting-whatsappUrl" type="url" maxlength="2048" placeholder="https://wa.me/2348012345678" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"><p class="mt-2 text-xs text-slate-500">The floating WhatsApp button opens this link directly. Leave blank to use the number below.</p>@error('whatsappUrl')<p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="setting-whatsappNumber" class="mb-2 block text-sm font-medium">WhatsApp number with country code</label><input name="whatsappNumber" value="{{ data_get($form, 'whatsappNumber', '') }}" placeholder="e.g. 2348012345678" id="setting-whatsappNumber" type="tel" maxlength="25"  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"></div>
        </div></section>
        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="mb-5">Wallet funding</h2>
            <label for="setting-wallet-funding-fee" class="field-label">Funding fee (%)</label>
            <input id="setting-wallet-funding-fee" name="walletFundingFeePercent" type="number" min="0" max="100" step="0.01" inputmode="decimal" placeholder="0.00" value="{{ $walletFundingFeePercent }}" aria-describedby="wallet-funding-fee-help @error('walletFundingFeePercent') wallet-funding-fee-error @enderror" class="field-input mt-2 max-w-xs">
            <p id="wallet-funding-fee-help" class="muted mt-2">Deduct this percentage from each new BillStack deposit. Enter 0 for no fee.</p>
            @error('walletFundingFeePercent')
                <p id="wallet-funding-fee-error" class="field-error mt-2">{{ $message }}</p>
            @enderror
        </section>
        <button type="submit" class="inline-flex items-center justify-center rounded-xl button button-primary disabled:opacity-50">Save settings</button>
    </form>
    </fieldset>
</x-admin-shell>
