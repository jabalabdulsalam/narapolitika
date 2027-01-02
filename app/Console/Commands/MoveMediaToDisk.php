<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\PublicCacheService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('media:move {from=public} {to=r2}')]
#[Description('Salin semua file media ke disk lain (mis. R2) dan arahkan data serta isi artikel ke sana')]
class MoveMediaToDisk extends Command
{
    public function handle(PublicCacheService $cache): int
    {
        [$from, $to] = [Storage::disk($this->argument('from')), Storage::disk($this->argument('to'))];
        $copied = 0;

        // Copies every file, not only media rows: imported articles reference files that have no row.
        foreach ($from->allFiles() as $path) {
            if (! $to->exists($path)) {
                $to->writeStream($path, $from->readStream($path));
                $copied++;
            }
        }

        $targetUrl = rtrim($to->url(''), '/').'/';
        $sourceUrl = rtrim($from->url(''), '/');
        $sourcePath = rtrim((string) parse_url($sourceUrl, PHP_URL_PATH), '/');
        $pattern = '#(["\'(])(?:'.preg_quote($sourceUrl, '#').'|'.preg_quote($sourcePath, '#').')/#';

        DB::transaction(function () use ($targetUrl, $sourcePath, $pattern): void {
            Media::query()->where('disk', $this->argument('from'))->update(['disk' => $this->argument('to')]);

            foreach (['articles', 'pages'] as $table) {
                DB::table($table)->where('content', 'like', '%'.$sourcePath.'/%')->pluck('content', 'id')
                    ->each(fn (string $content, int $id) => DB::table($table)->where('id', $id)->update(['content' => (string) preg_replace($pattern, '$1'.$targetUrl, $content)]));
            }
        });

        $cache->flush();
        $this->info("{$copied} file disalin ke disk {$this->argument('to')}. File lama tidak dihapus.");

        return self::SUCCESS;
    }
}
