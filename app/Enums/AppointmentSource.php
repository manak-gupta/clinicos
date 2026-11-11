<?php

namespace App\Enums;

enum AppointmentSource: string
{
    case Online = 'online';
    case FrontDesk = 'front_desk';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online booking',
            self::FrontDesk => 'Front desk',
        };
    }
}
