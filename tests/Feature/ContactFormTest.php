<?php

namespace Tests\Feature;

use App\Mail\ContactSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_submission_sends_mail_and_redirects_with_success(): void
    {
        Mail::fake();

        $response = $this->from('/sk/kontakt')->post('/kontakt-formular', [
            'locale' => 'sk',
            'name' => 'Ján Testovací',
            'company' => 'Test s.r.o.',
            'email' => 'jan@example.com',
            'phone' => '+421900111222',
            'message' => 'Potrebujem ADR nálepky na 20 sudov, nerez.',
        ]);

        $response->assertRedirect('/sk/kontakt#contact-form');
        $response->assertSessionHas('contact_sent', true);

        Mail::assertSent(ContactSubmitted::class, function (ContactSubmitted $mail) {
            return $mail->data['email'] === 'jan@example.com'
                && $mail->siteLocale === 'sk';
        });
    }

    public function test_missing_required_fields_fail_validation_and_send_no_mail(): void
    {
        Mail::fake();

        $response = $this->from('/sk/kontakt')->post('/kontakt-formular', [
            'locale' => 'sk',
        ]);

        $response->assertRedirect('/sk/kontakt#contact-form');
        $response->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_invalid_email_fails_validation(): void
    {
        $response = $this->from('/sk/kontakt')->post('/kontakt-formular', [
            'locale' => 'sk',
            'name' => 'Ján',
            'email' => 'not-an-email',
            'message' => 'Test',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_honeypot_silently_blocks_bots_without_sending_mail(): void
    {
        Mail::fake();

        $response = $this->from('/sk/kontakt')->post('/kontakt-formular', [
            'locale' => 'sk',
            'extra_info' => 'https://spam.example.com',
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'message' => 'spam',
        ]);

        // Bots get the same "success" response as real visitors, no signal
        // that they were caught.
        $response->assertRedirect('/sk/kontakt#contact-form');
        $response->assertSessionHas('contact_sent', true);

        Mail::assertNothingSent();
    }

    public function test_submission_redirects_to_the_correct_locale(): void
    {
        Mail::fake();

        $response = $this->from('/de/kontakt')->post('/kontakt-formular', [
            'locale' => 'de',
            'name' => 'Hans Test',
            'email' => 'hans@example.com',
            'message' => 'Testnachricht',
        ]);

        $response->assertRedirect('/de/kontakt#contact-form');
    }

    private function valid(array $with = []): array
    {
        return $with + ['locale' => 'sk', 'name' => 'Ján Testovací', 'email' => 'jan@example.com', 'message' => 'Potrebujem ADR nálepky.'];
    }

    public function test_errors_are_written_in_the_language_of_the_page(): void
    {
        $this->post('/kontakt-formular', ['locale' => 'de', 'email' => 'jana@firma', 'message' => 'Hi', 'phone' => 'abc'])
            ->assertSessionHasErrors([
                'name' => 'Bitte geben Sie Ihren Namen ein.',
                'email' => 'Bitte eine E-Mail-Adresse wie name@firma.de eingeben.',
                'phone' => 'Bitte die Telefonnummer in Ziffern schreiben, zum Beispiel +421 905 123 456.',
                'message' => 'Bitte mindestens 10 Zeichen, damit wir wissen, was Sie brauchen.',
            ]);
    }

    public function test_the_page_ties_errors_to_fields_and_keeps_the_text(): void
    {
        $this->followingRedirects()->post('/kontakt-formular', $this->valid(['email' => 'zle']))
            ->assertSee('<a href="#cf-email" class="underline">Napíšte e-mail v tvare meno@firma.sk.</a>', escape: false)
            ->assertSee('aria-invalid="true"', escape: false)
            ->assertSee('Potrebujem ADR nálepky.');
    }

    public function test_a_failed_send_says_so_and_keeps_the_text(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('smtp down'));

        $this->post('/kontakt-formular', $this->valid())
            ->assertSessionHasErrors('form')
            ->assertSessionMissing('contact_sent')
            ->assertSessionHasInput('message', 'Potrebujem ADR nálepky.');
    }

    public function test_production_never_reports_success_when_mail_only_goes_to_a_file(): void
    {
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);

        $this->withSession(['_token' => 'token'])->post('/kontakt-formular', $this->valid(['_token' => 'token']))
            ->assertSessionHasErrors('form')
            ->assertSessionMissing('contact_sent');
    }

    public function test_the_sixth_message_in_a_minute_is_refused_politely(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $i) {
            $this->post('/kontakt-formular', $this->valid())->assertSessionHas('contact_sent');
        }

        $this->post('/kontakt-formular', $this->valid())->assertSessionHasErrors('form');
        Mail::assertSentCount(5);
    }

    public function test_the_mail_keeps_line_breaks_and_makes_no_links_of_the_text(): void
    {
        $html = (new ContactSubmitted($this->valid(['company' => null, 'phone' => null, 'message' => "prvý\n\n[klik](https://zle.example)"]), 'sk'))->render();

        $this->assertStringContainsString('<br>', $html);
        $this->assertStringNotContainsString('href="https://zle.example"', $html);
    }

    public function test_a_stale_token_gives_the_text_back(): void
    {
        $this->app['env'] = 'local';

        $this->withSession(['_token' => 'new'])->post('/kontakt-formular', $this->valid(['_token' => 'old']))
            ->assertRedirect('/sk/kontakt#contact-form')
            ->assertSessionHasErrors('form')
            ->assertSessionHasInput('message', 'Potrebujem ADR nálepky.');
    }
}
