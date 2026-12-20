<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Accès aux fichiers privés du bucket MinIO (CV, photos, pièces jointes…).
 *
 * Le bucket n'est jamais public : chaque lien est signé et expire. La signature
 * est faite avec le disque « minio_signer », configuré sur l'adresse publique de
 * MinIO, car une URL signée pour l'hôte interne « minio » ne serait ni joignable
 * depuis le navigateur ni valide si l'on réécrivait son hôte après coup.
 */
class PrivateFile
{
    public const DEFAULT_MINUTES = 30;

    public static function url(?string $path, int $minutes = self::DEFAULT_MINUTES): ?string
    {
        if (blank($path)) {
            return null;
        }

        return Storage::disk('minio_signer')->temporaryUrl($path, now()->addMinutes($minutes));
    }

    /**
     * Contenu en data URI, pour les documents générés côté serveur (dompdf)
     * qui ne peuvent pas télécharger une URL externe.
     */
    public static function dataUri(?string $path): ?string
    {
        if (blank($path) || ! Storage::disk('minio')->exists($path)) {
            return null;
        }

        $disk = Storage::disk('minio');

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
    }
}
