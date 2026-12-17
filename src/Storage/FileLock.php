<?php

declare(strict_types=1);

namespace Insef\Storage;

/** Candado exclusivo basado en flock(); se libera solo si el proceso termina. */
final class FileLock
{
    /** @var resource|null */
    private $handle;

    private function __construct($handle)
    {
        $this->handle = $handle;
    }

    public static function tryAcquire(string $dir, string $name): ?self
    {
        $fh = @fopen($dir . '/' . $name . '.lock', 'c');
        if ($fh === false) {
            return null;
        }
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            fclose($fh);
            return null;
        }
        return new self($fh);
    }

    public static function isLocked(string $dir, string $name): bool
    {
        $lock = self::tryAcquire($dir, $name);
        if ($lock === null) {
            return is_file($dir . '/' . $name . '.lock');
        }
        $lock->release();
        return false;
    }

    public function release(): void
    {
        if ($this->handle !== null) {
            flock($this->handle, LOCK_UN);
            fclose($this->handle);
            $this->handle = null;
        }
    }

    public function __destruct()
    {
        $this->release();
    }
}
