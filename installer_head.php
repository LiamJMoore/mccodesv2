<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */
if (!defined('MONO_ON')) {
    exit;
}

/** The top of each of the installer's pages: the city, the step you are on and the heading. $tab is for the browser's tab. */
function installer_head(string $title, int $step, string $tab = ''): void
{
    header('Content-Type: text/html; charset=iso-8859-1');
    header('Cache-Control: no-store');
    echo "<!DOCTYPE html>\n<html lang='en'><head><meta charset='iso-8859-1' /><meta name='viewport' content='width=device-width, initial-scale=1' /><meta name='robots' content='noindex' /><title>" . htmlspecialchars($tab ?: $title, ENT_QUOTES, 'ISO-8859-1')
        . "</title><link rel='stylesheet' href='css/installer.css' /></head>\n<body><header><ol class='in-steps' aria-label='Steps'>";
    foreach ([1 => 'The server', 2 => 'The details', 3 => 'The doors open'] as $n => $words) {
        echo '<li' . ($n === $step ? " class='on' aria-current='step'" : ($n < $step ? " class='done'" : '')) . "><b>{$n}</b> {$words}" . ($n < $step ? "<span class='sr'> (done)</span>" : '') . '</li>';
    }
    echo '</ol><h1>' . htmlspecialchars($title, ENT_QUOTES, 'ISO-8859-1') . '</h1></header><main>';
}
