{{--
    FICHA DE ARTÍCULO (común a todas las tiendas, ADR 0033). Es el formato de venta de
    «Farruquito · Fichas de producto»: la primera foto en grande y las demás en cuadrícula, colección, nombre, precio,
    color, talla, «Añadir a la cesta», corte y modelo, garantías y desplegables
    (Descripción · Composición y cuidados · Envíos y devoluciones), «Comprar el look»
    (ADR 0036) y «También te puede gustar». En el móvil, el botón de compra va fijo abajo.
    Los colores y letras son los de cada diseño (variables --sf-*). Variables: $item, $store.
    Precio, rebaja, tallas disponibles y colores vienen calculados de StoreCatalog.
--}}
@php
    $firstColor = $item['colors'][0]['name'] ?? null;
    $garment = $item['garment'];
    $hasGuide = $garment && count($garment['sizes']) > 0;
    $collection = $item['collections'][0]['name'] ?? null;
    // Debajo del botón, como en el formato: el corte y lo que lleva el modelo de las fotos.
    $fitNote = trim(implode(' ', array_filter([
        $garment && $garment['fit'] ? 'Corte '.\Illuminate\Support\Str::lower($garment['fit']).'.' : null,
        $item['model_info'],
        $item['sizes'] === [] ? 'Talla única.' : null,
    ])));
