<?php

namespace App\Console\Commands;

use App\Services\ContributorRegistrationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('contributors:prune-unverified')]
#[Description('Hapus pendaftar kontributor yang tidak memverifikasi email dalam 7 hari')]
class PruneUnverifiedContributors extends Command
{
    public function handle(ContributorRegistrationService $registrations): int
    {
        $this->info("{$registrations->pruneUnverified()} pendaftar dihapus.");

        return self::SUCCESS;
    }
}
