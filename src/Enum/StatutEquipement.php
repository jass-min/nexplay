<?php

namespace App\Enum;

enum StatutEquipement: string
{
    case ACTIF = 'ACTIF';
    case EN_MAINTENANCE = 'EN_MAINTENANCE';
    case INACTIF = 'INACTIF';

    public function label(): string
    {
        return match ($this) {
            self::ACTIF => 'Actif',
            self::EN_MAINTENANCE => 'En maintenance',
            self::INACTIF => 'Inactif',
        };
    }

    /** Classe Bootstrap utilisée pour le badge d'affichage. */
    public function badge(): string
    {
        return match ($this) {
            self::ACTIF => 'success',
            self::EN_MAINTENANCE => 'warning',
            self::INACTIF => 'secondary',
        };
    }
}