<?php

namespace App\Http\Controllers\Checkout;

use App\Modules\Cart\Application\CartStore;
use App\Modules\Cart\Application\PriceCart;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Storefront\Checkout\CartDiscount;
use App\Storefront\Checkout\CartPresenter;
use App\Storefront\Checkout\CartShipping;
use App\Storefront\Checkout\Countries;
use App\Storefront\Seo\SeoBuilder;
use App\Storefront\StoreAccess;
use App\Storefront\StoreCatalog;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cesta única de Clave de Alma (artículos de cualquier tienda, un solo pago).
 */
class CartController
{
    public function __construct(private readonly CartStore $cart, private readonly PriceCart $price, private readonly CartDiscount $discount, private readonly CartShipping $shipping) {}

    public function show(Request $request, SeoBuilder $seo): View
    {
        $priced = ($this->price)($this->cart->lines(), StoreAccess::isStaff($request->user()));
        // Como WooCommerce: si el cupón ha dejado de valer, se quita y se dice por qué.
        $coupon = $this->discount->current($priced);
        if ($coupon !== null && ! $coupon->ok()) {
            $request->session()->now('cart.error', $coupon->error);
        }
        $row = CartDiscount::row($coupon);
        $user = $request->user();
        $destination = $this->shipping->destination($user instanceof User ? $user : null);

        return view('checkout.cart', [
            'seo' => $seo->checkout('Carrito'),
            'lines' => CartPresenter::lines($priced),
            'subtotal' => Money::fromCents($priced->subtotalCents())->format(),
            'coupon' => $row,
            'totalWithoutShipping' => Money::fromCents($priced->subtotalCents() - ($row['cents'] ?? 0))->format(),
            'destination' => $destination,
            'shipping' => $this->shipping->totals($priced, $coupon, $destination['country'], $destination['postal_code']),
            'count' => $priced->count(),
            'canCheckout' => ! $priced->isEmpty() && ! $priced->hasProblems(),
            'hasProblems' => $priced->hasProblems(),
            'countries' => Countries::ALL,
        ]);
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);
        $variantId = (int) $data['variant_id'];
        $quantity = (int) ($data['quantity'] ?? 1);

        // Se comprueba con el mismo cálculo que la cesta: a la venta, tienda visible y unidades.
        $check = ($this->price)([$variantId => $quantity], StoreAccess::isStaff($request->user()));
        $line = $check->lines[0] ?? null;
        $error = $line === null ? 'Este artículo no existe.' : ($line->quantity < 1 ? $line->problem : null);
        // Como WooCommerce: «“X” se ha añadido a tu carrito.»
        $added = $line === null ? '' : ($quantity > 1 ? "{$quantity} × «{$line->variant->productName}» se han añadido a tu carrito." : "«{$line->variant->productName}» se ha añadido a tu carrito.");

        if ($error === null) {
            $this->cart->add($variantId, $quantity);
        }

        if ($request->expectsJson()) {
            return response()->json(
                ['ok' => $error === null, 'message' => $error ?? $added, 'count' => $this->cart->count(), 'cart_url' => route('cart.show')],
                $error === null ? 200 : 422,
            );
        }

        return back()->with($error === null ? 'cart.added' : 'cart.error', $error ?? $added);
    }

    /**
     * «Comprar el look» (ADR 0036): varias prendas de una vez. O entran todas o ninguna.
     */
    public function addLook(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_ids' => ['required', 'array', 'max:'.StoreCatalog::LOOK],
            'variant_ids.*' => ['nullable', 'integer', 'min:0'],
        ]);
        // 0 = «Sin esta prenda».
        $ids = array_values(array_unique(array_filter(array_map(intval(...), $data['variant_ids']))));
        $check = ($this->price)(array_fill_keys($ids, 1), StoreAccess::isStaff($request->user()));

        $error = match (true) {
            $ids === [] => 'Elige la talla de al menos una prenda.',
            count($check->lines) < count($ids) => 'Una de las prendas ya no existe.',
            default => null,
        };
        foreach ($check->lines as $line) {
            $error ??= $line->problem === null ? null : "«{$line->variant->productName}»: {$line->problem}";
        }

        if ($error === null) {
            foreach ($ids as $id) {
                $this->cart->add($id, 1);
            }
        }
        $message = $error ?? (count($ids) === 1 ? 'La prenda se ha añadido a tu carrito.' : 'Las '.count($ids).' prendas se han añadido a tu carrito.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => $error === null, 'message' => $message, 'count' => $this->cart->count(), 'cart_url' => route('cart.show')], $error === null ? 200 : 422);
        }

        return back()->with($error === null ? 'look.added' : 'look.error', $message);
    }

    /**
     * «Actualizar carrito» (todas las cantidades a la vez), quitar una línea (×) o cambiar una sola.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['sometimes', 'array'],
            'quantities.*' => ['integer', 'min:0', 'max:10'],
            'remove' => ['sometimes', 'integer', 'min:1'],
            'variant_id' => ['sometimes', 'integer', 'min:1'],
            'quantity' => ['required_with:variant_id', 'integer', 'min:0', 'max:10'],
        ]);

        if (isset($data['remove'])) {
            $this->cart->set((int) $data['remove'], 0);

            return to_route('cart.show')->with('cart.updated', 'Producto eliminado del carrito.');
        }
        foreach ((array) ($data['quantities'] ?? []) as $variantId => $quantity) {
            $this->cart->set((int) $variantId, (int) $quantity);
        }
        if (isset($data['variant_id'])) {
            $this->cart->set((int) $data['variant_id'], (int) $data['quantity']);
        }

        return to_route('cart.show')->with('cart.updated', 'Carrito actualizado.');
    }

    /** «Aplicar cupón» (carrito y «Finalizar compra»), como en WooCommerce. */
    public function applyCoupon(Request $request): RedirectResponse
    {
        $code = (string) $request->validate(['coupon_code' => ['required', 'string', 'max:40']], ['coupon_code.required' => 'Escribe un código de cupón.'])['coupon_code'];
        $priced = ($this->price)($this->cart->lines(), StoreAccess::isStaff($request->user()));
        $result = $this->discount->apply($code, $priced);

        if (! $result->ok()) {
            return back()->with('cart.error', $result->error);
        }
        $this->cart->setCoupon($result->code);

        return back()->with('cart.updated', 'El código de cupón se ha aplicado correctamente.');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->setCoupon(null);

        return back()->with('cart.updated', 'Se ha quitado el cupón.');
    }
}
