<?php

use App\Modules\Cart\CartServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Inventory\InventoryServiceProvider;
use App\Modules\Invoicing\InvoicingServiceProvider;
use App\Modules\Orders\OrdersServiceProvider;
use App\Modules\Payments\PaymentsServiceProvider;
use App\Modules\Promotions\PromotionsServiceProvider;
use App\Modules\Returns\ReturnsServiceProvider;
use App\Modules\Shipping\ShippingServiceProvider;
use App\Modules\Stores\StoresServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\ArtistPanelProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    StoresServiceProvider::class,
    CatalogServiceProvider::class,
    InventoryServiceProvider::class,
    ShippingServiceProvider::class,
    CartServiceProvider::class,
    OrdersServiceProvider::class,
    PaymentsServiceProvider::class,
    ReturnsServiceProvider::class,
    PromotionsServiceProvider::class,
    InvoicingServiceProvider::class,
    AdminPanelProvider::class,
    ArtistPanelProvider::class,
];
