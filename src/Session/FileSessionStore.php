<?php

declare(strict_types=1);

namespace Eppresso\Session;

use Eppresso\Exception\EppSessionException;

/**
 * Session state in a JSON file shared by the processes of one host.
 *
 * The state, including the session cookie, is written to a temporary file and renamed over
 * the old one, so readers never see a partial file. The lock is flock() on a separate
 * "<path>.lock" file. Use one file per endpoint and login (see forEndpoint()): Registro.it
 * epp.nic.it and epp-deleted.nic.it have separate sessions. The files hold a session cookie
 * and are created with mode 0600.
 */
final class FileSessionStore implements SessionStoreInterface
{
    public function __construct(public readonly string $path)
    {
    }

    /**
     * A store in $directory with a file name derived from the endpoint and the login.
     */
    public static function forEndpoint(string $directory, string $baseUrl, string $login): self
    {
        $key = substr(hash('sha256', $baseUrl . "\n" . $login), 0, 32);

        return new self(rtrim($directory, '/') . '/eppresso-session-' . $key . '.json');
    }

    public function load(): SessionState
    {
        if (!is_file($this->path)) {
            return new SessionState();
        }

        $content = @file_get_contents($this->path);
        if ($content === false) {
            throw new EppSessionException(sprintf('Unable to read the EPP session state file %s.', $this->path));
        }

        // An empty or corrupted file is treated as a closed session: the next command logs in.
        $data = json_decode($content, true);

        return is_array($data) ? (SessionState::fromArray($data) ?? new SessionState()) : new SessionState();
    }

    public function save(SessionState $state): void
    {
        $content = json_encode($state->toArray(), JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($content === false) {
            throw new EppSessionException('Unable to encode the EPP session state: ' . json_last_error_msg());
        }

        $temporary = $this->path . '.' . bin2hex(random_bytes(6)) . '.tmp';

        if (@file_put_contents($temporary, $content) !== strlen($content)) {
            @unlink($temporary);
            throw new EppSessionException(sprintf('Unable to write the EPP session state file %s.', $temporary));
        }

        @chmod($temporary, 0600);

        if (!@rename($temporary, $this->path)) {
            @unlink($temporary);
            throw new EppSessionException(sprintf('Unable to replace the EPP session state file %s.', $this->path));
        }
    }

    public function synchronized(\Closure $operation): mixed
    {
        $lockPath = $this->path . '.lock';
        $handle   = @fopen($lockPath, 'c');
        if ($handle === false) {
            throw new EppSessionException(sprintf('Unable to open the EPP session lock file %s.', $lockPath));
        }

        try {
            @chmod($lockPath, 0600);
            if (!flock($handle, LOCK_EX)) {
                throw new EppSessionException(sprintf('Unable to lock the EPP session lock file %s.', $lockPath));
            }

            try {
                return $operation();
            } finally {
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }
    }
}
