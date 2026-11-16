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

    public static function canonicalize(string $value): ?string
    {
        $normalized = trim((string) $value);
        if ($normalized === '') {
            return null;
        }

        $withoutPrefix = preg_replace('/^(kabupaten|kab\.?|kota)\s*/iu', '', $normalized);
        $lookup = $withoutPrefix !== null ? trim($withoutPrefix) : $normalized;

        $aliases = [
            'palu' => 'Kota Palu',
            'donggala' => 'Kabupaten Donggala',
            'parigi moutong' => 'Kabupaten Parigi Moutong',
            'tolitoli' => 'Kabupaten Tolitoli',
            'banggai' => 'Kabupaten Banggai',
            'poso' => 'Kabupaten Poso',
            'buol' => 'Kabupaten Buol',
            'morowali' => 'Kabupaten Morowali',
            'sigi' => 'Kabupaten Sigi',
            'tojo una-una' => 'Kabupaten Tojo Una-Una',
            'banggai laut' => 'Kabupaten Banggai Laut',
            'banggai kepulauan' => 'Kabupaten Banggai Kepulauan',
            'morowali utara' => 'Kabupaten Morowali Utara',
            'sulawesi tengah' => 'Sulawesi Tengah',
        ];

        if (isset($aliases[mb_strtolower($lookup)])) {
            return $aliases[mb_strtolower($lookup)];
        }

        return in_array($normalized, self::NAMES, true) ? $normalized : null;
    }

    public static function options(): array
    {
        return ['Sulawesi Tengah', ...self::NAMES];
    }

    public static function metadataCoverageOptions(): array
    {
        return [self::PROVINCE_NAME, ...self::NAMES];
    }
}
