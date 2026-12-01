<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

abstract class ServicePageController extends Controller
{
    private ?RedirectResponse $destination = null;

    abstract protected function render(): View;

    protected function content(): View
    {
        $data = get_object_vars($this);
        unset($data['destination']);

        return $this->render()->with($data + ['form' => $data, 'pageController' => $this]);
    }

    protected function page(Request $request): View
    {
        $content = $this->content();
        if ($request->routeIs('admin.*')) {
            return view('admin', ['content' => new HtmlString($content->render())]);
        }

        return app(DashboardController::class)->portal($request, $content);
    }

    protected function readInput(array $input, array $fields): void
    {
        foreach (Arr::only($input, $fields) as $key => $value) {
            $current = $this->{$key};
            $this->{$key} = match (true) {
                is_array($current) => $this->readArrayInput($key, $value),
                is_bool($current) => filter_var($value, FILTER_VALIDATE_BOOL),
                is_int($current) => is_scalar($value) ? (int) $value : 0,
                in_array($key, ['photo', 'screenshotProof'], true) => $value instanceof UploadedFile ? $value : null,
                default => is_string($value) || is_numeric($value) ? (string) $value : '',
            };
        }
    }

    private function readArrayInput(string $field, mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        if ($field === 'types') {
            return array_filter($value, is_string(...));
        }

        if (in_array($field, ['details', 'replies'], true)) {
            return array_filter($value, fn ($entry) => $entry === null || is_scalar($entry));
        }

        if ($field === 'prices') {
            return array_map(fn ($methods) => is_array($methods)
                ? array_filter($methods, fn ($amount) => $amount === null || is_scalar($amount))
                : [], $value);
        }

        return $value;
    }

    protected function readCheckboxes(array $input, array $fields): void
    {
        foreach ($fields as $key) {
            $this->{$key} = $this->checkboxValues($this->{$key}, $input[$key] ?? null);
        }
    }

    private function checkboxValues(array|bool $defaults, mixed $input): array|bool
    {
        if (is_bool($defaults)) {
            return filter_var($input, FILTER_VALIDATE_BOOL);
        }

        return array_map(fn ($key) => $this->checkboxValues($defaults[$key], is_array($input) ? ($input[$key] ?? null) : null), array_combine(array_keys($defaults), array_keys($defaults)));
    }

    protected function validate(array $rules, array $messages = [], array $attributes = []): array
    {
        return validator(get_object_vars($this), $rules, $messages, $attributes)->validate();
    }

    protected function reset(string ...$fields): void
    {
        $defaults = get_class_vars(static::class);
        foreach ($fields as $field) {
            $this->{$field} = $defaults[$field];
        }
    }

    protected function addError(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    protected function redirectRoute(string $route, array $parameters = []): void
    {
        $this->destination = to_route($route, $parameters);
    }

    protected function toast(string $type, string $message): void
    {
        session()->flash('toast', compact('type', 'message'));
    }

    protected function finish(Request $request, string $route, array $parameters = []): RedirectResponse
    {
        $feedback = array_intersect_key(get_object_vars($this), array_flip(['submittedReference', 'showAvailability', 'notice', 'batchId', 'totalCharged', 'submittedCount', 'submittedPriceMinor']));
        if ($feedback !== []) {
            $request->session()->flash(static::class, $feedback);
        }

        if (! empty($feedback['submittedReference'])) {
            $this->toast('success', 'Request submitted successfully.');
        }

        return $this->destination ?? to_route($route, $parameters);
    }

    protected function restoreFeedback(Request $request): void
    {
        foreach ($request->session()->get(static::class, []) as $field => $value) {
            $this->{$field} = $value;
        }
    }
}
