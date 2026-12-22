<?php
declare(strict_types=1);

/**
 * Text staff type that is kept and shown later (notes, the login notice, what a contest is about). It is stored as
 * plain ASCII that is already safe to print, with accents and curly quotes as numbered entities, so it reads the same
 * whatever character set the table and the connection use.
 */
function typed_keep(string $typed): string
{
    $typed = trim(str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $typed));
    // a browser sends a character its page cannot hold as &#8217; already: undo that first, so it is not shown as code
    $typed = html_entity_decode($typed, ENT_QUOTES | ENT_HTML401, 'Windows-1252');
    $safe  = (string)preg_replace_callback('/[\x80-\xFF]/', fn (array $m): string => '&#' . mb_ord(mb_convert_encoding($m[0], 'UTF-8', 'Windows-1252'), 'UTF-8') . ';', htmlspecialchars($typed, ENT_QUOTES, 'ISO-8859-1'));
    return (string)preg_replace_callback('/&amp;#(\d{3,7});/', fn (array $m): string => text_entity_ok((int)$m[1]) ? "&#{$m[1]};" : '', $safe);     // an emoji
}

/** What typed_keep() kept, as it was typed: for putting back in a form with e(). */
function typed_back(?string $stored): string
{
    return html_entity_decode((string)$stored, ENT_QUOTES | ENT_HTML401, 'Windows-1252');
}

/** What typed_keep() kept, safe to print. It is made safe again, so a line put in the table by hand cannot carry markup. */
function typed_show(?string $stored): string
{
    return nl2br(typed_keep(typed_back($stored)));
}
