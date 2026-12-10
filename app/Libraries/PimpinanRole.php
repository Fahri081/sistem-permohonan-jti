<?php

namespace App\Libraries;

class PimpinanRole
{
    private const TARGETS = [
        'kajur'   => 'Kajur',
        'sekjur'  => 'Sekjur',
        'kps_sib' => 'KPS SIB',
        'kps_ti'  => 'KPS TI',
    ];

    public static function targetName(string $role): ?string
    {
        return self::TARGETS[$role] ?? null;
    }

}
