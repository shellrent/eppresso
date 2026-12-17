<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Tls;

/**
 * A throwaway CA with a server certificate for "localhost" and a client certificate, generated
 * with ext-openssl and a minimal OpenSSL configuration (no dependency on the system one).
 */
final readonly class TestCertificates
{
    private const string CONFIG = <<<'CNF'
        [ req ]
        default_bits = 2048
        distinguished_name = dn
        [ dn ]
        [ ca ]
        basicConstraints = critical, CA:TRUE
        keyUsage = critical, keyCertSign, cRLSign
        subjectKeyIdentifier = hash
        [ server ]
        basicConstraints = CA:FALSE
        keyUsage = critical, digitalSignature, keyAgreement
        extendedKeyUsage = serverAuth
        subjectAltName = DNS:localhost
        [ client ]
        basicConstraints = CA:FALSE
        keyUsage = critical, digitalSignature, keyAgreement
        extendedKeyUsage = clientAuth
        CNF;

    private function __construct(
        public string $directory,
        public string $caFile,
        public string $serverPem,
        public string $clientPem,
    ) {
    }

    public static function create(): self
    {
        $directory = sys_get_temp_dir() . '/eppresso-tls-' . bin2hex(random_bytes(6));
        if (!mkdir($directory, 0700) && !is_dir($directory)) {
            throw new \RuntimeException("Cannot create {$directory}.");
        }
        $config = $directory . '/openssl.cnf';
        file_put_contents($config, str_replace("\n        ", "\n", self::CONFIG));

        [$caCert, $caKey] = self::issue($config, 'eppresso test CA', 'ca', null, null);
        [$serverCert, $serverKey] = self::issue($config, 'localhost', 'server', $caCert, $caKey);
        [$clientCert, $clientKey] = self::issue($config, 'registrar', 'client', $caCert, $caKey);

        $certificates = new self(
            $directory,
            $directory . '/ca.pem',
            $directory . '/server.pem',
            $directory . '/client.pem',
        );
        file_put_contents($certificates->caFile, self::export($caCert));
        file_put_contents($certificates->serverPem, self::export($serverCert) . self::exportKey($serverKey));
        file_put_contents($certificates->clientPem, self::export($clientCert) . self::exportKey($clientKey));

        return $certificates;
    }

    public function remove(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->directory);
    }

    /**
     * @return array{\OpenSSLCertificate, \OpenSSLAsymmetricKey}
     */
    private static function issue(
        string $config,
        string $commonName,
        string $extensions,
        ?\OpenSSLCertificate $caCert,
        ?\OpenSSLAsymmetricKey $caKey,
    ): array {
        $options = ['config' => $config, 'digest_alg' => 'sha256'];
        $key     = openssl_pkey_new($options + [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name'       => 'prime256v1',
        ]);
        if ($key === false) {
            throw new \RuntimeException('Cannot create a key: ' . openssl_error_string());
        }

        $csr = openssl_csr_new(['commonName' => $commonName], $key, $options);
        if (!$csr instanceof \OpenSSLCertificateSigningRequest) {
            throw new \RuntimeException('Cannot create a CSR: ' . openssl_error_string());
        }

        $certificate = openssl_csr_sign(
            $csr,
            $caCert,
            $caKey ?? $key,
            1,
            $options + ['x509_extensions' => $extensions],
            random_int(1, PHP_INT_MAX),
        );
        if ($certificate === false) {
            throw new \RuntimeException('Cannot sign a certificate: ' . openssl_error_string());
        }

        return [$certificate, $key];
    }

    private static function export(\OpenSSLCertificate $certificate): string
    {
        openssl_x509_export($certificate, $pem);

        return is_string($pem) ? $pem : '';
    }

    private static function exportKey(\OpenSSLAsymmetricKey $key): string
    {
        openssl_pkey_export($key, $pem);

        return is_string($pem) ? $pem : '';
    }
}
