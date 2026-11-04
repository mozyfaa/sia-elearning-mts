<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\GalleryItem;
use App\Models\SchoolProfile;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PublicContentFiles
{
    /** Store replacements first; retire old assets only after the database commits. */
    public function save(Model|Closure $model, array $data, array $uploads, string $directory): void
    {
        $new = [];
        try {
            foreach ($uploads as $field => $file) {
                if (! $file) {
                    continue;
                }
                $path = $file->store($directory, 'public');
                if (! $path) {
                    throw new RuntimeException('Gambar gagal disimpan. Silakan coba lagi.');
                }
                $new[] = $path;

                $data[$field] = $path;
            }
            DB::transaction(function () use ($model, $data, $uploads) {
                $model = $model instanceof Closure ? $model() : $model;
                $old = [];
                foreach ($uploads as $field => $file) {
                    if ($file && $model->getAttribute($field)) {
                        $old[] = $model->getAttribute($field);
                    }
                }
                $model->fill($data)->save();
                DB::afterCommit(fn () => $this->retire($old));
            }, 3);
        } catch (Throwable $e) {
            $this->retire($new);
            throw $e;
        }
    }

    public function delete(Model $model, string $field = 'image'): void
    {
        $path = $model->getAttribute($field);
        DB::transaction(function () use ($model, $path) {
            $model->delete();
            DB::afterCommit(fn () => $this->retire([$path]));
        });
    }

    private function retire(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            // Never delete arbitrary paths or assets still referenced by another record.
            if (! preg_match('~\A(?:school|announcements|gallery)/[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)\z~', $path)) {
                continue;
            }
            try {
                $used = Announcement::where('image', $path)->exists() || GalleryItem::where('image', $path)->exists()
                    || SchoolProfile::where(fn ($q) => $q->where('logo', $path)->orWhere('headmaster_photo', $path)->orWhere('org_structure_image', $path))->exists();
                if (! $used) {
                    Storage::disk('public')->delete($path);
                }
            } catch (Throwable $e) {
                report($e); // A cleanup failure must not undo an already committed content change.
            }
        }
    }
}
