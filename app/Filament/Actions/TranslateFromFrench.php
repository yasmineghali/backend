<?php

namespace App\Filament\Actions;

use App\Services\DeepLTranslator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

/**
 * Form button: fills the empty EN/DE fields from the French ones with DeepL.
 * Works on the unsaved form; nothing is saved or published.
 */
class TranslateFromFrench
{
    /**
     * @param  array<string>  $fields  Base names, e.g. ['title'] for title_fr / title_en / title_de.
     * @param  array<string>  $htmlFields  Base names whose content is HTML.
     */
    public static function make(array $fields, array $htmlFields = []): Action
    {
        return Action::make('translateFromFrench')
            ->label('Translate FR → EN/DE')
            ->icon(Heroicon::OutlinedLanguage)
            ->color('gray')
            ->action(function (Get $get, Set $set) use ($fields, $htmlFields): void {
                $translator = app(DeepLTranslator::class);

                if (! $translator->isConfigured()) {
                    self::notifyError('Translation is not configured: DEEPL_API_KEY is missing in .env.');

                    return;
                }

                // Translate everything first, then fill the form: an error leaves the form unchanged.
                $updates = [];

                try {
                    foreach (array_keys(DeepLTranslator::TARGETS) as $locale) {
                        $texts = [];

                        foreach ($fields as $field) {
                            $french = $get("{$field}_fr");

                            // Skip empty French fields and never overwrite text written by hand.
                            if (self::isBlank($french) || ! self::isBlank($get("{$field}_{$locale}"))) {
                                continue;
                            }

                            $texts[$field] = (string) $french;
                        }

                        foreach ($translator->translate($texts, $locale, $htmlFields) as $field => $text) {
                            $updates["{$field}_{$locale}"] = $text;
                        }
                    }
                } catch (RuntimeException $e) {
                    self::notifyError($e->getMessage());

                    return;
                }

                if ($updates === []) {
                    Notification::make()
                        ->title('Nothing to translate')
                        ->body('The English and German fields are already filled, or the French fields are empty.')
                        ->info()
                        ->send();

                    return;
                }

                foreach ($updates as $path => $text) {
                    $set($path, $text);
                }

                Notification::make()
                    ->title(count($updates).' field(s) translated')
                    ->body('Check the English and German tabs, then save.')
                    ->success()
                    ->send();
            });
    }

    private static function isBlank(mixed $value): bool
    {
        // An empty rich editor can still hold tags such as <p></p>.
        return ! is_string($value) || trim(strip_tags($value)) === '';
    }

    private static function notifyError(string $message): void
    {
        Notification::make()
            ->title('Translation failed')
            ->body($message)
            ->danger()
            ->send();
    }
}
