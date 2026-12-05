<?php

namespace App\Readings;

/**
 * Checks that a quotation Ibid gives really is in the text, and on which page.
 * Matching ignores case, punctuation, whitespace and OCR line-break hyphens,
 * so small transcription noise doesn't fail an honest quote.
 */
class CitationChecker
{
    /**
     * @return array{page: string, quote: string, verified: bool, claimed_page: string}
     */
    public function check(Reading $reading, string $claimedPage, string $quote): array
    {
        $pages = $reading->pages();
        $needle = self::normalize($quote);
        $result = ['page' => $claimedPage, 'quote' => $quote, 'verified' => false, 'claimed_page' => $claimedPage];

        if (mb_strlen($needle) < 8) {
            return $result;
        }

        $claimed = self::label($claimedPage, array_keys($pages));
        if ($claimed !== null && str_contains(self::normalize($pages[$claimed]), $needle)) {
            return ['page' => $claimed, 'verified' => true] + $result;
        }

        // The quote may sit on another page, or run across a page break.
        $labels = array_keys($pages);
        $normalized = array_map(fn ($label) => self::normalize($pages[$label]), $labels);
        foreach ($labels as $i => $label) {
            if (str_contains($normalized[$i], $needle)) {
                return ['page' => $label, 'verified' => true] + $result;
            }
        }
        foreach ($labels as $i => $label) {
            if (isset($labels[$i + 1]) && str_contains($normalized[$i].' '.$normalized[$i + 1], $needle)) {
                $next = preg_replace('/^(ms\. )?p\. /', '', $labels[$i + 1]);

                return ['page' => "{$label}–{$next}", 'verified' => true] + $result;
            }
        }

        return $result;
    }

    /** Map "685", "p. 685", "pp. 685" etc. to the label used in the transcription. */
    private static function label(string $claimed, array $labels): ?string
    {
        if (in_array($claimed, $labels, true)) {
            return $claimed;
        }
        if (preg_match('/(\d+)/', $claimed, $m)) {
            foreach ($labels as $label) {
                if (preg_match('/(\d+)$/', $label, $n) && $n[1] === $m[1]) {
                    return $label;
                }
            }
        }

        return null;
    }

    public static function normalize(string $text): string
    {
        // Undo TeX markup in case a quotation carries any: "$X_{i}$" matches "Xi".
        $text = preg_replace('/\\\\[()\[\]]|\$/', '', $text);
        $text = preg_replace('/\\\\[a-zA-Z]+\s*/', '', $text);
        $text = preg_replace('/[_^]\{([^}]*)\}|[_^]/', '$1', $text);
        $text = mb_strtolower($text);
        $text = str_replace(["\u{2019}", "\u{2018}", '’', '‘'], "'", $text);
        $text = preg_replace('/(\w)-\s+(\w)/u', '$1$2', $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
