<?php

namespace App\Platform\Artists;

/**
 * Provincia de un pedido para «Mis ventas» (ADR 0032): sale de las dos primeras cifras del
 * código postal en España, y del país fuera. Solo se usa para sumar: nunca se enseña una
 * dirección, y las zonas con muy pocas ventas se agrupan en «Otras» (MIN_UNITS).
 */
final class SalesRegions
{
    /** Con menos unidades, la zona se agrupa para que nadie sea identificable. */
    public const MIN_UNITS = 3;

    public const OTHERS = 'Otras zonas';

    private const PROVINCES = [
        '01' => 'Álava', '02' => 'Albacete', '03' => 'Alicante', '04' => 'Almería', '05' => 'Ávila', '06' => 'Badajoz',
        '07' => 'Baleares', '08' => 'Barcelona', '09' => 'Burgos', '10' => 'Cáceres', '11' => 'Cádiz', '12' => 'Castellón',
        '13' => 'Ciudad Real', '14' => 'Córdoba', '15' => 'A Coruña', '16' => 'Cuenca', '17' => 'Girona', '18' => 'Granada',
        '19' => 'Guadalajara', '20' => 'Gipuzkoa', '21' => 'Huelva', '22' => 'Huesca', '23' => 'Jaén', '24' => 'León',
        '25' => 'Lleida', '26' => 'La Rioja', '27' => 'Lugo', '28' => 'Madrid', '29' => 'Málaga', '30' => 'Murcia',
        '31' => 'Navarra', '32' => 'Ourense', '33' => 'Asturias', '34' => 'Palencia', '35' => 'Las Palmas', '36' => 'Pontevedra',
        '37' => 'Salamanca', '38' => 'Santa Cruz de Tenerife', '39' => 'Cantabria', '40' => 'Segovia', '41' => 'Sevilla', '42' => 'Soria',
        '43' => 'Tarragona', '44' => 'Teruel', '45' => 'Toledo', '46' => 'Valencia', '47' => 'Valladolid', '48' => 'Bizkaia',
        '49' => 'Zamora', '50' => 'Zaragoza', '51' => 'Ceuta', '52' => 'Melilla',
    ];

    private const COUNTRIES = ['PT' => 'Portugal', 'FR' => 'Francia', 'IT' => 'Italia', 'DE' => 'Alemania', 'AD' => 'Andorra'];

    public static function of(?string $country, ?string $postalCode): string
    {
        $country = strtoupper((string) $country);
        if ($country === '' || $country === 'ES') {
            $prefix = substr(preg_replace('/\D/', '', (string) $postalCode) ?? '', 0, 2);

            return self::PROVINCES[$prefix] ?? self::OTHERS;
        }

        return self::COUNTRIES[$country] ?? 'Otros países';
    }

    /**
     * Suma por zona y agrupa las pequeñas.
     *
     * @param  list<array{region: string, units: int, base: int}>  $lines
     * @return list<array{region: string, units: int, base: int, share: int}>
     */
    public static function summarize(array $lines): array
    {
        $regions = [];
        foreach ($lines as $l) {
            $r = $regions[$l['region']] ?? ['region' => $l['region'], 'units' => 0, 'base' => 0];
            $r['units'] += $l['units'];
            $r['base'] += $l['base'];
            $regions[$l['region']] = $r;
        }

        $rows = [];
        $others = ['region' => self::OTHERS, 'units' => 0, 'base' => 0];
        foreach ($regions as $r) {
            if ($r['units'] < self::MIN_UNITS || $r['region'] === self::OTHERS) {
                $others['units'] += $r['units'];
                $others['base'] += $r['base'];
            } else {
                $rows[] = $r;
            }
        }
        usort($rows, fn (array $a, array $b): int => [$b['units'], $b['base']] <=> [$a['units'], $a['base']]);
        if ($others['units'] > 0) {
            $rows[] = $others;
        }

        $total = max(1, array_sum(array_column($rows, 'units')));

        return array_map(fn (array $r): array => $r + ['share' => (int) round($r['units'] * 100 / $total)], $rows);
    }
}
