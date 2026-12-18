<?php

namespace App\Modules\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** MFA TOTP i jednorazowe kody odzyskiwania przechowywane jako hasze (F-04). */
final class Mfa
{
    public function __construct(private Google2FA $g2fa = new Google2FA) {}

    public function newSecret(): string
    {
        return $this->g2fa->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $url = $this->g2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($url);

        return trim(substr($svg, strpos($svg, "\n") + 1));
    }

    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        return preg_match('/^\d{6}$/', $code) === 1 && $this->g2fa->verifyKey($secret, $code, 1);
    }

    /** @return string[] kody w postaci jawnej – pokazywane użytkownikowi jeden raz */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill(['recovery_code_hashes' => array_map(fn ($c) => Hash::make($c), $codes)])->save();

        return $codes;
    }

    /** Zużywa kod odzyskiwania, jeśli pasuje. */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));
        $hashes = $user->recovery_code_hashes ?? [];
        foreach ($hashes as $i => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashes[$i]);
                $user->forceFill(['recovery_code_hashes' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }
}
