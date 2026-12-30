<?php

namespace App\Console\Commands;

use App\Services\MagazineService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('magazine:generate')]
#[Description('Buat draf e-tabloid bulanan untuk bulan lalu')]
class GenerateMagazine extends Command
{
    public function handle(MagazineService $magazines): int
    {
        $issue = $magazines->generate($magazines->lastCompletedPeriodStart(now()));

        $this->info($issue ? "Draf dibuat: {$issue->title}" : 'Tidak ada edisi baru (sudah ada atau tidak ada artikel).');

        return self::SUCCESS;
    }
}
