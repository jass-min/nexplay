
<?php

namespace App\Enum;

enum StatutPaiement: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case PAYE = 'PAYE';
    case ANNULE = 'ANNULE';
    case REMBOURSE = 'REMBOURSE';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::PAYE => 'Payé',
            self::ANNULE => 'Annulé',
            self::REMBOURSE => 'Remboursé',
        };
    }
}
