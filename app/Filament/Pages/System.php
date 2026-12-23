<?php

namespace App\Filament\Pages;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Platform\ApplyUpdate;
use App\Platform\Install\SampleStore;
use App\Platform\Monitoring\ErrorAlerts;
use App\Platform\Security\SecurityEventType;
use App\Platform\Security\SecurityLog;
use App\Platform\Settings\Settings;
use App\Platform\SystemStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/**
 * Página "Sistema": estado técnico y herramientas de actualización.
 * Solo para superadministradores.
 */
class System extends Page
{
    protected string $view = 'filament.pages.system';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Herramientas';

    protected static ?string $navigationLabel = 'Estado del sistema';

    protected static ?string $title = 'Sistema';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'sistema';

    /** @var list<array{step: string, ok: bool, output: string}> */
    public array $lastUpdate = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $status = app(SystemStatus::class);

        return [
            'version' => $status->version(),
            'environment' => app()->environment(),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'databaseOk' => $status->databaseIsReachable(),
            'pendingMigrations' => $status->pendingMigrations(),
            'storageLinked' => $status->storageIsLinked(),
            'storageWritable' => $status->storageIsWritable(),
            'maintenance' => $status->isInMaintenance(),
            'drivers' => $status->drivers(),
            'errorAlerts' => ErrorAlerts::enabled(),
            'scheduleLastRun' => ($last = Settings::get('schedule.last_run')) ? Carbon::parse((string) $last) : null,
            'errorEmail' => ErrorAlerts::recipient(),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyUpdate')
                ->label('Aplicar actualización')
                ->icon(Heroicon::OutlinedArrowPath)
                ->requiresConfirmation()
                ->modalDescription('Ejecuta las migraciones pendientes y regenera cachés. Haz antes una copia de la base de datos.')
                ->action(function (ApplyUpdate $applyUpdate): void {
                    $this->lastUpdate = $applyUpdate(auth()->id());
                    $failed = collect($this->lastUpdate)->contains(fn (array $r): bool => ! $r['ok']);
                    SecurityLog::record(SecurityEventType::UpdateApplied, $failed ? 'Actualización aplicada con errores.' : 'Actualización aplicada.');

                    $notification = Notification::make();
                    $failed
                        ? $notification->title('La actualización terminó con errores')->danger()
                        : $notification->title('Actualización aplicada')->success();
                    $notification->send();
                }),

            Action::make('sampleStore')
                ->label(fn (): string => SampleStore::exists() ? 'Actualizar la tienda de ejemplo Farruquito' : 'Crear la tienda de ejemplo Farruquito')
                ->icon(Heroicon::OutlinedBuildingStorefront)
                ->color('gray')
                ->visible(fn (): bool => SampleStore::available())
                ->requiresConfirmation()
                ->modalDescription(fn (): string => SampleStore::exists()
                    ? 'Vuelve a cargar los artículos, precios y fotos de ejemplo que trae esta versión. Lo que se haya cambiado a mano en esos artículos se sustituye. No duplica nada. Puede tardar un minuto.'
                    : 'Crea la tienda Farruquito, PUBLICADA, con sus colecciones y artículos de ejemplo (precios de ejemplo). Solo mientras la web está en pruebas. Para ocultarla después: Tiendas → Farruquito → Estado.')
                ->action(function (SampleStore $sampleStore): void {
                    $update = SampleStore::exists();
                    try {
                        $sampleStore->create();
                        SecurityLog::record(SecurityEventType::SampleStoreCreated, $update ? 'Tienda de ejemplo Farruquito actualizada.' : 'Tienda de ejemplo Farruquito creada y publicada.');
                        Notification::make()->title($update ? 'Tienda Farruquito actualizada' : 'Tienda Farruquito creada')->body('Ya se ve en '.url('/'.SampleStore::KEY).'.')->success()->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title($update ? 'No se ha podido actualizar la tienda' : 'No se ha podido crear la tienda')->body(Str::limit($e->getMessage(), 300))->danger()->persistent()->send();
                    }
                }),

            Action::make('testErrorAlert')
                ->label('Enviar un aviso de prueba')
                ->icon(Heroicon::OutlinedBellAlert)
                ->color('gray')
                ->visible(fn (): bool => ErrorAlerts::enabled())
                ->requiresConfirmation()
                ->modalDescription(fn (): string => 'Envía a '.ErrorAlerts::recipient().' un email como el de un error, para comprobar que el correo del servidor funciona.')
                ->action(function (): void {
                    try {
                        ErrorAlerts::test();
                        Notification::make()->title('Aviso de prueba enviado')->body('Mira la bandeja de entrada (y la de spam) de '.ErrorAlerts::recipient().'.')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('No se ha podido enviar')->body('Revisa el correo (MAIL_*) del .env: '.Str::limit($e->getMessage(), 200))->danger()->persistent()->send();
                    }
                }),

            Action::make('maintenanceOn')
                ->label('Activar mantenimiento')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('La web pública mostrará un aviso de mantenimiento. El panel sigue accesible.')
                ->visible(fn (): bool => ! app()->isDownForMaintenance())
                ->action(function (): void {
                    Artisan::call('down', ['--retry' => 60]);
                    SecurityLog::record(SecurityEventType::Maintenance, 'Modo mantenimiento activado.');
                    Notification::make()->title('Modo mantenimiento activado')->warning()->send();
                }),

            Action::make('maintenanceOff')
                ->label('Desactivar mantenimiento')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('success')
                ->visible(fn (): bool => app()->isDownForMaintenance())
                ->action(function (): void {
                    Artisan::call('up');
                    SecurityLog::record(SecurityEventType::Maintenance, 'Modo mantenimiento desactivado.');
                    Notification::make()->title('La web vuelve a estar disponible')->success()->send();
                }),
        ];
    }
}
