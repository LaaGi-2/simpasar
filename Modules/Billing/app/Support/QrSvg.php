<?php

namespace Modules\Billing\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Render teks (payload QRIS) menjadi gambar QR SVG. Tanpa ekstensi imagick/gd. */
class QrSvg
{
    public static function svg(string $teks, int $ukuran = 280): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($ukuran, 2), new SvgImageBackEnd()));

        return $writer->writeString($teks);
    }

    /** Data URI siap dipakai di <img src="...">. */
    public static function dataUri(string $teks, int $ukuran = 280): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($teks, $ukuran));
    }
}
