@props(['locale'])

@php use App\Support\Pages; @endphp

<div id="contact-form" class="scroll-mt-24">
@if (session('contact_sent'))
    <div class="rounded-lg border border-green-700 bg-green-50 p-6 text-green-900" role="status" tabindex="-1" data-form-success>
        <h3 class="text-lg font-semibold">{{ __('ui.form.success_title') }}</h3>
        <p class="mt-2">
            {{ session('contact_email') ? __('ui.form.success_to', ['email' => session('contact_email')]) : __('ui.form.success') }}
        </p>
        <p class="mt-4">
            <a href="{{ Pages::path('contact', $locale) }}#contact-form" class="inline-block py-2 font-semibold underline">{{ __('ui.form.again') }}</a>
        </p>
    </div>
@else
    <form method="POST" action="{{ route('contact.store') }}" class="space-y-5" novalidate
          data-contact-form data-sending="{{ __('ui.form.sending') }}">
        @csrf
        <input type="hidden" name="locale" value="{{ $locale }}">

        <div class="rounded-md border-2 border-accent-700 p-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
             role="alert" tabindex="-1" aria-labelledby="cf-summary-title" data-error-summary @if (! $errors->any()) hidden @endif>
            <h3 id="cf-summary-title" class="font-semibold text-brand-950" data-summary-title data-fields-title="{{ __('ui.form.summary_title') }}">
                {{ $errors->has('form') ? __('ui.form.not_sent') : __('ui.form.summary_title') }}
            </h3>
            <ul class="mt-2 space-y-1 text-accent-700">
                @foreach ($errors->keys() as $key)
                    <li>
                        @if ($key === 'form')
                            {{ $errors->first($key) }}
                        @else
                            <a href="#cf-{{ $key }}" class="underline">{{ $errors->first($key) }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Honeypot: hidden from people, filled in by simple bots. Not named like anything a browser autofills. --}}
        <div class="absolute left-[-9999px]" aria-hidden="true">
            <label for="cf-extra">Leave this field empty</label>
            <input type="text" name="extra_info" id="cf-extra" tabindex="-1" autocomplete="off">
        </div>

        <x-field name="name" :label="__('ui.form.name')" autocomplete="name" minlength="2" maxlength="100" />
        <x-field name="email" type="email" :label="__('ui.form.email')" :hint="__('ui.form.email_hint')"
                 autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="254"
                 :format="\App\Http\Controllers\ContactController::EMAIL_FORMAT" />
        <x-field name="phone" type="tel" optional :label="__('ui.form.phone')" autocomplete="tel" inputmode="tel" maxlength="40"
                 :format="\App\Http\Controllers\ContactController::PHONE_FORMAT" />
        <x-field name="company" optional :label="__('ui.form.company')" autocomplete="organization" maxlength="150" />
        <x-field name="message" type="textarea" :label="__('ui.form.message')" :hint="__('ui.form.message_hint')"
                 rows="6" minlength="10" maxlength="5000" />

        <div>
            <button type="submit" class="min-h-12 w-full rounded-full bg-brand-700 px-8 py-3 text-base font-semibold text-white transition-colors hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 disabled:cursor-wait disabled:opacity-70 motion-reduce:transition-none sm:w-auto">
                {{ __('ui.form.submit') }}
            </button>
            <p class="mt-3 text-sm text-brand-950/70">
                {{ __('ui.form.privacy') }}
                <a href="{{ Pages::path('privacy', $locale) }}" class="underline hover:text-brand-950">{{ __('ui.footer.privacy') }}</a>
            </p>
        </div>
    </form>
@endif
</div>
