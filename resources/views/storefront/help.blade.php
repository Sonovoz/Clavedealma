{{--
    Ayuda de Clave de Alma. Dice lo mismo que los textos legales (resources/views/legal),
    en lenguaje claro: si cambias una regla aquí, cámbiala también allí.
--}}
@extends('checkout.layout', ['step' => 0])

@section('content')
    <article class="co-legal co-help">
        <h1 class="co-h1">Ayuda</h1>
        <nav class="co-help__nav" aria-label="Temas de ayuda">
            <a href="#envios">Envíos</a><a href="#fabricacion">Fabricación</a><a href="#devoluciones">Devoluciones</a><a href="#pago">Pago</a><a href="#pedido">Tu pedido</a>
        </nav>

        <div class="co-legal__body">
            <h2 id="envios">Envíos</h2>
            <p>Enviamos a España y Portugal. El precio depende del destino y del peso del pedido. Lo ves antes de pagar, con tu código postal.</p>
            @if ($shipping !== [])
                <table>
                    <thead><tr><th scope="col">Destino</th><th scope="col">Desde</th><th scope="col">Gratis</th><th scope="col">Entrega</th></tr></thead>
                    <tbody>
                        @foreach ($shipping as $zone)
                            <tr><td>{{ $zone['zone'] }}</td><td>{{ $zone['from'] }}</td><td>{{ $zone['free'] ? 'Pedidos desde '.$zone['free'] : '—' }}</td><td>{{ $zone['days'] }} días laborables</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p>El plazo de entrega empieza cuando la pieza está fabricada.</p>
            @endif

            <h2 id="fabricacion">Fabricación bajo pedido</h2>
            <p>Las piezas se fabrican cuando las compras. El plazo de cada una está en su ficha. Si el pedido lleva varias, sale todo junto cuando están listas.</p>

            <h2 id="devoluciones">Devoluciones</h2>
            <p>Tienes <strong>14 días naturales desde la entrega</strong> para devolver las piezas no personalizadas.</p>
            <ol>
                <li>Abre tu pedido con el enlace «Ver mi pedido» de tus emails y pulsa <strong>Devolver piezas</strong>.</li>
                <li>Te enviamos por email las instrucciones para mandarnos el paquete.</li>
                <li>Cuando lo revisamos, te devolvemos el dinero al mismo medio de pago.</li>
            </ol>
            <p>El envío de vuelta corre de tu cuenta, salvo que la pieza llegue con un defecto o no sea la que pediste. Las piezas personalizadas solo se devuelven si tienen un defecto.</p>

            <h2 id="pago">Pago</h2>
            <p>Puedes comprar en varias tiendas y pagar una sola vez. Al finalizar la compra ves los métodos de pago disponibles. Clave de Alma no ve ni guarda los datos de tu tarjeta.</p>

            <h2 id="pedido">Tu pedido</h2>
            <p>Cuando el pedido sale, te enviamos un email con el número de seguimiento. También puedes verlo en la página de tu pedido o en <a href="{{ route('account.show') }}">Mi cuenta</a>.</p>
            <p>Más detalle en <a href="{{ route('legal', 'envios-y-devoluciones') }}">Envíos y devoluciones</a> y en las <a href="{{ route('legal', 'condiciones-de-venta') }}">Condiciones de venta</a>.</p>
        </div>
    </article>
@endsection
