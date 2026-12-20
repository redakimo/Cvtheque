<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MinioSetup extends Command
{
    protected $signature = 'minio:setup';
    protected $description = 'Configure le bucket MinIO et les permissions';

    public function handle(): int
    {
        $this->info('Configuration de MinIO...');

        try {
            $bucket = config('filesystems.disks.minio.bucket', 'cvtheque');

            /** @var \Aws\S3\S3Client $client */
            $client = Storage::disk('minio')->getClient();

            if (!$client->doesBucketExist($bucket)) {
                $this->info("Création du bucket '{$bucket}'...");
                $client->createBucket(['Bucket' => $bucket]);
                $client->waitUntil('BucketExists', ['Bucket' => $bucket]);
            }

            // Test d'écriture
            Storage::disk('minio')->put('test/.gitkeep', '');
            Storage::disk('minio')->delete('test/.gitkeep');

            $this->info("✅ MinIO configuré — bucket: {$bucket}");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Erreur MinIO: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
