<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';   // "12345678901234567890" in base32 (RFC 6238 test key)

    public function test_it_matches_the_official_rfc_6238_test_vectors(): void
    {
        // RFC 6238 appendix B (SHA-1, 8 digits); the last 6 digits are what authenticator apps show.
        foreach ([59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037'] as $time => $eight) {
            $this->assertSame($eight, Totp::code(self::SECRET, Totp::currentStep($time), 8), "time {$time}");
            $this->assertSame(substr($eight, -6), Totp::code(self::SECRET, Totp::currentStep($time), 6));
        }
    }

    public function test_base32_round_trips_and_rejects_garbage(): void
    {
        $bytes = random_bytes(20);
        $this->assertSame($bytes, Totp::base32Decode(Totp::base32Encode($bytes)));
        $this->expectException(\InvalidArgumentException::class);
        Totp::base32Decode('not*valid');
    }

    public function test_verify_accepts_one_step_of_clock_drift_but_not_more(): void
    {
        $t = 1_700_000_000;
        $code = Totp::code(self::SECRET, Totp::currentStep($t));
        $this->assertNotNull(Totp::verify(self::SECRET, $code, $t));
        $this->assertNotNull(Totp::verify(self::SECRET, $code, $t + 30));
        $this->assertNotNull(Totp::verify(self::SECRET, $code, $t - 30));
        $this->assertNull(Totp::verify(self::SECRET, $code, $t + 120));
    }

    public function test_a_used_step_cannot_be_replayed(): void
    {
        $t = 1_700_000_000;
        $code = Totp::code(self::SECRET, Totp::currentStep($t));
        $step = Totp::verify(self::SECRET, $code, $t);
        $this->assertNull(Totp::verify(self::SECRET, $code, $t, afterStep: $step));
    }

    public function test_malformed_codes_are_rejected(): void
    {
        foreach (['', '12345', '1234567', 'abcdef', '12 34'] as $bad) {
            $this->assertNull(Totp::verify(self::SECRET, $bad));
        }
    }

    public function test_generated_secrets_are_random_and_decodable(): void
    {
        $a = Totp::generateSecret();
        $this->assertNotSame($a, Totp::generateSecret());
        $this->assertSame(20, strlen(Totp::base32Decode($a)));
        $this->assertStringStartsWith('otpauth://totp/Fidian%20Chops%3Aa%40b.com?secret='.$a, Totp::uri($a, 'a@b.com'));
    }
}
