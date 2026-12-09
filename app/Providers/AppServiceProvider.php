<?php

namespace App\Providers;

use App\Filament\Livewire\StoreSwitcher;
use App\Modules\Cart\Application\CartStore;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Collection;
use App\Modules\Catalog\Infrastructure\Models\GarmentSize;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\ProductImage;
use App\Modules\Catalog\Infrastructure\Models\ProductVariant;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceIssuer;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceLine;
use App\Modules\Orders\Infrastructure\Models\Order;
use App\Modules\Orders\Infrastructure\Models\OrderEvent;
use App\Modules\Orders\Infrastructure\Models\OrderLine;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Infrastructure\Models\Payment;
use App\Modules\Payments\Infrastructure\Models\Refund;
use App\Modules\Promotions\Infrastructure\Models\Coupon;
use App\Modules\Promotions\Infrastructure\Models\CouponRedemption;
use App\Modules\Returns\Infrastructure\Models\ReturnLine;
use App\Modules\Returns\Infrastructure\Models\ReturnRequest;
use App\Modules\Shipping\Infrastructure\Models\Carrier;
use App\Modules\Shipping\Infrastructure\Models\RateBand;
use App\Modules\Shipping\Infrastructure\Models\ZoneRate;
use App\Modules\Stores\Contracts\Events\ArtistNoticeSent;
use App\Modules\Stores\Contracts\Events\ArtistNoticeUpdated;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Modules\Stores\Infrastructure\Models\ArtistMember;
use App\Modules\Stores\Infrastructure\Models\ArtistNotice;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Ai\Drivers\NullTextGenerator;
use App\Platform\Ai\Drivers\OpenAiCompatibleTextGenerator;
use App\Platform\Ai\TextGenerator;
use App\Platform\Artists\SendNoticeEmails;
use App\Platform\Backup\Backup;
use App\Platform\Install\EnvFile;
use App\Platform\Install\InstallState;
use App\Platform\Legal\LegalDocument;
use App\Platform\Legal\LegalGenerator;
use App\Platform\Mail\SmtpSettings;
use App\Platform\Minimedia\MinimediaStatement;
use App\Platform\Payments\RedsysSettings;
use App\Platform\Pdf\DompdfRenderer;
use App\Platform\Pdf\PdfRenderer;
use App\Platform\Security\SecurityEvent;
use App\Platform\Security\SecurityListeners;
use App\Policies\ArtistContentPolicy;
use App\Policies\ArtistNoticePolicy;
use App\Policies\CatalogPolicy;
use App\Policies\SuperadminOnlyPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Proveedor de IA según config/ai.php (contrato propio con driver).
        $this->app->singleton(TextGenerator::class, fn (): TextGenerator => match (config('ai.driver')) {
            'openai' => new OpenAiCompatibleTextGenerator((array) config('ai.openai')),
            default => new NullTextGenerator,
        });

        // Instalador web (ADR 0030): el .env y la marca «instalado».
        $this->app->singleton(EnvFile::class, fn (): EnvFile => new EnvFile(base_path('.env')));
        $this->app->singleton(InstallState::class, fn (): InstallState => new InstallState(storage_path('app/instalado')));

        // Documentos PDF del panel (fabricación, albaranes e informes).
        $this->app->bind(PdfRenderer::class, DompdfRenderer::class);
    }

    public function boot(): void
    {
        Livewire::component('store-switcher', StoreSwitcher::class);

        // Datos del correo SMTP escritos en «Ajustes → Correo» (ADR 0029): antes de crear el correo.
        $smtpApplied = false;
        $this->app->beforeResolving('mail.manager', function () use (&$smtpApplied): void {
            if (! $smtpApplied) {
                $smtpApplied = true;
                SmtpSettings::apply();
            }
        });

        // Datos del TPV de Redsys escritos en «Ajustes → Pagos» (ADR 0027): antes de crear la pasarela.
        $redsysApplied = false;
        $this->app->beforeResolving(PaymentGateway::class, function () use (&$redsysApplied): void {
            if (! $redsysApplied) {
                $redsysApplied = true;
                RedsysSettings::apply();
            }
        });

        // En desarrollo y en las pruebas, error ante consultas N+1 o atributos inexistentes.
        Model::shouldBeStrict($this->app->isLocal() || $this->app->runningUnitTests());

        // Artistas, tiendas, usuarios, envíos, pedidos y pagos: solo superadministradores
        // (el gestor de catálogo no ve datos de clientes ni de cobros).
        foreach ([Artist::class, Store::class, User::class, Carrier::class, ZoneRate::class, RateBand::class, Backup::class, Order::class, OrderLine::class, OrderEvent::class, Payment::class, Refund::class, ReturnRequest::class, ReturnLine::class, Invoice::class, InvoiceLine::class, InvoiceIssuer::class, SecurityEvent::class, LegalDocument::class, Coupon::class, CouponRedemption::class, MinimediaStatement::class] as $model) {
            Gate::policy($model, SuperadminOnlyPolicy::class);
        }

        // Catálogo de todas las tiendas: superadministradores y gestores de catálogo.
        foreach ([BaseGarment::class, GarmentSize::class, Product::class, ProductVariant::class, ProductImage::class, Collection::class] as $model) {
            Gate::policy($model, CatalogPolicy::class);
        }

        // Avisos de artistas (ADR 0023): cada artista los suyos; el superadmin, todos.
        Gate::policy(ArtistNotice::class, ArtistNoticePolicy::class);

        // Espacio del artista (ADR 0032): gira, noticias y fotos de cada artista, que revisa el equipo.
        Gate::policy(TourDate::class, ArtistContentPolicy::class);
        Gate::policy(ArtistPost::class, ArtistContentPolicy::class);
        Gate::policy(ArtistMember::class, SuperadminOnlyPolicy::class);
        Event::listen(ArtistNoticeSent::class, [SendNoticeEmails::class, 'sent']);
        Event::listen(ArtistNoticeUpdated::class, [SendNoticeEmails::class, 'updated']);

        // Registro de seguridad: accesos y cambios en las cuentas (las acciones del panel se anotan en cada acción).
        SecurityListeners::register();

        // Textos legales de cada tienda: al crearla o cambiar su nombre o dirección (si ya se generaron los de Clave de Alma).
        Store::saved(function (Store $store): void {
            if (($store->wasRecentlyCreated || $store->wasChanged(['name', 'subdomain', 'artist_id'])) && LegalDocument::query()->exists()) {
                app(LegalGenerator::class)->generateFor($store->loadMissing('artist'));
            }
        });

        // Número de piezas de la cesta en la cabecera de todas las tiendas y de la matriz.
        View::composer(['storefront.market', 'storefront.designs.*.layout', 'checkout.*'], function ($view): void {
            $view->with('cartCount', app(CartStore::class)->count());
        });
    }
}
