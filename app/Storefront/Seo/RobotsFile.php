<?php

namespace App\Storefront\Seo;

use RuntimeException;

/**
 * robots.txt: lo que pueden mirar los buscadores (docs/seo). Fuera de producción lo cierra todo.
 *
 * Además de la ruta /robots.txt, se deja escrito en public/: hay servidores (el de OVH) cuyo
 * Nginx busca ahí el archivo y, si no está, responde 404 sin preguntar a la web.
 */
final class RobotsFile
{
    private const PRIVATE = ['/admin', '/livewire', '/carrito', '/buscar', '/pedido', '/webhooks', '/entradas/', '/artista'];

    private function __construct(public readonly bool $open, private readonly string $url) {}

    /** Con los ajustes de esta petición. */
    public static function current(): self
    {
        return new self(SeoBuilder::indexing(), (string) config('app.url'));
    }

    /**
     * Con los ajustes guardados en la caché. Al aplicar una actualización se vuelve a leer el
     * .env, pero ese mismo proceso sigue llevando los ajustes con los que empezó.
     */
    public static function saved(): self
    {
        $cached = app()->getCachedConfigPath();
        if (! is_file($cached)) {
            return self::current();
        }
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($cached, true); // si no, PHP puede devolver el archivo anterior
        }
        $config = require $cached;

        return new self(
            SeoBuilder::allowsIndexing($config['clavedealma']['seo']['indexing'] ?? null, (string) $config['app']['env']),
            (string) $config['app']['url'],
        );
    }

    public function text(): string
    {
        $lines = $this->open
            ? [
                'User-agent: *',
                ...array_map(fn (string $path): string => "Disallow: {$path}", self::PRIVATE),
                'Allow: /',
                '',
                'Sitemap: '.rtrim($this->url, '/').route('seo.sitemap', absolute: false),
            ]
            : ['# Servidor de pruebas: no indexar', 'User-agent: *', 'Disallow: /'];

        return implode("\n", $lines)."\n";
    }

    /** Deja el archivo al día. Devuelve false si ya lo estaba. */
    public function write(): bool
    {
        $path = public_path('robots.txt');

        if (is_file($path) && file_get_contents($path) === $this->text()) {
            return false;
        }
        if (! is_writable(is_file($path) ? $path : dirname($path)) || file_put_contents($path, $this->text(), LOCK_EX) === false) {
            throw new RuntimeException('No se puede escribir public/robots.txt: revisa los permisos de la carpeta public.');
        }

        return true;
    }
}
