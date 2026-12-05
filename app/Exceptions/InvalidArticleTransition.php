<?php

namespace App\Exceptions;

use App\Enums\ArticleStatus;
use DomainException;

class InvalidArticleTransition extends DomainException
{
    public static function between(ArticleStatus $from, ArticleStatus $to): self
    {
        return new self("Artikel berstatus \"{$from->label()}\" tidak bisa diubah menjadi \"{$to->label()}\".");
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
