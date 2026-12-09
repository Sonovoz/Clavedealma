<?php

namespace App\Filament\Support;

use App\Modules\Stores\Contracts\TourStatus;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/**
 * Formularios de la gira y las noticias (ADR 0032), los mismos en el Espacio del artista
 * y en la revisión del equipo en /admin.
 */
final class ArtistContentForms
{
    /**
     * @return list<Section>
     */
    public static function tourDate(): array
    {
        return [
            Section::make('El concierto')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('starts_at')->label('Día y hora')->required()->seconds(false)->native(false)->displayFormat('j M Y, H:i'),
                    Select::make('status')->label('Estado')->options(array_combine(array_column(TourStatus::cases(), 'value'), array_map(fn (TourStatus $s): string => $s->label(), TourStatus::cases())))->default(TourStatus::OnSale->value)->required()->selectablePlaceholder(false),
                    TextInput::make('city')->label('Ciudad')->required()->maxLength(80),
                    TextInput::make('venue')->label('Sala o recinto')->required()->maxLength(120),
                    Select::make('country')->label('País')->options(['ES' => 'España', 'PT' => 'Portugal', 'FR' => 'Francia', 'IT' => 'Italia', 'DE' => 'Alemania', 'GB' => 'Reino Unido', 'US' => 'Estados Unidos', 'MX' => 'México', 'AR' => 'Argentina', 'CO' => 'Colombia'])
                        ->default('ES')->required()->selectablePlaceholder(false),
                ]),
            Section::make('Entradas')
                ->description('Clave de Alma no vende entradas: el botón «Comprar entradas» de tu tienda lleva a la web de venta que pongas aquí. Contamos cuántos fans van, sin saber quiénes.')
                ->columns(2)
                ->schema([
                    TextInput::make('ticket_url')->label('Enlace de venta de entradas')->url()->maxLength(500)->rule('starts_with:https://')
                        ->placeholder('https://…')->helperText('Debe empezar por https://')->columnSpanFull(),
                    TextInput::make('ticket_vendor')->label('Quién las vende')->maxLength(80)->placeholder('Ticketmaster, la web de la sala…'),
                    Fields::money('price_from_cents')->label('Precio desde (opcional)'),
                ]),
        ];
    }

    /**
     * @return list<Section>
     */
    public static function post(): array
    {
        return [
            Section::make()
                ->schema([
                    TextInput::make('title')->label('Título')->required()->maxLength(120),
                    Textarea::make('body')->label('Texto')->rows(5)->maxLength(3000)
                        ->helperText('Cuéntalo como se lo contarías a tus fans. Sin datos de otras personas sin su permiso.'),
                    FileUpload::make('photos')->label('Fotos (hasta '.ArtistPost::MAX_PHOTOS.')')
                        ->image()->multiple()->reorderable()->maxFiles(ArtistPost::MAX_PHOTOS)->maxSize(8192)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disk(ArtistPost::DISK)->directory('artistas/noticias')->visibility('public')
                        ->helperText('JPG, PNG o WebP, hasta 8 MB cada una. Solo fotos tuyas o con permiso de quien sale.'),
                ]),
        ];
    }
}
