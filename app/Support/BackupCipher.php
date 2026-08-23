<?php

namespace App\Support;

/**
 * Encrypting a database dump at rest.
 *
 * **A BACKUP FILE IS THE SINGLE LARGEST CONCENTRATION OF PERSONAL DATA THIS
 * SCHOOL HOLDS.** Every other sensitive artifact in this system is one thing
 * about one person — a PSA birth certificate, a guardian's number, a counseling
 * note — and each sits on the private disk readable by the one office with a
 * reason to read it. A dump is all of them at once, in one file, with none of
 * that separation left. It is the one artifact where the storage location alone
 * is not a good enough answer.
 *
 * **The decision taken, and its cost stated.** The dump is encrypted by this
 * application before it is written, with a key derived from `APP_KEY`. The
 * alternative — relying on an encrypted volume or bucket at the destination —
 * is defensible where such a destination exists, and MMSC has none: the backups
 * land on the same local private disk as everything else, so "the destination
 * is encrypted" would have meant "nothing is". The cost is real and is said out
 * loud on the Backups screen rather than buried here: **a school that loses
 * APP_KEY loses its backups with it.** `mmsc.backup.encrypt` turns it off for a
 * deployment that has genuinely solved this at the storage layer.
 *
 * **Streaming, not read-then-encrypt.** `Crypt::encryptString(file_get_contents(...))`
 * is four characters shorter and holds the whole database in memory twice. A
 * school's dump is small today and will not stay that way, and a backup that
 * starts failing on a memory limit fails exactly when the database has grown
 * enough to matter most.
 *
 * **The construction.** AES-256-GCM over fixed-size chunks, each with its own
 * derived nonce and tag — the standard STREAM shape, not an invention. Three
 * properties matter and each is bought by something specific in the frame:
 *
 * - **A modified chunk fails.** GCM authenticates the ciphertext; a flipped bit
 *   is a tag mismatch, not silently different SQL.
 * - **A reordered chunk fails.** The chunk counter is bound in as additional
 *   authenticated data, so a frame lifted from position 9 to position 2 will
 *   not verify.
 * - **A truncated file fails.** The last chunk is flagged as final in its own
 *   AAD, so a dump cut short — the classic way a half-written backup looks
 *   complete — is detected rather than restored as though it were the whole
 *   database. That matters more here than anywhere: a truncated restore that
 *   *appears* to work is the worst possible outcome of this whole module.
 */
class BackupCipher
{
    /** Identifies the format, and is bound into every chunk's AAD. */
    private const MAGIC = 'MMSCBAK1';

    private const CIPHER = 'aes-256-gcm';

    private const NONCE_PREFIX_BYTES = 8;

    private const TAG_BYTES = 16;

    /** 1 MiB of plaintext per frame — small enough to stream, large enough that framing overhead is noise. */
    private const CHUNK_BYTES = 1048576;

    public static function enabled(): bool
    {
        return (bool) config('mmsc.backup.encrypt', true);
    }

    /**
     * Is this file one of ours?
     *
     * Read from the file rather than inferred from a column, the same rule the
     * backup list already follows in checking that the file exists at all: a
     * row saying "encrypted" is not evidence, the header is.
     */
    public static function isEncrypted(string $path): bool
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $magic = fread($handle, strlen(self::MAGIC));
        fclose($handle);

