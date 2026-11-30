<section aria-labelledby="verification-history-heading" class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
    <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
        <h2 id="verification-history-heading">Verification history</h2>
        <p class="mt-1 text-sm leading-6 text-slate-500">Your {{ $serviceName }} verification transactions.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-2xl text-left text-sm">
            <caption class="sr-only">{{ $serviceName }} verification history</caption>
            <thead class="border-b border-slate-100 bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th scope="col" class="whitespace-nowrap px-6 py-4 font-semibold sm:px-8">Transaction id</th>
                    <th scope="col" class="px-6 py-4 font-semibold">Method</th>
                    <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                    <th scope="col" class="px-6 py-4 font-semibold">Date</th>
                    <th scope="col" class="px-6 py-4 font-semibold sm:px-8">Price</th>
                    <th scope="col" class="px-6 py-4 font-semibold sm:px-8">View</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history ?? [] as $verification)
                    <tr class="border-b border-slate-100">
                        <td class="px-6 py-4 font-mono text-xs sm:px-8">
                            {{ $verification->reference }}
                        </td>
                        <td class="px-6 py-4">{{ match ($verification->method) { 'bvn' => 'BVN number', 'phone' => 'Phone number', default => 'NIN number' } }}</td>
                        <td class="px-6 py-4">{{ $verification->status === 'charged_error' ? 'Failed (charged)' : ucfirst($verification->status) }}</td>
                        <td class="whitespace-nowrap px-6 py-4">{{ $verification->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-6 py-4 sm:px-8">₦{{ \App\Money::format($verification->price) }}{{ $verification->status === 'failed' ? ' (refunded)' : '' }}</td>
                        <td class="px-6 py-4 sm:px-8">
                            @if ($verification->status === 'successful')
                                <a href="{{ route($resultRoute ?? 'nin.v1.result', ['verification' => $verification->reference]) }}" class="button button-secondary" aria-label="View verification {{ $verification->reference }}">View</a>
                            @else
                                <span aria-label="Result unavailable">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center sm:px-8">
                        <p class="font-medium text-slate-600">No verifications yet</p>
                        <p class="mt-2 text-xs leading-5 text-slate-400">Your {{ $serviceName }} transactions will appear here after a verification is performed.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
