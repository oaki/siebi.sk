{{--
    One form field the way every form here has it: label above, hint, error tied to the control.
    The error texts travel to the browser in data attributes, so server and script say the same.
    The rules for every form: the owner's skill "formulare".
--}}
@props(['name', 'label', 'hint' => null, 'type' => 'text', 'optional' => false, 'format' => null])

@php
    $id = 'cf-'.$name;
    $error = $errors->first($name);
    $messages = __('ui.form.errors.'.$name);
    $describedBy = trim(($hint ? "{$id}-hint " : '')."{$id}-error");
    $control = $attributes->merge([
        'id' => $id,
        'name' => $name,
        'class' => 'mt-1.5 block w-full min-h-12 scroll-mt-28 rounded-md border border-brand-400 bg-white px-3 py-2.5 text-base text-brand-950 focus-visible:border-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 aria-[invalid=true]:border-2 aria-[invalid=true]:border-accent-700',
        'aria-describedby' => $describedBy,
        'aria-invalid' => $error ? 'true' : null,
        'required' => ! $optional,
        'data-format' => $format,
    ]);
    foreach (is_array($messages) ? $messages : [] as $kind => $text) {
        $control = $control->merge(['data-msg-'.$kind => $text]);
    }
@endphp

<div>
    <label for="{{ $id }}" class="block text-base font-medium text-brand-950">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-brand-950/70">({{ __('ui.form.optional') }})</span>
        @endif
    </label>
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-sm text-brand-950/70">{{ $hint }}</p>
    @endif

    @if ($type === 'textarea')
        <textarea {{ $control }}>{{ old($name) }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ old($name) }}" {{ $control }}>
    @endif

    <p id="{{ $id }}-error" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-accent-700 [&[hidden]]:hidden" data-error @if (! $error) hidden @endif>
        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 1.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17zm-.9 4.2h1.8v5.6H9.1V5.7zm.9 8.9a1.1 1.1 0 1 1 0-2.2 1.1 1.1 0 0 1 0 2.2z"/></svg>
        <span data-error-text>{{ $error }}</span>
    </p>
</div>
