<?php

namespace App\Console\Commands;

use App\Modules\Catalog\Infrastructure\Models\ProductImage;
use App\Storefront\Photo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MakePhotoCopiesCommand extends Command
{
    protected $signature = 'fotos:miniaturas {--max=300 : Copias nuevas por ejecución}';

    protected $description = 'Prepara las copias pequeñas de las fotos del catálogo y borra las de fotos que ya no existen.';

    public function handle(): int
    {
        if (config('filesystems.disks.public.driver') !== 'local') {
            return self::SUCCESS;
        }
        $disk = Storage::disk('public');
        $made = 0;
        $keep = [];

        foreach (ProductImage::query()->distinct()->pluck('path') as $path) {
            foreach (Photo::WIDTHS as $width) {
                $target = Photo::path($width, (string) $path);
                $keep[$target] = true;
                if ($made < (int) $this->option('max') && ! $disk->exists($target) && Photo::make($width, (string) $path)) {
                    $made++;
                }
            }
        }

        $old = array_values(array_filter($disk->allFiles(Photo::FOLDER), fn (string $file): bool => ! isset($keep[$file]) && ! str_ends_with($file, '.tmp')));
        $disk->delete($old);
        $this->info("Copias nuevas: {$made}. Borradas: ".count($old).'.');

        return self::SUCCESS;
    }
}
