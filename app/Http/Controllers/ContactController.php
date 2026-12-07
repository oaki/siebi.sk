<?php

namespace App\Http\Controllers;

use App\Mail\ContactSubmitted;
use App\Support\Pages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class ContactController extends Controller
{
    // Used by the browser too (data-format), so both sides accept the same.
    public const EMAIL_FORMAT = '[^\s@]+@[^\s@]+\.[^\s@]{2,}';

    public const PHONE_FORMAT = '[0-9+()\/ .\-]{6,40}';

    private const PER_MINUTE = 5;

    public static function locale(Request $request): string
    {
        $locale = $request->input('locale');

        return in_array($locale, Pages::LOCALES, true) ? $locale : 'sk';
    }

    /** The contact page, scrolled to the form: on a phone it is far below the top. */
    public static function formUrl(string $locale): string
    {
        return Pages::path('contact', $locale).'#contact-form';
    }

    public function store(Request $request): RedirectResponse
    {
        $locale = self::locale($request);
        App::setLocale($locale);
        $back = self::formUrl($locale);

        // Bots get the same answer as people, so they learn nothing.
        if ($request->filled('extra_info')) {
            Log::info('Contact form: honeypot filled, nothing sent.');

            return redirect($back)->with('contact_sent', true);
        }

        // A browser counts a line break as one character; so must the length limit.
        if (is_string($message = $request->input('message'))) {
            $request->merge(['message' => str_replace("\r\n", "\n", $message)]);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'max:254', 'email', 'regex:/^'.self::EMAIL_FORMAT.'$/u'],
            'phone' => ['nullable', 'string', 'regex:~^'.self::PHONE_FORMAT.'$~'],
            'company' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], $this->messages());

        if ($validator->stopOnFirstFailure(false)->fails()) {
            return redirect($back)->withErrors($validator)->withInput();
        }

        $key = 'contact:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            return redirect($back)->withErrors(['form' => __('ui.form.too_many')])->withInput();
        }

        RateLimiter::hit($key);
        $data = $validator->validated() + ['company' => null, 'phone' => null];

        try {
            // A mailer that only writes to a file would let us say "sent" about a message nobody gets.
            if (App::isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
                throw new RuntimeException('Contact form: production has no real mailer (MAIL_MAILER).');
            }

            Mail::to(config('mail.contact_to', config('mail.from.address')))
                ->send(new ContactSubmitted($data, $locale));
        } catch (Throwable $e) {
            report($e);

            return redirect($back)->withErrors(['form' => __('ui.form.send_failed')])->withInput();
        }

        return redirect($back)->with(['contact_sent' => true, 'contact_email' => $data['email']]);
    }

    /** @return array<string, string> the texts of lang/*\/ui.php under Laravel's rule names */
    private function messages(): array
    {
        $rules = ['required' => ['required'], 'short' => ['min'], 'long' => ['max'], 'format' => ['email', 'regex']];
        $messages = [];

        foreach (__('ui.form.errors') as $field => $texts) {
            foreach ($texts as $kind => $text) {
                foreach ($rules[$kind] as $rule) {
                    $messages["{$field}.{$rule}"] = $text;
                }
            }
        }

        return $messages;
    }
}
