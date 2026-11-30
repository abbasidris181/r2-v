@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => true, 'restore' => true])

<div class="flex flex-col gap-1.5">
    <label class="field-label" for="{{ $name }}">{{ $label }}</label>
    <input
        {{ $attributes->class(['field-input'])->merge(['id' => $name, 'name' => $name, 'type' => $type]) }}
        @if ($restore && $type !== 'password') value="{{ is_string(old($name)) ? old($name) : '' }}" @endif
        @error($name) aria-invalid="true" @enderror
        @if ($hint || $errors->has($name))
            aria-describedby="{{ $hint ? $name.'-hint' : '' }} {{ $errors->has($name) ? $name.'-error' : '' }}"
        @endif
        @if ($required) required @endif
    >
    @if ($hint)
        <p id="{{ $name }}-hint" class="muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
