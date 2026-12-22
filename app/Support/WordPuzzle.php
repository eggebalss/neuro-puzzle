<?php

namespace App\Support;

use Illuminate\Support\Str;

final class WordPuzzle
{
    public static function normalize(string $value): string
    {
        return preg_replace('/[^\p{L}\p{M}\p{N}]/u', '', Str::upper($value)) ?? '';
    }

    // The admin still stores the name and activity independently.
    public static function activityText(?string $activity): string
    {
        $activity = trim($activity ?? '');

        // Accept "Makan", "Lagi Makan", or "Sedang Makan".
        return preg_replace('/^(?:(?:lagi|sedang)\s+)+/iu', '', $activity) ?? $activity;
    }

    public static function sentence(string $name, ?string $activity): string
    {
        $name = trim($name);
        $activity = self::activityText($activity);

        return $activity === '' ? $name : $name.' lagi '.$activity;
    }

    public static function targets(string $name, ?string $activity): array
    {
        $targets = ['answer' => $name];
        $action = self::activityText($activity);
        if ($action !== '') {
            $targets['sentence_answer'] = self::sentence($name, $activity);
        }

        return $targets;
    }

    // Supply only each word's length to the browser, not the correct answer.
    public static function groups(string $sentence): array
    {
        $words = preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map([self::class, 'letters'], $words)));
    }

    public static function matches(string $target, string $answer): bool
    {
        $normalized = self::normalize($target);
        return $normalized !== '' && $normalized === self::normalize($answer);
    }

    public static function letters(string $name): array
    {
        preg_match_all('/\X/u', self::normalize($name), $matches);
        return $matches[0];
    }

    public static function shuffled(array $letters): array
    {
        $tiles = $letters;
        shuffle($tiles);
        if ($tiles === $letters) {
            foreach ($tiles as $i => $letter) {
                if ($letter !== $tiles[0]) {
                    [$tiles[0], $tiles[$i]] = [$tiles[$i], $tiles[0]];
                    break;
                }
            }
        }
        return $tiles;
    }
}
