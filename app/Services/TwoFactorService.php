<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(protected Google2FA $engine = new Google2FA()) {}

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    public function qrCodeSvg(string $label, string $secret): string
    {
        $url = $this->engine->getQRCodeUrl(setting('company_short_name', 'MAX HEALTH CARE'), $label, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd()));

        return $writer->writeString($url);
    }

    /**
     * Verify a 6-digit code. A code may only be used once (replay protection).
     */
    public function verify(string $secret, string $code, int $userId): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return false;
        }
        $replayKey = "2fa_used:{$userId}:{$code}";
        if (Cache::has($replayKey)) {
            return false;
        }
        if ($this->engine->verifyKey($secret, $code, 1)) {
            Cache::put($replayKey, true, now()->addMinutes(3));

            return true;
        }

        return false;
    }

    /** Current code for a secret (used by automated tests). */
    public function currentCode(string $secret): string
    {
        return $this->engine->getCurrentOtp($secret);
    }
}
