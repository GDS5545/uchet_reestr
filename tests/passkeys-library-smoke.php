<?php
/**
 * Offline smoke tests for the pinned WebAuthn library.
 * Run after Composer dependencies are installed.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use ReportUri\Passkeys\WebAuthn;
use ReportUri\Passkeys\Binary\ByteBuffer;

function passkey_assert(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function b64url(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

$rpId = 'new.zdravunion.kz';
$origin = 'https://new.zdravunion.kz';
$server = new WebAuthn('AQNIET', $rpId, true);
$challenge = random_bytes(32);
$challengeEncoded = b64url($challenge);

$request = $server->getGetArgs([], 60, true, true, true, true, true, 'required');
$request->publicKey->challenge = ByteBuffer::fromBase64Url($challengeEncoded);
$requestJson = json_decode(json_encode($request), true);

passkey_assert(($requestJson['publicKey']['rpId'] ?? '') === $rpId, 'request options include exact RP ID');
passkey_assert(($requestJson['publicKey']['userVerification'] ?? '') === 'required', 'request options require user verification');
passkey_assert(($requestJson['publicKey']['challenge'] ?? '') === $challengeEncoded, 'challenge is serialized as base64url');
passkey_assert(!array_key_exists('allowCredentials', $requestJson['publicKey']), 'empty allowCredentials enables discoverable credentials');

$creation = $server->getCreateArgs(random_bytes(32), 'smoke-user', 'Smoke User', 60, 'required', 'required');
$creationJson = json_decode(json_encode($creation), true);
passkey_assert(($creationJson['publicKey']['authenticatorSelection']['residentKey'] ?? '') === 'required', 'registration requires a resident credential');
passkey_assert(($creationJson['publicKey']['authenticatorSelection']['userVerification'] ?? '') === 'required', 'registration requires user verification');

$key = openssl_pkey_new([
    'private_key_type' => OPENSSL_KEYTYPE_EC,
    'curve_name' => 'prime256v1',
]);
passkey_assert($key !== false, 'generate P-256 signing key');
$keyDetails = openssl_pkey_get_details($key);
passkey_assert(is_array($keyDetails) && !empty($keyDetails['key']), 'export public key');

$clientData = json_encode([
    'type' => 'webauthn.get',
    'challenge' => $challengeEncoded,
    'origin' => $origin,
], JSON_UNESCAPED_SLASHES);
$authenticatorData = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 1);
$signedData = $authenticatorData . hash('sha256', $clientData, true);
$signature = '';
passkey_assert(openssl_sign($signedData, $signature, $key, OPENSSL_ALGO_SHA256), 'sign assertion fixture');

$verifier = new WebAuthn('AQNIET', $rpId, true);
$verified = $verifier->processGet(
    $clientData,
    $authenticatorData,
    $signature,
    $keyDetails['key'],
    ByteBuffer::fromBase64Url($challengeEncoded),
    0,
    true,
    true
);
passkey_assert($verified === true, 'verify signed assertion with UP and UV flags');
passkey_assert($verifier->getSignatureCounter() === 1, 'read authenticator signature counter');

$badVerifier = new WebAuthn('AQNIET', $rpId, true);
$rejected = false;
try {
    $badVerifier->processGet(
        $clientData,
        $authenticatorData,
        $signature,
        $keyDetails['key'],
        ByteBuffer::fromBase64Url(b64url(random_bytes(32))),
        0,
        true,
        true
    );
} catch (Throwable $exception) {
    $rejected = true;
}
passkey_assert($rejected, 'reject assertion with mismatched challenge');

$badOriginClientData = json_encode([
    'type' => 'webauthn.get',
    'challenge' => $challengeEncoded,
    'origin' => 'https://evil-new.zdravunion.kz',
], JSON_UNESCAPED_SLASHES);
$badOriginSigned = $authenticatorData . hash('sha256', $badOriginClientData, true);
$badOriginSignature = '';
passkey_assert(openssl_sign($badOriginSigned, $badOriginSignature, $key, OPENSSL_ALGO_SHA256), 'sign assertion fixture with untrusted origin');
$badOriginVerifier = new WebAuthn('AQNIET', $rpId, true);
$badOriginRejected = false;
try {
    $badOriginVerifier->processGet(
        $badOriginClientData,
        $authenticatorData,
        $badOriginSignature,
        $keyDetails['key'],
        ByteBuffer::fromBase64Url($challengeEncoded),
        0,
        true,
        true
    );
} catch (Throwable $exception) {
    $badOriginRejected = true;
}
passkey_assert($badOriginRejected, 'reject assertion from a non-RP origin');

$withoutUvData = hash('sha256', $rpId, true) . chr(0x01) . pack('N', 2);
$withoutUvSigned = $withoutUvData . hash('sha256', $clientData, true);
$withoutUvSignature = '';
passkey_assert(openssl_sign($withoutUvSigned, $withoutUvSignature, $key, OPENSSL_ALGO_SHA256), 'sign assertion without UV');
$withoutUvVerifier = new WebAuthn('AQNIET', $rpId, true);
$withoutUvRejected = false;
try {
    $withoutUvVerifier->processGet(
        $clientData,
        $withoutUvData,
        $withoutUvSignature,
        $keyDetails['key'],
        ByteBuffer::fromBase64Url($challengeEncoded),
        0,
        true,
        true
    );
} catch (Throwable $exception) {
    $withoutUvRejected = true;
}
passkey_assert($withoutUvRejected, 'reject assertion without user verification');

echo "PASS: request options, resident registration, signed assertion, RP origin, UP/UV, counter, and challenge rejection.\n";