        return $magic === self::MAGIC;
    }

    /**
     * Encrypt $source into $destination, chunk by chunk.
     *
     * @throws \RuntimeException
     */
    public static function encryptFile(string $source, string $destination): void
    {
        $in = self::open($source, 'rb');
        $out = self::open($destination, 'wb');

        try {
            $key = self::key();
            $prefix = random_bytes(self::NONCE_PREFIX_BYTES);

            self::write($out, self::MAGIC.$prefix);

            $counter = 0;
            $chunk = fread($in, self::CHUNK_BYTES);

            // Read one chunk ahead so the last one can be flagged as final —
            // which is what makes a truncated file detectable.
            while ($chunk !== false && $chunk !== '') {
                $next = fread($in, self::CHUNK_BYTES);
                $final = ($next === false || $next === '');

                self::write($out, self::seal($key, $prefix, $counter, $final, $chunk));

                $counter++;
                $chunk = $next;
            }

            // An empty source still gets a final frame, so "nothing was
            // written" cannot be mistaken for "the file ended here".
            if ($counter === 0) {
                self::write($out, self::seal($key, $prefix, 0, true, ''));
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    /**
     * Decrypt $source into $destination.
     *
     * @throws \RuntimeException on any tampering, truncation, or a wrong key
     */
    public static function decryptFile(string $source, string $destination): void
    {
        $in = self::open($source, 'rb');
        $out = self::open($destination, 'wb');

        try {
            $header = fread($in, strlen(self::MAGIC) + self::NONCE_PREFIX_BYTES);

            if ($header === false || strlen($header) !== strlen(self::MAGIC) + self::NONCE_PREFIX_BYTES
                || ! str_starts_with($header, self::MAGIC)) {
                throw new \RuntimeException('This file is not an MMSC encrypted backup.');
            }

            $key = self::key();
            $prefix = substr($header, strlen(self::MAGIC));
            $counter = 0;
            $sawFinal = false;

            while (! $sawFinal) {
                $frame = fread($in, 5 + self::TAG_BYTES);

                if ($frame === false || strlen($frame) < 5 + self::TAG_BYTES) {
                    throw new \RuntimeException('The backup file ends part-way through a block — it is incomplete.');
                }

                /** @var array{len: int} $meta */
                $meta = unpack('Nlen', substr($frame, 0, 4));
                $final = ord($frame[4]) === 1;
                $tag = substr($frame, 5);

                $cipherText = $meta['len'] > 0 ? (string) fread($in, $meta['len']) : '';

                if (strlen($cipherText) !== $meta['len']) {
                    throw new \RuntimeException('The backup file ends part-way through a block — it is incomplete.');
                }

                $plain = openssl_decrypt(
                    $cipherText,
                    self::CIPHER,
                    $key,
                    OPENSSL_RAW_DATA,
                    self::nonce($prefix, $counter),
                    $tag,
                    self::aad($counter, $final),
                );

                if ($plain === false) {
                    throw new \RuntimeException(
                        'The backup could not be decrypted. Either the file has been altered, or it was taken '
                        .'under a different APP_KEY than this installation holds.'
                    );
                }

                self::write($out, $plain);

                $sawFinal = $final;
                $counter++;
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    /* ------------------------------------------------------------------ */

    private static function seal(string $key, string $prefix, int $counter, bool $final, string $plain): string
    {
        $tag = '';

        $cipherText = openssl_encrypt(
            $plain,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            self::nonce($prefix, $counter),
            $tag,
            self::aad($counter, $final),
            self::TAG_BYTES,
        );

        if ($cipherText === false) {
            throw new \RuntimeException('The dump could not be encrypted.');
        }

        return pack('N', strlen($cipherText)).chr($final ? 1 : 0).$tag.$cipherText;
    }

    /** A 12-byte GCM nonce: 8 random bytes fixed per file, 4 bytes of counter. */
    private static function nonce(string $prefix, int $counter): string
    {
        return $prefix.pack('N', $counter);
    }

    /** Binds the chunk's position and its finality to its own ciphertext. */
    private static function aad(int $counter, bool $final): string
    {
        return self::MAGIC.pack('N', $counter).chr($final ? 1 : 0);
    }

    /**
     * A key derived from APP_KEY, never APP_KEY itself.
     *
     * HKDF with a purpose label, so the backup key and the session/cookie
     * encryption Laravel does with the same APP_KEY are different keys — one
     * being compromised does not hand over the other.
     */
    private static function key(): string
    {
        $app = (string) config('app.key');

        if ($app === '') {
            throw new \RuntimeException('APP_KEY is not set, so a backup cannot be encrypted.');
        }

        if (str_starts_with($app, 'base64:')) {
            $app = (string) base64_decode(substr($app, 7), true);
        }

        return hash_hkdf('sha256', $app, 32, 'mmsc-backup-encryption-v1');
    }

    /** @return resource */
    private static function open(string $path, string $mode)
    {
        $handle = @fopen($path, $mode);

        if ($handle === false) {
            throw new \RuntimeException('Could not open '.basename($path).'.');
        }

        return $handle;
    }

    /** @param  resource  $handle */
    private static function write($handle, string $bytes): void
    {
        if ($bytes !== '' && fwrite($handle, $bytes) === false) {
            throw new \RuntimeException('Could not write the backup file.');
        }
    }
}
