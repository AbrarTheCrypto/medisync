<?php

namespace App\Support;

use App\Models\Device;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

/**
 * Wakes up a phone through the push service of its browser (the standard is called Web Push).
 * No health data travels this way: the message is empty. The phone wakes up and asks our own site what is due.
 */
class Push
{
    /** The push services of Chrome, Firefox, Safari and Edge. Any other address is refused, so nobody can make this server call a strange one. */
    private const SERVICES = '/^(fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|[a-z0-9.-]+\.push\.apple\.com|[a-z0-9.-]+\.notify\.windows\.com)$/';

    public static function isPushService(string $address): bool
    {
        $url = parse_url($address);

        return ($url['scheme'] ?? '') === 'https' && ! isset($url['port']) && ! isset($url['user']) && preg_match(self::SERVICES, $url['host'] ?? '') === 1;
    }

    public static function wake(Device $device): void
    {
        $url = parse_url($device->address);

        // A signed note that says who is knocking. The browser gave the address only to the owner of this key.
        $note = self::encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])).'.'.self::encode(json_encode([
            'aud' => 'https://'.$url['host'], 'exp' => now()->addHours(12)->timestamp, 'sub' => config('app.url'),
        ], JSON_UNESCAPED_SLASHES));
        openssl_sign($note, $signature, self::key(), OPENSSL_ALGO_SHA256);

        $answer = Http::timeout(10)->withoutRedirecting()->withHeaders([
            'Authorization' => 'vapid t='.$note.'.'.self::encode(self::plain($signature)).', k='.self::publicKey(),
            'TTL' => '900',                                  // seconds: a reminder that is older than that helps nobody
            'Urgency' => 'high',
        ])->withBody('')->post($device->address);

        if (in_array($answer->status(), [404, 410], true)) {
            $device->delete();                               // the app was removed from this phone
        }
    }

    /** The browser needs this key before it gives out an address. Null when this server cannot make keys: then the page offers no reminder. */
    public static function publicKey(): ?string
    {
        $point = rescue(fn () => openssl_pkey_get_details(self::key())['ec'], report: false);

        return $point ? self::encode("\x04".str_pad($point['x'], 32, "\0", STR_PAD_LEFT).str_pad($point['y'], 32, "\0", STR_PAD_LEFT)) : null;
    }

    /** Made once and kept on the server. With another key every phone would have to say yes again. */
    private static function key(): OpenSSLAsymmetricKey
    {
        $file = storage_path('app/push-key.pem');

        if (! is_file($file)) {
            openssl_pkey_export(openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]), $pem);
            file_put_contents($file, $pem, LOCK_EX);
            chmod($file, 0600);
        }

        return openssl_pkey_get_private(file_get_contents($file));
    }

    /** OpenSSL packs the two numbers of a signature. The push services want them plain, 32 bytes each. */
    private static function plain(string $packed): string
    {
        $length = ord($packed[3]);
        $numbers = [substr($packed, 4, $length), substr($packed, 6 + $length)];

        return implode('', array_map(fn ($number) => str_pad(ltrim($number, "\0"), 32, "\0", STR_PAD_LEFT), $numbers));
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
