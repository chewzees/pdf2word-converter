<?php
/**
 * AES-256 File Encryption Service
 * Encrypts files at rest during/after upload.
 */

namespace App\Services;

class EncryptionService
{
    private string $key;
    private string $method;

    public function __construct()
    {
        $this->key = hash('sha256', ENCRYPTION_KEY, true);
        $this->method = ENCRYPTION_METHOD;
    }

    /**
     * Encrypt a file in place (or to a destination path).
     * Returns the IV used (hex-encoded) for storage.
     */
    public function encryptFile(string $sourcePath, ?string $destPath = null): string
    {
        $destPath = $destPath ?? $sourcePath . '.enc';
        $ivLength = openssl_cipher_iv_length($this->method);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $input = fopen($sourcePath, 'rb');
        $output = fopen($destPath, 'wb');

        // Write IV at the start of the encrypted file
        fwrite($output, $iv);

        while (!feof($input)) {
            $chunk = fread($input, 8192);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $encrypted = openssl_encrypt($chunk, $this->method, $this->key, OPENSSL_RAW_DATA, $iv);
            // Length prefix for each chunk so we can decrypt chunk-by-chunk
            $length = pack('N', strlen($encrypted));
            fwrite($output, $length . $encrypted);
        }

        fclose($input);
        fclose($output);

        // Replace original if same path requested
        if ($destPath !== $sourcePath && file_exists($destPath)) {
            @unlink($sourcePath);
            rename($destPath, $sourcePath);
        }

        return bin2hex($iv);
    }

    /**
     * Decrypt a file to a destination path.
     */
    public function decryptFile(string $sourcePath, string $destPath, ?string $ivHex = null): bool
    {
        if (!file_exists($sourcePath)) {
            return false;
        }

        $input = fopen($sourcePath, 'rb');
        $ivLength = openssl_cipher_iv_length($this->method);
        $iv = fread($input, $ivLength);

        if ($ivHex && bin2hex($iv) !== $ivHex) {
            // Prefer stored IV if mismatch (file may have been moved)
            $iv = hex2bin($ivHex);
            rewind($input);
            fread($input, $ivLength); // skip embedded IV
        }

        $output = fopen($destPath, 'wb');

        while (!feof($input)) {
            $lengthData = fread($input, 4);
            if ($lengthData === false || strlen($lengthData) < 4) {
                break;
            }
            $length = unpack('N', $lengthData)[1];
            $encrypted = fread($input, $length);
            if ($encrypted === false) {
                break;
            }
            $decrypted = openssl_decrypt($encrypted, $this->method, $this->key, OPENSSL_RAW_DATA, $iv);
            if ($decrypted !== false) {
                fwrite($output, $decrypted);
            }
        }

        fclose($input);
        fclose($output);
        return true;
    }

    /**
     * Encrypt a string value.
     */
    public function encrypt(string $data): array
    {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->method));
        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $iv);
        return [
            'data' => $encrypted,
            'iv'   => bin2hex($iv),
        ];
    }

    public function decrypt(string $data, string $ivHex): string|false
    {
        return openssl_decrypt($data, $this->method, $this->key, 0, hex2bin($ivHex));
    }
}
