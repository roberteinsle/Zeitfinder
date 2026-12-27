<?php

namespace App\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Text for Markdown mails that contains user input (titles, names, places).
 *
 * Blade's escaping only covers HTML, not Markdown syntax. Here all ASCII punctuation becomes
 * a numeric entity, which Markdown and HTML both show literally and never treat as syntax;
 * the plain-text part of the mail decodes it again. Use it as {{ MailText::plain(...) }}.
 */
final class MailText
{
    public static function plain(?string $value): Htmlable
    {
        // One line only: a line break could start a new Markdown block.
        $line = trim((string) preg_replace('/\s+/u', ' ', mb_scrub((string) $value, 'UTF-8')));

        return new HtmlString((string) preg_replace_callback(
            '/[!-\/:-@\[-`{-~]/',
            fn (array $match) => '&#'.ord($match[0]).';',
            $line,
        ));
    }
}
