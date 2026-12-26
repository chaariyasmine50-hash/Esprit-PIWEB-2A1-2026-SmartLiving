<?php
// Translations used by the Urban Reporting JavaScript files (maps, notifications).
// Only the texts written in those files are sent to the page, in the current language.
if (!function_exists('js_i18n_catalog')) {
    function js_i18n_catalog(): array
    {
        if (current_lang() === 'en') {
            return [];
        }
        $dictionary = require __DIR__ . '/../../lang/' . current_lang() . '.php';
        $catalog = [];
        foreach (['incident-map.js', 'city-incident-map.js', 'notifications.js', 'validation.js'] as $file) {
            $code = (string) @file_get_contents(__DIR__ . '/../assets/js/' . $file);
            if (preg_match_all("/'((?:[^'\\\\\\n]|\\\\.)+)'/", $code, $m)) {
                foreach ($m[1] as $text) {
                    $text = stripcslashes($text);
                    if (isset($dictionary[$text])) {
                        $catalog[$text] = $dictionary[$text];
                    }
                }
            }
        }
        return $catalog;
    }
}
?>
<div hidden id="sl-js-i18n" data-catalog="<?= e(json_encode(js_i18n_catalog(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}') ?>"></div>
