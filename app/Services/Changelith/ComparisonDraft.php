<?php

namespace App\Services\Changelith;

/**
 * The two uploaded files of a comparison that is still being set up.
 *
 * The draft is held in the session between wizard steps while the files
 * themselves live on the private "local" disk under {@see self::directory()}.
 * No database row exists until the comparison is actually run, so an abandoned
 * setup never leaves a half-written comparison behind.
 */
final readonly class ComparisonDraft
{
    public function __construct(
        public string $id,
        public DraftFile $old,
        public DraftFile $new,
    ) {}

    /**
     * The private-disk folder that holds this draft's files.
     */
    public function directory(): string
    {
        return "drafts/{$this->id}";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        $id = $data['id'] ?? null;
        $old = is_array($data['old'] ?? null) ? DraftFile::fromArray($data['old']) : null;
        $new = is_array($data['new'] ?? null) ? DraftFile::fromArray($data['new']) : null;

        if (! is_string($id) || $id === '' || $old === null || $new === null) {
            return null;
        }

        return new self(id: $id, old: $old, new: $new);
    }

    /**
     * @return array{id: string, old: array{name: string, path: string, size: int}, new: array{name: string, path: string, size: int}}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'old' => $this->old->toArray(),
            'new' => $this->new->toArray(),
        ];
    }

    /**
     * @return array{id: string, old: array{name: string, size: int}, new: array{name: string, size: int}}
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'old' => $this->old->toFrontendArray(),
            'new' => $this->new->toFrontendArray(),
        ];
    }
}
