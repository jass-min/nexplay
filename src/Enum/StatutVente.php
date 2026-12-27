
<?php

namespace App\Enum;

enum StatutVente: string
{
    case EN_COURS = 'EN_COURS';
    case VALIDEE = 'VALIDEE';
    case ANNULEE = 'ANNULEE';

    public function label(): string
    {
        return match ($this) {
            self::EN_COURS => 'En cours',
            self::VALIDEE => 'Validée',
            self::ANNULEE => 'Annulée',
        };
    }
}
