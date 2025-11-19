<?php
namespace App\Libraries;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;

class QrService
{
    /**
     * Builds and saves a QR image for the given token at:
     *   public/storage/uploads/memberships/{userId}.png
     * Returns the absolute path saved.
     */
    public function generateForToken(string $token, int $userId): string
    {
        $publicPath = rtrim(FCPATH, DIRECTORY_SEPARATOR);
        $dir = $publicPath . '/storage/uploads/memberships';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $dir . '/' . $userId . '.png';

        // Encode ONLY the secret token (no PII, no URL)
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($token)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->margin(2)
            ->size(640) // large & crisp; front-ends can downscale
            ->build();

        $result->saveToFile($file);

        return $file;
    }
}
