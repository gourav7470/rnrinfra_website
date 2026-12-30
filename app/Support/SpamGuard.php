<?php

namespace App\Support;

use Illuminate\Http\Request;

class SpamGuard
{
    /**
     * Reject automated honeypot submissions or obvious HTML/URL link spam in public forms.
     */
    public static function hasHoneypotTriggered(Request $request): bool
    {
        return trim((string) $request->input('_hp_website', '')) !== '';
    }

    public static function containsHtmlOrUrl(?string $value): bool
    {
        $raw = (string) $value;
        if ($raw === '') {
            return false;
        }

        if (preg_match('/<[^>]+>|&lt;\s*a\b|href\s*=|\[url\s*=|https?:\/\/|\bwww\.[a-z0-9-]+/i', $raw)) {
            return true;
        }

        return (bool) preg_match('/\b(?:myxa\.cc|scam\s+service|merepost\.com|wexxstudio)\b/i', $raw);
    }

    public static function sanitizePlainText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim(strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $clean = preg_replace('/\s+/u', ' ', $clean ?? '') ?? '';

        return $clean === '' ? null : $clean;
    }

    public static function sanitizeMultilineText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim(strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $clean === '' ? null : $clean;
    }

    public static function hasValidPhoneDigits(string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) >= 8 && strlen($digits) <= 15;
    }
}
