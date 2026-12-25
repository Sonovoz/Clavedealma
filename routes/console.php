<?php

use App\Platform\Backup\BackupSchedule;
use App\Platform\Settings\Settings;
use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas. En Hostinger las lanza el cron de cada minuto
| (php artisan schedule:run) y en Docker el contenedor «scheduler».
*/

// Copias de seguridad: frecuencia y hora elegidas en el panel (Administración → Copias de seguridad).
if (Settings::ready()) {
    // Latido: «Estado del sistema» dice cuándo corrieron las tareas por última vez (ADR 0030).
    Schedule::call(fn () => Settings::put('schedule.last_run', now()->toIso8601String()))->everyMinute()->name('latido');

    Schedule::command('copias:crear --programada')
        ->cron(BackupSchedule::cron())
        ->timezone((string) config('clavedealma.backups.timezone'))
        ->withoutOverlapping(120);

    // Aviso si la última copia buena es demasiado antigua (por ejemplo, si el cron dejó de funcionar).
    Schedule::command('copias:revisar')->dailyAt('09:10')->timezone((string) config('clavedealma.backups.timezone'));
}

// Pedidos sin pagar: se cancelan pasado el tiempo de espera (clavedealma.shop.pending_minutes).
Schedule::command('pedidos:cancelar-caducados')->everyFifteenMinutes()->withoutOverlapping();

// Copias pequeñas de las fotos nuevas del catálogo (ADR 0038), antes de que las pida un cliente.
Schedule::command('fotos:miniaturas')->everyFifteenMinutes()->withoutOverlapping();

// robots.txt: por si cambia SEO_INDEXING o alguien borra el archivo (docs/seo).
Schedule::command('seo:robots')->hourly()->withoutOverlapping();

// Veri*Factu: reenvía a la AEAT los registros pendientes (no hace nada si el envío no está configurado).
Schedule::command('verifactu:enviar')->hourly()->withoutOverlapping();

// Registro de seguridad: se borra lo que pasa del plazo de conservación (RGPD).
// Comisión de Minimedia (ADR 0029): el día 1 cierra y envía el mes anterior; si el email
// falló, lo reintenta los días siguientes.
Schedule::command('minimedia:cierre')->dailyAt('08:20')->timezone('Europe/Madrid')->withoutOverlapping();

Schedule::command('seguridad:purgar')->dailyAt('03:40')->timezone('Europe/Madrid');
