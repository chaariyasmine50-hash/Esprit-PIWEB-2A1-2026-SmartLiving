<?php
/**
 * views/partials/forum_ui.php - small pieces shared by the forum pages.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../../services/ForumImage.php';

if (!function_exists('fm_reactions')) {

    /** Like / dislike buttons (AJAX). Visitors see the counters and a link to log in. */
    function fm_reactions(string $type, int $id, int $likes, int $dislikes, ?string $mine, string $csrf, bool $canReact): string
    {
        if (!$canReact) {
            return '<div class="fm-react">'
                . '<a class="fm-react-btn" href="index.php?action=login" title="Log in to react">👍 <span>' . $likes . '</span></a>'
                . '<a class="fm-react-btn" href="index.php?action=login" title="Log in to react">👎 <span>' . $dislikes . '</span></a>'
                . '</div>';
        }
        $btn = static function (string $r, string $emoji, string $label, int $count, ?string $mine): string {
            return '<button type="button" class="fm-react-btn" data-reaction="' . $r . '" aria-pressed="' . ($mine === $r ? 'true' : 'false') . '" title="' . $label . '">'
                . $emoji . ' <span data-count="' . $r . 's">' . $count . '</span><span class="sr-only">' . $label . '</span></button>';
        };
        return '<div class="fm-react" data-fm-react data-type="' . e($type) . '" data-id="' . $id . '" data-csrf="' . e($csrf) . '" data-error="Your reaction could not be saved.">'
            . $btn('like', '👍', 'Like', $likes, $mine)
            . $btn('dislike', '👎', 'Dislike', $dislikes, $mine)
            . '<span class="fm-react-msg" role="status" aria-live="polite"></span></div>';
    }

    /** Emoji picker: inserts the emoji in the textarea "content" of the same form */
    function fm_emoji_picker(): string
    {
        $emojis = ['😀', '😂', '😊', '😍', '🤔', '😮', '😢', '😡', '👍', '👎', '👏', '🙏', '❤️', '🎉', '💡', '✅', '🌱', '🌳', '♻️', '🌍', '🏙️', '🚲', '💧', '☀️'];
        $html = '<div class="fm-emoji"><button type="button" class="fm-emoji-toggle" aria-expanded="false">😀 <span>Add emoji</span></button>'
            . '<div class="fm-emoji-panel" hidden role="group" aria-label="Emojis">';
        foreach ($emojis as $emoji) {
            $html .= '<button type="button" data-emoji="' . $emoji . '" aria-label="Insert emoji ' . $emoji . '">' . $emoji . '</button>';
        }
        return $html . '</div></div>';
    }

    /** Image field with preview, and "remove" when an image is already attached */
    function fm_image_field(string $id, ?string $current, string $label = 'Image (optional)'): string
    {
        $src = $current ? e(ForumImage::url($current)) : '';
        $html = '<div class="field fm-file" data-fm-image data-error="Choose a JPG, PNG or WEBP image of 5 MB max.">'
            . '<label for="' . e($id) . '">' . e($label) . '</label>'
            . '<input type="file" id="' . e($id) . '" name="image" accept="image/jpeg,image/png,image/webp">'
            . '<p class="fm-hint">JPG, PNG or WEBP, 5 MB max.' . ($current ? ' A new image replaces the current one.' : '') . '</p>'
            . '<small class="err fm-file-err" role="alert"></small>'
            . '<div class="fm-preview"' . ($current ? '' : ' hidden') . '><img src="' . $src . '" alt="Image preview">';
        if ($current) {
            $html .= '<label class="fm-remove"><input type="checkbox" name="remove_image" value="1"> Remove the image</label>';
        }
        return $html . '</div></div>';
    }

    /** Ban / unread warnings notices on the forum pages */
    function fm_notices(?array $ban, int $unreadWarnings): string
    {
        $html = '';
        if ($ban) {
            $when = $ban['until'] === null ? 'Permanent ban' : 'Banned until ' . date('d M Y · H:i', strtotime((string) $ban['until']));
            $html .= '<div class="fm-notice fm-notice-ban" role="alert">' . icon('ban', 20) . '<div><b>' . e($when) . '</b>'
                . '<p>You are banned from the forum: you can read the discussions but you cannot publish, comment or react.</p>'
                . '<p><b>Reason:</b> ' . e($ban['reason']) . '</p></div></div>';
        }
        if ($unreadWarnings > 0) {
            $html .= '<div class="fm-notice fm-notice-warn" role="status">' . icon('alert', 20) . '<div><b>'
                . ($unreadWarnings === 1 ? 'You have 1 new warning from the moderators.' : 'You have ' . $unreadWarnings . ' new warnings from the moderators.')
                . '</b><p><a href="index.php?action=forum_warnings">Read my warnings</a></p></div></div>';
        }
        return $html;
    }
}
