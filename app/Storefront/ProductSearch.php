<?php

namespace App\Storefront;

use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use Illuminate\Support\Str;

/**
 * Buscador de Clave de Alma: prendas de todas las tiendas publicadas por nombre, prenda,
 * color, colección, referencia o artista. Sin tildes ni mayúsculas, y sin distinguir
 * singular/plural ni género («camisetas negras» encuentra «Camiseta · Negro»).
 *
 * @phpstan-import-type Card from StoreCatalog
 */
final class ProductSearch
{
    public const MAX_LENGTH = 60;

    /** Palabras que no ayudan a encontrar nada. */
    private const SKIP = ['de', 'del', 'la', 'el', 'los', 'las', 'con', 'en', 'y', 'para', 'un', 'una'];

    /** @var list<array{card: Card, text: string}>|null */
    private ?array $index = null;

    public function __construct(private readonly StoreCatalog $catalog) {}

    /**
     * Artículos que contienen todas las palabras buscadas, en el orden de las tiendas
     * (acabados primero; camisetas y polos por delante).
     *
     * @return list<Card>
     */
    public function find(string $query): array
    {
        $words = $this->words($query);
        if ($words === []) {
            return [];
        }

        $found = array_filter($this->index(), function (array $entry) use ($words): bool {
            foreach ($words as $word) {
                if (! str_contains($entry['text'], ' '.$word)) {
                    return false;
                }
            }

            return true;
        });

        return array_column($found, 'card');
    }

    /**
     * Tipos de prenda a la venta, para sugerir búsquedas que siempre dan resultado.
     *
     * @return list<string>
     */
    public function suggestions(): array
    {
        $types = array_map(fn (array $e): string => (string) Str::before((string) $e['card']['garment'], ' '), $this->index());

        return array_values(array_unique(array_filter($types)));
    }

    /**
     * @return list<array{card: Card, text: string}>
     */
    private function index(): array
    {
        if ($this->index !== null) {
            return $this->index;
        }

        $this->index = [];
        foreach (Store::query()->where('status', StoreStatus::Published)->orderBy('published_at')->orderBy('id')->get() as $store) {
            $collections = $this->catalog->collections($store)->pluck('name', 'slug')->all();
            foreach ($this->catalog->cards($store) as $card) {
                $this->index[] = [
                    'card' => $card,
                    'text' => ' '.$this->plain(implode(' ', [
                        $card['name'], $card['garment'], $card['reference'], $store->name,
                        ...array_column($card['colors'], 'name'),
                        ...array_map(fn (string $slug): string => $collections[$slug] ?? '', $card['collections']),
                    ])),
                ];
            }
        }

        return $this->index;
    }

    /**
     * @return list<string>
     */
    private function words(string $query): array
    {
        $words = array_diff(array_filter(explode(' ', $this->plain(Str::limit($query, self::MAX_LENGTH, '')))), self::SKIP);

        return array_values(array_unique(array_map($this->stem(...), $words)));
    }

    /** Raíz sencilla: quita el plural y la vocal final de las palabras de 5 letras o más. */
    private function stem(string $word): string
    {
        if (strlen($word) < 5 || preg_match('/\d/', $word) === 1) {
            return $word;
        }

        return (string) preg_replace('/(?:[aeo]s|[aeos])$/', '', $word);
    }

    private function plain(string $text): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($text))));
    }
}
