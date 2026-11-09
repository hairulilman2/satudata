<?php

namespace App\Support;

final class SultengRegions
{
    public const PROVINCE_NAME = 'Provinsi Sulawesi Tengah';

    public const KEMENDAGRI_CODES = [
        'Kabupaten Banggai' => '72.02',
        'Kabupaten Banggai Kepulauan' => '72.01',
        'Kabupaten Banggai Laut' => '72.11',
        'Kabupaten Buol' => '72.07',
        'Kabupaten Donggala' => '72.05',
        'Kabupaten Morowali' => '72.03',
        'Kabupaten Morowali Utara' => '72.12',
        'Kabupaten Parigi Moutong' => '72.08',
        'Kabupaten Poso' => '72.04',
        'Kabupaten Sigi' => '72.10',
        'Kabupaten Tojo Una-Una' => '72.09',
        'Kabupaten Tolitoli' => '72.06',
        'Kota Palu' => '72.71',
    ];

    public const NAMES = [
        'Kabupaten Banggai',
        'Kabupaten Banggai Kepulauan',
        'Kabupaten Banggai Laut',
        'Kabupaten Buol',
        'Kabupaten Donggala',
        'Kabupaten Morowali',
        'Kabupaten Morowali Utara',
        'Kabupaten Parigi Moutong',
        'Kabupaten Poso',
        'Kabupaten Sigi',
        'Kabupaten Tojo Una-Una',
        'Kabupaten Tolitoli',
        'Kota Palu',
    ];

    public static function options(): array
    {
        return ['Sulawesi Tengah', ...self::NAMES];
    }

    public static function metadataCoverageOptions(): array
    {
        return [self::PROVINCE_NAME, ...self::NAMES];
    }
}
