<?php

namespace App\Console\Commands;

use App\Storefront\Seo\RobotsFile;
use Illuminate\Console\Command;

class WriteRobotsCommand extends Command
{
    protected $signature = 'seo:robots';

    protected $description = 'Deja al día public/robots.txt, lo que pueden mirar los buscadores';

    public function handle(): int
    {
        $robots = RobotsFile::saved();
        $changed = $robots->write();
        $this->info('robots.txt '.($changed ? 'actualizado' : 'ya estaba al día').': web '.($robots->open ? 'abierta' : 'cerrada').' a los buscadores.');

        return self::SUCCESS;
    }
}
