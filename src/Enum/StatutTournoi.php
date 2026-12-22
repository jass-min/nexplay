<?php

namespace App\Enum;

enum StatutTournoi: string
{
    case OUVERT = 'OUVERT';
    case COMPLET = 'COMPLET';
    case EN_COURS = 'EN_COURS';
    case TERMINE = 'TERMINE';
    case ANNULE = 'ANNULE';

    public function label(): string
    {
        return match ($this) {
            self::OUVERT => 'Ouvert',
            self::COMPLET => 'Complet',
            self::EN_COURS => 'En cours',
            self::TERMINE => 'Terminé',
            self::ANNULE => 'Annulé',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::OUVERT => 'success',
            self::COMPLET => 'warning',
            self::EN_COURS => 'primary',
            self::TERMINE => 'secondary',
            self::ANNULE => 'danger',
        };
    }
}