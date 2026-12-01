<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Translates French admin texts to English or German with DeepL.
 * The API key comes from config('services.deepl.key') and is never shown in messages.
 */
class DeepLTranslator
{
    public const TARGETS = ['en' => 'EN-GB', 'de' => 'DE'];

    public function isConfigured(): bool
    {
        return filled(config('services.deepl.key'));
    }

    /**
     * @param  array<string, string>  $texts  French texts keyed by field name (no empty ones).
     * @param  array<string>  $htmlKeys  Keys whose text is HTML (tags are kept).
     * @return array<string, string> Same keys, translated.
     *
     * @throws RuntimeException with a message that can be shown to the admin.
     */
    public function translate(array $texts, string $locale, array $htmlKeys = []): array
    {
        if ($texts === []) {
            return [];
        }

        $key = (string) config('services.deepl.key');
        if ($key === '') {
            throw new RuntimeException('Translation is not configured: DEEPL_API_KEY is missing in .env.');
        }

        $target = self::TARGETS[$locale] ?? throw new RuntimeException("Unsupported language: {$locale}.");
        $useHtml = array_intersect(array_keys($texts), $htmlKeys) !== [];

        // One request per language. With HTML the whole request uses tag_handling=html,
        // so plain fields are escaped before and decoded after.
        $payload = [];
        foreach ($texts as $field => $text) {
            $payload[] = $useHtml && ! in_array($field, $htmlKeys, true)
                ? htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                : $text;
        }

        $body = ['text' => $payload, 'source_lang' => 'FR', 'target_lang' => $target];
        if ($useHtml) {
            $body['tag_handling'] = 'html';
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key '.$key])
                ->acceptJson()
                ->timeout(30)
                ->post($this->endpoint($key), $body);
        } catch (ConnectionException) {
            throw new RuntimeException('DeepL could not be reached. Check the internet connection and try again.');
        }

        if ($response->failed()) {
            throw new RuntimeException(match ($response->status()) {
                401, 403 => 'DeepL refused the API key. Check DEEPL_API_KEY in .env.',
                429 => 'Too many requests to DeepL. Wait a moment and try again.',
                456 => 'The DeepL translation quota is used up for this month.',
                default => 'DeepL returned an error (HTTP '.$response->status().'). Try again later.',
            });
        }

        $translations = $response->json('translations');
        if (! is_array($translations) || count($translations) !== count($texts)) {
            throw new RuntimeException('DeepL returned an unexpected answer. Try again later.');
        }

        $result = [];
        foreach (array_keys($texts) as $i => $field) {
            $text = (string) ($translations[$i]['text'] ?? '');

            if ($useHtml && ! in_array($field, $htmlKeys, true)) {
                $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            // Swiss German spelling.
            if ($locale === 'de') {
                $text = str_replace('ß', 'ss', $text);
            }

            $result[$field] = $text;
        }

        return $result;
    }

    private function endpoint(string $key): string
    {
        return str_ends_with($key, ':fx')
            ? 'https://api-free.deepl.com/v2/translate'
            : 'https://api.deepl.com/v2/translate';
    }
}
