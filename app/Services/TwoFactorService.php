<?php

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Str;

final class TwoFactorService
{
    /** Creates a fresh secret (not active until the person proves their phone works by entering a code). */
    public function begin(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();

        return $secret;
    }

    /** @return list<string>|null the plain recovery codes (shown once), or null if the code was wrong */
    public function confirm(User $user, string $code): ?array
    {
        if (! $user->two_factor_secret || $user->hasTwoFactor()) {
            return null;
        }
        $step = Totp::verify($user->two_factor_secret, $code);
        if ($step === null) {
            return null;
        }
        $codes = $this->newRecoveryCodes($user);
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step])->save();
        AuditLogger::log('auth.2fa_enabled', $user, null, null, $user->branch_id, $user);

        return $codes;
    }

    /** Checks a sign-in code: an authenticator code (each usable once) or one of the recovery codes (each usable once). */
    public function check(User $user, string $input): bool
    {
        if (! $user->hasTwoFactor()) {
            return false;
        }
        $step = Totp::verify($user->two_factor_secret, $input, afterStep: $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        $normalized = $this->normalize($input);
        $hash = $this->hash($normalized);
        $stored = $user->two_factor_recovery_codes ?? [];
        foreach ($stored as $i => $known) {
            if (strlen($normalized) >= 8 && hash_equals($known, $hash)) {
                unset($stored[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($stored)])->save();
                AuditLogger::log('auth.recovery_code_used', $user, null, ['remaining' => count($stored)], $user->branch_id, $user);

                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public function regenerate(User $user): array
    {
        $codes = $this->newRecoveryCodes($user);
        AuditLogger::log('auth.recovery_codes_regenerated', $user, null, null, $user->branch_id, $user);

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        AuditLogger::log('auth.2fa_disabled', $user, null, null, $user->branch_id, $user);
    }

    /** @return list<string> */
    private function newRecoveryCodes(User $user): array
    {
        $plain = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5)).'-'.Str::lower(Str::random(5)))->all();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => $this->hash($this->normalize($c)), $plain)])->save();

        return $plain;
    }

    private function normalize(string $code): string
    {
        return Str::lower(preg_replace('/[\s-]+/', '', $code));
    }

    private function hash(string $normalized): string
    {
        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
