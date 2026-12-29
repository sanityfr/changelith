<?php

namespace App\Services\Changelith;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stages the two uploaded CSVs of an in-progress comparison.
 *
 * Files are written to the private "local" disk (ADR-05) under `drafts/{id}`,
 * and a pointer to them is kept in the session so the wizard can move between
 * steps without touching the database. The draft is discarded as soon as the
 * comparison is run or the user starts over.
 */
final class ComparisonDraftStore
{
    /** Session key holding the current draft. */
    public const SESSION_KEY = 'comparisons.draft';

    private const DISK = 'local';

    public function __construct(private readonly FilesystemFactory $files) {}

    /**
     * Store both uploads under a new draft and return it.
     */
    public function store(UploadedFile $old, UploadedFile $new): ComparisonDraft
    {
        $id = (string) Str::uuid();
        $directory = "drafts/{$id}";
        $disk = $this->files->disk(self::DISK);

        $disk->putFileAs($directory, $old, 'old.csv');
        $disk->putFileAs($directory, $new, 'new.csv');

        return new ComparisonDraft(
            id: $id,
            old: new DraftFile($old->getClientOriginalName(), "{$directory}/old.csv", (int) $old->getSize()),
            new: new DraftFile($new->getClientOriginalName(), "{$directory}/new.csv", (int) $new->getSize()),
        );
    }

    /**
     * Remember the draft for the rest of the wizard.
     */
    public function put(ComparisonDraft $draft): void
    {
        session()->put(self::SESSION_KEY, $draft->toArray());
    }

    /**
     * The draft staged for the current session, if any.
     */
    public function current(): ?ComparisonDraft
    {
        $data = session()->get(self::SESSION_KEY);

        return is_array($data) ? ComparisonDraft::fromArray($data) : null;
    }

    /**
     * Delete the staged files and forget the session pointer.
     */
    public function forget(): void
    {
        $draft = $this->current();

        if ($draft !== null) {
            $this->delete($draft);
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * Remove a draft's files from the disk.
     */
    public function delete(ComparisonDraft $draft): void
    {
        $this->files->disk(self::DISK)->deleteDirectory($draft->directory());
    }

    /**
     * Absolute path to a draft file, for reading it back (e.g. the parser).
     */
    public function absolutePath(DraftFile $file): string
    {
        return $this->files->disk(self::DISK)->path($file->path);
    }

    /**
     * Move a draft's files into a permanent folder and return their new paths.
     *
     * The draft folder is removed once both files have been moved, so a
     * completed comparison keeps exactly one copy of each upload (ADR-05).
     *
     * @return array{old: string, new: string}
     */
    public function archive(ComparisonDraft $draft, string $directory): array
    {
        $disk = $this->files->disk(self::DISK);

        $disk->move("{$draft->directory()}/old.csv", "{$directory}/old.csv");
        $disk->move("{$draft->directory()}/new.csv", "{$directory}/new.csv");
        $disk->deleteDirectory($draft->directory());

        return [
            'old' => "{$directory}/old.csv",
            'new' => "{$directory}/new.csv",
        ];
    }
}
