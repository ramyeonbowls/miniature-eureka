<?php

namespace App;

use Illuminate\Support\Facades\DB;

class PublicLibraryProfile
{
    public const FIELDS = [
        'public_slogan' => 'Slogan perpustakaan',
        'public_description' => 'Deskripsi singkat perpustakaan',
        'public_instagram' => 'Tautan Instagram',
        'public_facebook' => 'Tautan Facebook',
        'public_tiktok' => 'Tautan TikTok',
        'public_youtube' => 'Tautan YouTube',
        'public_email' => 'Email layanan perpustakaan',
        'public_whatsapp' => 'Nomor WhatsApp layanan perpustakaan',
    ];

    public const DEFAULTS = [
        'public_slogan' => 'Temukan bacaan, perluas wawasan.',
        'public_description' => 'Jelajahi koleksi digital dan perluas wawasan bersama perpustakaan kami.',
        'public_instagram' => '',
        'public_facebook' => '',
        'public_tiktok' => '',
        'public_youtube' => '',
        'public_email' => '',
        'public_whatsapp' => '',
    ];

    public static function forClient(string $clientId): array
    {
        $values = DB::table('tparameter')
            ->where('client_id', $clientId)
            ->whereIn('name', array_keys(self::FIELDS))
            ->pluck('value', 'name')
            ->all();

        return array_replace(self::DEFAULTS, $values);
    }
}
