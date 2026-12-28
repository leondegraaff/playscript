<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * A QR code as one path, a square of 1 by 1 for each dark module.
 */
class QrCode
{
    /**
     * @return array{size: int, path: string}
     */
    public static function of(string $text): array
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $path = '';

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                $path .= $matrix->get($x, $y) === 1 ? "M{$x} {$y}h1v1h-1z" : '';
            }
        }

        return ['size' => $matrix->getWidth(), 'path' => $path];
    }
}
