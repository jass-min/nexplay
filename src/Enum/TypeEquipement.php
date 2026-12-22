<?php

namespace App\Enum;

enum TypeEquipement: string
{
    case PC = 'PC';
    case PS5 = 'PS5';
    case XBOX = 'XBOX';
    case VR = 'VR';
    case SWITCH = 'SWITCH';


    public function label(): string
    {
        return match ($this) {
            self::PC => 'PC Gaming',
            self::PS5 => 'PlayStation 5',
            self::XBOX => 'Xbox',
            self::VR => 'Réalité virtuelle',
            self::SWITCH => 'Nintendo Switch',
        };
    }
}