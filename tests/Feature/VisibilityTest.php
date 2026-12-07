<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_language_has_a_share_image_and_says_who_is_behind_the_site(): void
    {
        foreach (['sk', 'en', 'de'] as $locale) {
            $html = $this->get("/{$locale}")->assertOk()->getContent();

            $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
            $this->assertStringContainsString("/images/og-{$locale}.png", $html);
            $this->assertFileExists(public_path("images/og-{$locale}.png"));

            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $match);
            $types = array_column(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'], '@type');
            $this->assertSame(['LocalBusiness', 'WebSite'], $types);
        }
    }

    public function test_icons_are_real_files(): void
    {
        foreach (['favicon.ico', 'apple-touch-icon.png', 'images/siebi-icon.svg'] as $file) {
            $this->assertGreaterThan(0, filesize(public_path($file)), $file);
        }
    }

    public function test_www_moves_to_the_address_without_it(): void
    {
        $this->get('https://www.siebi.sk/sk/kontakt?a=1')
            ->assertStatus(301)
            ->assertRedirect('https://siebi.sk/sk/kontakt?a=1');

        $this->get('https://siebi.sk/sk')->assertOk();
    }
}
