<?php

namespace App\Console\Commands;

use App\Services\ArticleWorkflowService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('articles:publish-scheduled')]
#[Description('Terbitkan artikel terjadwal yang waktunya sudah tiba')]
class PublishScheduledArticles extends Command
{
    public function handle(ArticleWorkflowService $workflow): int
    {
        $count = $workflow->publishDueScheduled();

        $this->info("{$count} artikel diterbitkan.");

        return self::SUCCESS;
    }
}
