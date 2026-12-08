<?php

namespace App\Services;

use Dom\HTMLDocument;

/**
 * Parses and serializes HTML fragments (article bodies) with the HTML5 parser.
 */
class HtmlFragment
{
    public static function parse(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);
    }

    public static function toHtml(HTMLDocument $document): string
    {
        return $document->body->innerHTML;
    }
}
