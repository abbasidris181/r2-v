@php
    $feedback = session('toast') ?? ($errors->any()
        ? ['type' => 'error', 'message' => $errors->first()]
        : ['type' => 'success', 'message' => session('billstack_status') ?? session('status')]);
    $title = match ($feedback['type']) {
        'error' => 'Action failed',
        'pending' => 'Pending',
        default => 'Success',
    };
@endphp

@if ($feedback['message'])
    <aside class="feedback-toast feedback-{{ $feedback['type'] }}" data-feedback-toast
        role="{{ $feedback['type'] === 'error' ? 'alert' : 'status' }}">
        <span class="feedback-icon" aria-hidden="true">{{ match ($feedback['type']) { 'error' => '!', 'pending' => '…', default => '✓' } }}</span>
        <div>
            <strong>{{ $title }}</strong>
            <p>{{ $feedback['message'] }}</p>
        </div>
        <button type="button" data-dismiss-feedback aria-label="Dismiss message">×</button>
    </aside>
@endif

<div class="feedback-overlay" data-request-progress hidden>
    <div class="feedback-toast feedback-pending" role="status">
        <span class="feedback-spinner" aria-hidden="true">{{ Str::upper(Str::substr(config('app.name'), 0, 1)) }}</span>
        <div>
            <strong>Processing your request</strong>
            <p>{{ config('app.name') }} · Please wait</p>
        </div>
    </div>
</div>


<aside class="feedback-toast feedback-pending" data-request-timeout hidden>
    <span class="feedback-icon" aria-hidden="true">…</span>
    <div role="status">
        <strong>Request is taking longer than expected</strong>
        <p>The result is still unconfirmed. Check your history or saved changes before submitting again.</p>
    </div>
    <button type="button" data-dismiss-feedback aria-label="Dismiss message">×</button>
</aside>
