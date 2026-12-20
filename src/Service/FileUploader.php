<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(private SluggerInterface $slugger)
    {
    }

    /**
     * Déplace le fichier dans $directory et retourne son nouveau nom.
     *
     * @throws \Symfony\Component\HttpFoundation\File\Exception\FileException
     */
    public function upload(UploadedFile $file, string $directory): string
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = $this->slugger->slug($originalName);
        $newFilename = $safeName . '-' . uniqid() . '.' . $file->guessExtension();

        $file->move($directory, $newFilename);

        return $newFilename;
    }

    public function remove(string $directory, ?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = $directory . '/' . $filename;

        if (is_file($path)) {
            unlink($path);
        }
    }
}