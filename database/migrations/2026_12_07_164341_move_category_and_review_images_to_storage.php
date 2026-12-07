<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/**
 * Category and review images moved from public/uploads to storage/app/public, so every upload
 * lives in storage/. The database stores the same relative paths (category/..., reviews/...),
 * so only the files move.
 */
return new class extends Migration
{
    private const DIRECTORIES = ['category', 'reviews'];

    public function up(): void
    {
        $this->moveDirectories(public_path('uploads'), storage_path('app/public'));
    }

    public function down(): void
    {
        $this->moveDirectories(storage_path('app/public'), public_path('uploads'));
    }

    /**
     * Files that already exist at the target are left alone and the source copy is removed.
     */
    private function moveDirectories(string $fromRoot, string $toRoot): void
    {
        foreach (self::DIRECTORIES as $directory) {
            $from = "{$fromRoot}/{$directory}";

            if (! File::isDirectory($from)) {
                continue;
            }

            foreach (File::allFiles($from) as $file) {
                $target = "{$toRoot}/{$directory}/{$file->getRelativePathname()}";

                File::ensureDirectoryExists(dirname($target));

                if (File::exists($target)) {
                    File::delete($file->getPathname());
                } else {
                    File::move($file->getPathname(), $target);
                }
            }

            File::deleteDirectory($from);
        }
    }
};
