<?php
declare(strict_types=1);

/**
 * The player card on the page that answers an action.
 *
 * The header prints the player's money and bars before the page does its work, so a page that has just sold something
 * showed the money from before the sale, and js/play.js copied that old figure into the sidebar. When a form has been
 * sent, this puts the figures as they are now into the finished page, just before it leaves.
 */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    register_shutdown_function('live_card_finish');
}

function live_card_finish(): void
{
    global $userid;
    if (ob_get_level() !== 1 || empty($_SESSION['loggedin']) || !$userid) {
        return;
    }
    $page = (string)ob_get_contents();
    if (!str_contains($page, 'data-live="money"')) {
        return;
    }
    $now = api_live((int)$userid);
    if ($now !== null) {
        ob_clean();
        echo live_card_fill($page, $now);
    }
}

/** Put the figures api_live() gives into a page's player card. */
function live_card_fill(string $page, array $now): string
{
    foreach (['money' => $now['money_text'], 'crystals' => (string)$now['crystals'], 'level' => (string)$now['level']] as $what => $text) {
        $page = (string)preg_replace_callback('/(data-live="' . $what . '">)[^<]*/', static fn ($m) => $m[1] . e($text), $page, 1);
    }
    foreach ($now['bars'] as $bar => $b) {
        $page = (string)preg_replace_callback('/(data-live-bar="' . $bar . '"><span>[^<]*<\/span><em>)[^<]*(<\/em><i style="--v:)\d+%/', static fn ($m) => $m[1] . e($b['label']) . $m[2] . $b['percent'] . '%', $page, 1);
    }
    return $page;
}
