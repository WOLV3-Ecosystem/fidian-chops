<?php

namespace App\Support;

/** Wording, photos and videos of the public website, kept in resources/content/site.json (not in the database). */
final class SiteContent
{
    private static ?array $data = null;

    private static function data(): array
    {
        return self::$data ??= json_decode(file_get_contents(resource_path('content/site.json')), true);
    }

    public static function site(): array { return self::data()['site']; }
    public static function why(): array { return self::data()['why']; }
    public static function services(): array { return self::data()['services']; }
    public static function gallery(): array { return self::data()['images']['gallery']; }
    public static function videos(): array { return self::data()['images']['videos']; }
    public static function hero(): string { return self::data()['images']['hero']; }

    /** Cloudinary image with automatic format/quality and a requested width. */
    public static function img(string $path, int $width): string
    {
        return str_starts_with($path, 'http') ? $path : "https://res.cloudinary.com/dncteewwl/image/upload/f_auto,q_auto,w_{$width}/{$path}";
    }

    public static function whatsapp(string $number, string $text): string
    {
        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }

    public static function naira(int $n): string
    {
        return '₦'.number_format($n);
    }
}
