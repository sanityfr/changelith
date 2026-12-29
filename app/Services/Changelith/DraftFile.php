<?php

namespace App\Services\Changelith;

/**
 * One CSV file staged for a comparison that has not been run yet.
 *
 * It remembers the name the user uploaded (for display) alongside the path on
 * the private disk where the bytes actually live. The path is never sent to the
 * browser — only the name and size are.
 */
final readonly class DraftFile
{
    public function __construct(
        /** The original name the user uploaded. */
        public string $name,
        /** Path relative to the private "local" disk. */
        public string $path,
        /** Size in bytes. */
        public int $size,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        if (! isset($data['name'], $data['path'], $data['size'])) {
            return null;
        }

        return new self(
            name: (string) $data['name'],
            path: (string) $data['path'],
            size: (int) $data['size'],
        );
    }

    /**
     * Full shape, including the private path — for the session only.
     *
     * @return array{name: string, path: string, size: int}
     */
    public function toArray(): array
    {
        return ['name' => $this->name, 'path' => $this->path, 'size' => $this->size];
    }

    /**
     * Safe shape for the browser: no private path.
     *
     * @return array{name: string, size: int}
     */
    public function toFrontendArray(): array
    {
        return ['name' => $this->name, 'size' => $this->size];
    }
}
