<?php

namespace App\Modules\Identity\Contracts;

use App\Support\Contracts\HasLabel;

/**
 * Roles del sistema. El valor es el nombre guardado en la tabla `roles`.
 */
enum Role: string implements HasLabel
{
    case Superadmin = 'superadmin';
    /** Equipo interno: da de alta y edita los artículos de todas las tiendas. */
    case CatalogManager = 'gestor_catalogo';
    case Manufacturer = 'fabricante';
    case Artist = 'artista';
    /** Del equipo de un artista (ADR 0032): lleva su gira, noticias, fotos y redes; no ve dinero. */
    case CommunityManager = 'community_manager';
    case Customer = 'cliente';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadministrador',
            self::CatalogManager => 'Gestor de catálogo',
            self::Manufacturer => 'Fabricante',
            self::Artist => 'Artista',
            self::CommunityManager => 'Community manager',
            self::Customer => 'Cliente',
        };
    }

    /**
     * Roles que pueden entrar en el panel de gestión (/admin).
     * Los clientes usan su cuenta en la tienda, nunca el panel.
     */
    public function canAccessAdminPanel(): bool
    {
        return $this !== self::Customer;
    }

    /** Entran en el Espacio del artista (/artista), no en el panel de gestión (ADR 0032). */
    public function usesArtistSpace(): bool
    {
        return $this === self::Artist || $this === self::CommunityManager;
    }

    /**
     * @return list<self>
     */
    public static function panelRoles(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role): bool => $role->canAccessAdminPanel()));
    }
}
