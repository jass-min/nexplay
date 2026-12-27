
<?php

namespace App\Enum;

enum ModePaiement: string
{
    case ESPECES = 'ESPECES';
    case CARTE = 'CARTE';
    case MOBILE = 'MOBILE';

    public function label(): string
    {
        return match ($this) {
            self::ESPECES => 'Espèces',
            self::CARTE => 'Carte',
            self::MOBILE => 'Mobile',
        };
    }
}
