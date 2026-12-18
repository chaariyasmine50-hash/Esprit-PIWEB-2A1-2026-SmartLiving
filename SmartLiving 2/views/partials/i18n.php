<?php
/**
 * views/partials/i18n.php
 * Multilingual interface: English (default), French and Arabic (right-to-left).
 *
 * How it works:
 *  - the chosen language is kept in the session (and a cookie) - see index.php (?lang=fr);
 *  - the views are written in English; the dictionaries in /lang translate each English text;
 *  - the layouts pass the whole page through translate_html(), which replaces every text
 *    and every placeholder / title / aria-label / data-confirm found in the dictionary.
 *    Texts written by the users (posts, comments, descriptions...) are not in the dictionary,
 *    so they stay as they were written.
 */

const SL_LANGUAGES = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];

if (!function_exists('current_lang')) {

    function current_lang(): string
    {
        $lang = $_SESSION['lang'] ?? ($_COOKIE['sl_lang'] ?? 'en');
        return isset(SL_LANGUAGES[$lang]) ? $lang : 'en';
    }

    function is_rtl(): bool
    {
        return current_lang() === 'ar';
    }

    /** Dictionary of the current language: [exact texts, patterns with {n}] */
    function i18n_dictionary(): array
    {
        static $cache = [];
        $lang = current_lang();
        if (!isset($cache[$lang])) {
            $exact = [];
            $patterns = [];
            $file = __DIR__ . '/../../lang/' . $lang . '.php';
            if ($lang !== 'en' && is_file($file)) {
                foreach ((array) require $file as $en => $tr) {
                    if (str_contains($en, '{')) {
                        // "{n} report(s)" -> /^(.+?) report\(s\)$/u
                        $regex = '/^' . preg_replace('/\\\\\{[a-z]+\\\\\}/', '(.+?)', preg_quote($en, '/')) . '$/u';
                        preg_match_all('/\{([a-z]+)\}/', $en, $names);
                        $patterns[] = [$regex, $names[1], $tr];
                    } else {
                        $exact[$en] = $tr;
                    }
                }
            }
            $cache[$lang] = [$exact, $patterns];
        }
        return $cache[$lang];
    }

    /** Translate one English text (returns it unchanged if unknown) */
    function t(string $text): string
    {
        if (current_lang() === 'en') {
            return $text;
        }
        [$exact, $patterns] = i18n_dictionary();
        $key = trim($text);
        if ($key === '') {
            return $text;
        }
        if (isset($exact[$key])) {
            return str_replace($key, $exact[$key], $text);
        }
        foreach ($patterns as [$regex, $names, $tr]) {
            if (preg_match($regex, $key, $m)) {
                $out = $tr;
                foreach ($names as $i => $name) {
                    $out = str_replace('{' . $name . '}', t($m[$i + 1]), $out);
                }
                return str_replace($key, $out, $text);
            }
        }
        return $text;
    }

    /** Translate the texts and the user-visible attributes of a whole HTML page */
    function translate_html(string $html): string
    {
        if (current_lang() === 'en') {
            return $html;
        }
        // keep user input (textarea) and code blocks untouched
        $parts = preg_split('#(<textarea\b.*?</textarea>|<script\b.*?</script>|<style\b.*?</style>)#si', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => $part) {
            if ($i % 2 === 1) {
                // only translate the attributes of the <textarea> tag itself (placeholder)
                $parts[$i] = preg_replace_callback('#^<textarea\b[^>]*>#i', fn($m) => i18n_attributes($m[0]), $part);
                continue;
            }
            $part = preg_replace_callback('/<[a-zA-Z][^>]*>/', fn($m) => i18n_attributes($m[0]), $part);
            $parts[$i] = preg_replace_callback('/>([^<>]+)</u', function ($m) {
                $raw = $m[1];
                if (trim($raw) === '') {
                    return $m[0];
                }
                $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $translated = i18n_dates(t($decoded));
                return $translated === $decoded ? $m[0] : '>' . htmlspecialchars($translated, ENT_NOQUOTES, 'UTF-8') . '<';
            }, $part);
        }
        return implode('', $parts);
    }

    function i18n_attributes(string $tag): string
    {
        return preg_replace_callback('/\b(placeholder|title|aria-label|data-confirm|alt)="([^"]*)"/', function ($m) {
            $decoded = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $translated = t($decoded);
            return $translated === $decoded ? $m[0] : $m[1] . '="' . htmlspecialchars($translated, ENT_QUOTES, 'UTF-8') . '"';
        }, $tag);
    }

    /** Month and day names inside texts that contain a date (e.g. "Monday 21 December 2026") */
    function i18n_dates(string $text): string
    {
        if (!preg_match('/\b(19|20)\d\d\b|\b\d{1,2} (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/', $text)) {
            return $text;
        }
        static $names = [
            'fr' => ['January' => 'janvier', 'February' => 'février', 'March' => 'mars', 'April' => 'avril', 'May' => 'mai', 'June' => 'juin', 'July' => 'juillet',
                'August' => 'août', 'September' => 'septembre', 'October' => 'octobre', 'November' => 'novembre', 'December' => 'décembre',
                'Jan' => 'janv.', 'Feb' => 'févr.', 'Mar' => 'mars', 'Apr' => 'avr.', 'Jun' => 'juin', 'Jul' => 'juil.', 'Aug' => 'août', 'Sep' => 'sept.', 'Oct' => 'oct.', 'Nov' => 'nov.', 'Dec' => 'déc.',
                'Monday' => 'lundi', 'Tuesday' => 'mardi', 'Wednesday' => 'mercredi', 'Thursday' => 'jeudi', 'Friday' => 'vendredi', 'Saturday' => 'samedi', 'Sunday' => 'dimanche'],
            'ar' => ['January' => 'جانفي', 'February' => 'فيفري', 'March' => 'مارس', 'April' => 'أفريل', 'May' => 'ماي', 'June' => 'جوان', 'July' => 'جويلية',
                'August' => 'أوت', 'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر',
                'Jan' => 'جانفي', 'Feb' => 'فيفري', 'Mar' => 'مارس', 'Apr' => 'أفريل', 'Jun' => 'جوان', 'Jul' => 'جويلية', 'Aug' => 'أوت', 'Sep' => 'سبتمبر', 'Oct' => 'أكتوبر', 'Nov' => 'نوفمبر', 'Dec' => 'ديسمبر',
                'Monday' => 'الاثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة', 'Saturday' => 'السبت', 'Sunday' => 'الأحد'],
        ];
        $map = $names[current_lang()] ?? [];
        return $map ? preg_replace_callback('/\b(' . implode('|', array_keys($map)) . ')\b/', fn($m) => $map[$m[1]], $text) : $text;
    }

    /** Link to switch the language and come back to the same page */
    function lang_url(string $lang): string
    {
        $query = $_GET;
        $query['lang'] = $lang;
        return 'index.php?' . http_build_query($query);
    }
}
