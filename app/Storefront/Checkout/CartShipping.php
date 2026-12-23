<?php

namespace App\Storefront\Checkout;

use App\Modules\Cart\Contracts\PricedCart;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Promotions\Contracts\CouponResult;
use App\Modules\Shipping\Contracts\ShippingQuote;
use App\Modules\Shipping\Contracts\ShippingQuoter;
use App\Support\Money;

/**
 * El envío del carrito, siempre calculado en el servidor: lo usan el carrito, «Tu pedido»
 * y el precio que pide la página al escribir la dirección. Mientras no se sabe el destino
 * se enseña el de la península, marcado como estimado; el que se cobra es el de la dirección.
 */
final class CartShipping
{
    private const SESSION = 'cart.destination';

    public function __construct(private readonly ShippingQuoter $shipping) {}

    /**
     * @return array{0: ?ShippingQuote, 1: ?string} precio, o el motivo por el que no enviamos
     */
    public function quote(PricedCart $cart, string $country, string $postalCode): array
    {
        $zone = $this->shipping->zoneFor($country, $postalCode);
        if ($zone === null || in_array($zone->value, (array) config('clavedealma.shop.blocked_zones', []), true)) {
            return [null, $zone === null ? 'Todavía no enviamos a ese país.' : 'Todavía no enviamos a '.$zone->label().'.'];
        }

        $quote = $this->shipping->quote($zone, $cart->weightGrams(), $cart->subtotalCents());

        return $quote === null ? [null, 'Todavía no enviamos a '.$zone->label().'.'] : [$quote, null];
    }

    /**
     * Filas «Envío» y «Total» listas para pintar.
     *
     * @return array{ok: bool, message: ?string, shipping: ?string, zone: string, estimated: bool, delivery: ?string, total: string, total_cents: int}
     */
    public function totals(PricedCart $cart, ?CouponResult $coupon, string $country, string $postalCode): array
    {
        [$quote, $error] = $this->quote($cart, $country, $postalCode);
        $estimated = self::estimated($country, $postalCode);
        $total = $cart->subtotalCents() - ($coupon !== null && $coupon->ok() ? $coupon->discountCents() : 0);

        if ($quote === null) {
            return [
                'ok' => false, 'message' => $estimated ? 'Se calcula con tu dirección' : $error, 'shipping' => null, 'zone' => '',
                'estimated' => $estimated, 'delivery' => null, 'total' => Money::fromCents($total)->format(), 'total_cents' => $total,
            ];
        }

        $quote = CartDiscount::shipping($quote, $coupon);
        $total += $quote->priceCents;

        return [
            'ok' => true,
            'message' => null,
            'shipping' => $quote->free ? 'Gratis' : Money::fromCents($quote->priceCents)->format(),
            'zone' => $quote->zone->label().($estimated ? ' (estimado)' : ''),
            'estimated' => $estimated,
            'delivery' => $quote->deliveryLabel(),
            'total' => Money::fromCents($total)->format(),
            'total_cents' => $total,
        ];
    }

    /** Guarda en la sesión el destino que ha escrito el cliente, para no volver a pedírselo. */
    public function remember(string $country, string $postalCode): void
    {
        if (isset(Countries::ALL[$country]) && ! self::estimated($country, $postalCode) && mb_strlen($postalCode) <= 12) {
            session()->put(self::SESSION, ['country' => $country, 'postal_code' => $postalCode]);
        }
    }

    /**
     * El destino escrito en esta visita; si no, la dirección de la cuenta; si no, España.
     *
     * @return array{country: string, postal_code: string}
     */
    public function destination(?User $user): array
    {
        $saved = session()->get(self::SESSION);
        if (is_array($saved)) {
            return ['country' => (string) $saved['country'], 'postal_code' => (string) $saved['postal_code']];
        }
        $address = $user?->address()->first();

        return ['country' => $address->country ?? 'ES', 'postal_code' => $address->postal_code ?? ''];
    }

    /** En España el precio depende del código postal: sin él completo, es una estimación. */
    private static function estimated(string $country, string $postalCode): bool
    {
        return $country === 'ES' && strlen((string) preg_replace('/\D/', '', $postalCode)) < 5;
    }
}