@endphp
<section class="sf-product" data-product>
    <div class="sf-wrap">
        <nav class="sf-crumbs" aria-label="Estás en">
            <a href="{{ route('market') }}">Inicio</a>
            <span aria-hidden="true">/</span><a href="{{ \App\Storefront\Urls::home($store) }}">{{ $store->name }}</a>
            @foreach ($item['collections'] as $c)
                <span aria-hidden="true">/</span><a href="{{ $c['url'] }}">{{ $c['name'] }}</a>
            @endforeach
            <span aria-hidden="true">/</span><span aria-current="page">{{ $item['name'] }}</span>
        </nav>

        <div class="sf-product__grid">
            {{-- Todas las fotos a la vista, en cuadrícula (en el móvil, se deslizan). --}}
            <div @class(['sf-gallery', 'sf-gallery--single' => count($item['images']) === 1]) aria-label="Fotos de {{ $item['name'] }}">
                @foreach ($item['images'] as $k => $image)
                    <figure class="sf-shot" data-shot data-color="{{ $image['color'] }}">
                        <img src="{{ $image['url'] }}" {{ \App\Storefront\Photo::attributes($image['url'], $k === 0 ? '(min-width: 900px) 60vw, 100vw' : '(min-width: 900px) 30vw, 100vw') }} alt="{{ $image['alt'] }}" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    </figure>
                @endforeach
            </div>

            <div class="sf-buy">
                <p class="sf-label sf-buy__eyebrow">{{ $store->name }}@if ($collection) · Colección {{ $collection }}@endif</p>
                <h1 class="sf-buy__title" data-title>{{ $item['name'] }}</h1>

                <div class="sf-buy__price">
                    <div data-price>
                        @include('storefront.partials.price', ['price' => $item['price'], 'discount' => $item['before'] ? ['before' => $item['before'], 'percent' => $item['percent']] : null])
                    </div>
                    <span class="sf-buy__tax">IVA incluido</span>
                </div>

                @if (count($item['colors']) > 0)
                    <div class="sf-option">
                        <p class="sf-option__head"><span>Color: <strong data-color-name>{{ $firstColor }}</strong></span></p>
                        <div class="sf-swatches" role="group" aria-label="Elige color">
                            @foreach ($item['colors'] as $color)
                                <button class="sf-swatch" type="button" data-color="{{ $color['name'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $color['name'] }}" title="{{ $color['name'] }}"
                                    style="{{ $color['swatch'] ? "background-image:url('{$color['swatch']}')" : 'background:'.($color['hex'] ?? '#999') }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sf-option">
                    @if ($item['sizes'] !== [])
                        <p class="sf-option__head">
                            <span>Talla: <strong data-size-name>Selecciona una talla</strong></span>
                            @if ($hasGuide)
                                <button class="sf-link" type="button" data-open-guide>Guía de tallas</button>
                            @endif
                        </p>
                        <div class="sf-sizes" role="group" aria-label="Elige talla">
                            @foreach ($item['sizes'] as $size)
                                <button class="sf-size" type="button" data-size="{{ $size }}" aria-pressed="false">{{ $size }}</button>
                            @endforeach
                        </div>
                    @else
                        <p class="sf-option__head"><span>Talla: <strong>Talla única</strong></span></p>
                        <div class="sf-sizes"><span class="sf-size sf-size--only" aria-hidden="true">Talla única</span></div>
                    @endif
                </div>

                @if ($item['sold_out'] ?? false)
                    <p class="sf-soldout-note" role="status"><strong>Agotado.</strong> Ahora mismo no se puede comprar; vuelve pronto.</p>
                @endif
                <p class="sf-stock" data-stock aria-live="polite"></p>
                <form class="sf-add-form" method="post" action="{{ route('cart.add') }}" data-add-form>
                    @csrf
                    <input type="hidden" name="variant_id" value="" data-variant-input>
                    <input type="hidden" name="quantity" value="1">
                    <button class="sf-add" type="submit" data-add disabled>{{ $item['sizes'] !== [] ? 'Elige una talla' : 'Añadir a la cesta' }}</button>
                </form>
                <p class="sf-added" data-add-message aria-live="polite" @if (! session('cart.added') && ! session('cart.error')) hidden @endif>
                    {{ session('cart.added') ?? session('cart.error') }} <a href="{{ route('cart.show') }}">Ver la cesta</a>
                </p>
                @if ($fitNote !== '')
                    <p class="sf-fit">{{ $fitNote }}</p>
                @endif

                <ul class="sf-assure">
                    <li><strong>Fabricado bajo pedido</strong> · {{ $item['ready_in'] }}</li>
                    <li>Envío a España y Portugal · {{ $item['personalized'] ? 'Pieza personalizada: sin devolución, salvo defecto' : 'Devolución en 14 días' }}</li>
                    <li>Pago con tarjeta, Bizum, Apple Pay o Google Pay</li>
                </ul>

                {{-- Desplegables: Descripción (abierta) · Composición y cuidados · Envíos y devoluciones. --}}
                <div class="sf-accordion">
                    <details open>
                        <summary>Descripción</summary>
                        <div class="sf-accordion__body sf-desc">
                            @if ($item['description'])
                                {!! $item['description'] !!}
                            @else
                                <p>{{ $item['name'] }}{{ $garment ? ' · '.$garment['name'] : '' }}, merchandising oficial de {{ $store->name }}.</p>
                            @endif
                        </div>
                    </details>
                    <details>
                        <summary>Composición y cuidados</summary>
                        <div class="sf-accordion__body">
                            <ul class="sf-facts">
                                @if ($garment && $garment['composition'])<li><span>Composición</span><span>{{ $garment['composition'] }}</span></li>@endif
                                @if ($garment && $garment['material'])<li><span>Tejido</span><span>{{ $garment['material'] }}</span></li>@endif
                                @if ($garment && $garment['fit'])<li><span>Corte</span><span>{{ $garment['fit'] }}</span></li>@endif
                                @if ($item['sizes'] !== [])<li><span>Tallas</span><span>{{ implode(', ', $item['sizes']) }}</span></li>@endif
                                @if ($garment && $garment['care'])<li><span>Cuidados</span><span>{{ $garment['care'] }}</span></li>@endif
                                @if ($garment && $garment['origin'])<li><span>Fabricado en</span><span>{{ $garment['origin'] }}</span></li>@endif
                            </ul>
                            @if ($hasGuide)
                                <button class="sf-link" type="button" data-open-guide>Ver la guía de tallas</button>
                            @endif
                        </div>
                    </details>
                    <details>
                        <summary>Envíos y devoluciones</summary>
                        <div class="sf-accordion__body">
                            <p>Cada pieza se fabrica para ti: {{ $item['ready_in'] }}. Después sale con la empresa de transporte de tu destino; verás el precio del envío en la cesta antes de pagar.</p>
                            <p>{{ $item['personalized'] ? 'Al ser una pieza personalizada no admite devolución, salvo defecto.' : 'Tienes 14 días desde la entrega para devolverla desde la página de tu pedido.' }}
                                <a href="{{ \App\Storefront\Urls::legal($store, 'envios-y-devoluciones') }}">Envíos y devoluciones</a></p>
                        </div>
                    </details>
                </div>
            </div>
        </div>

        @include('storefront.partials.look')

        @if (($related ?? []) !== [])
            <section class="sf-related" aria-labelledby="sf-related-title">
                <h2 class="sf-display" id="sf-related-title">También te puede gustar</h2>
                <div class="sf-grid">
                    @foreach ($related as $k => $card)
                        @include('storefront.partials.card', ['card' => $card, 'k' => $k])
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Móvil: precio y botón siempre a mano mientras el principal no está en pantalla. --}}
    @unless ($item['sold_out'] ?? false)
        <div class="sf-buybar" data-buybar hidden>
            <span class="sf-buybar__price" data-buybar-price></span>
            <button class="sf-add" type="button" data-buybar-button>{{ $item['sizes'] !== [] ? 'Elige una talla' : 'Añadir a la cesta' }}</button>
        </div>
    @endunless

    @if ($hasGuide)
        <dialog class="sf-dialog" id="sf-size-guide" aria-labelledby="sf-size-guide-title">
            <button class="sf-dialog__close" type="button" data-close-guide aria-label="Cerrar">×</button>
            <h2 class="sf-display" id="sf-size-guide-title">Guía de tallas</h2>
            <p class="sf-label" style="margin:0 0 14px">{{ $garment['name'] }} · medidas en cm, en plano</p>
            <table class="sf-table">
                <thead><tr><th>Talla</th><th>Ancho de pecho</th><th>Largo</th><th>Manga</th></tr></thead>
                <tbody>
                    @foreach ($garment['sizes'] as $row)
                        <tr><td>{{ $row['size'] }}</td><td>{{ $row['chest'] ?? '—' }}</td><td>{{ $row['length'] ?? '—' }}</td><td>{{ $row['sleeve'] ?? '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($garment['note'])
                <p class="sf-note" style="text-align:left">{{ $garment['note'] }}</p>
            @endif
        </dialog>
    @endif

    <script type="application/json" id="sf-product-data">@json(['name' => $item['name'], 'variants' => $item['variants'], 'colors' => $item['colors']])</script>
</section>
