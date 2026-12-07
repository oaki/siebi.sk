<?php

namespace App\Http\Controllers;

use App\Support\Pages;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        foreach (Pages::LOCALES as $locale) {
            foreach (array_keys(config('pages')) as $key) {
                $urls[] = [
                    'loc' => url(Pages::path($key, $locale)),
                    // The deploy is a `git pull`, which touches only changed files, so this is the day the text changed.
                    'lastmod' => date('Y-m-d', filemtime(resource_path("views/content/{$key}/{$locale}.blade.php"))),
                    'alternates' => collect(Pages::LOCALES)->mapWithKeys(
                        fn ($altLocale) => [$altLocale => url(Pages::path($key, $altLocale))]
                    ),
                ];
            }
        }

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
