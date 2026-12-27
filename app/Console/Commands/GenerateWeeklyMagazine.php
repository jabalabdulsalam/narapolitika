<?php

namespace App\Console\Commands;

use App\Services\MagazineService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('magazine:generate')]
#[Description('Buat draf majalah mingguan untuk minggu lalu')]
class GenerateWeeklyMagazine extends Command
{
    public function handle(MagazineService $magazines): int
    {
        $issue = $magazines->generate(now()->subWeek()->startOfWeek());

        $this->info($issue ? "Draf dibuat: {$issue->title}" : 'Tidak ada edisi baru (sudah ada atau tidak ada artikel).');

        return self::SUCCESS;
    }
}
