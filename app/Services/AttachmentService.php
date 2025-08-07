<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    private array $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/svg+xml',
        'application/pdf',
        'application/zip',
        'application/x-zip-compressed',
        'image/vnd.adobe.photoshop',
        'application/postscript', // .ai files
        'video/mp4',
        'video/quicktime',
        'audio/wav',
        'audio/mpeg',
        'text/plain',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private int $maxFileSize = 31457280; // 30MB in bytes

    public function store(UploadedFile $file, $attachable, string $disk = 'local'): Attachment
    {
        $this->validateFile($file);

        $uuid = (string) Str::uuid();
        $filename = $uuid . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('attachments', $filename, $disk);

        $attachment = Attachment::create([
            'uuid' => $uuid,
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'path' => $path,
            'disk' => $disk,
            'attachable_type' => get_class($attachable),
            'attachable_id' => $attachable->id,
            'is_quarantined' => true, // Quarantine until scanned
        ]);

        // Queue virus scan
        $this->queueVirusScan($attachment);

        return $attachment;
    }

    public function validateFile(UploadedFile $file): void
    {
        if ($file->getSize() > $this->maxFileSize) {
            throw new \InvalidArgumentException('File size exceeds maximum allowed size of 30MB.');
        }

        if (!in_array($file->getMimeType(), $this->allowedMimeTypes)) {
            throw new \InvalidArgumentException('File type not allowed: ' . $file->getMimeType());
        }

        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Invalid file upload.');
        }
    }

    public function download(string $uuid): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $attachment = Attachment::where('uuid', $uuid)->firstOrFail();

        if ($attachment->is_quarantined) {
            throw new \Exception('File is quarantined and cannot be downloaded.');
        }

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_filename
        );
    }

    public function delete(Attachment $attachment): bool
    {
        // Delete physical file
        if (Storage::disk($attachment->disk)->exists($attachment->path)) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        // Delete database record
        return $attachment->delete();
    }

    private function queueVirusScan(Attachment $attachment): void
    {
        // In a real implementation, this would queue a job for ClamAV scanning
        // For now, we'll simulate by marking as scanned after a delay
        dispatch(function () use ($attachment) {
            // Simulate virus scan
            sleep(1);
            
            // In reality, you'd run: clamscan /path/to/file
            // For demo purposes, we'll assume all files are clean
            $attachment->markAsScanned();
        })->delay(now()->addSeconds(5));
    }

    public function getAttachmentsByType(string $type): \Illuminate\Database\Eloquent\Collection
    {
        return Attachment::where('attachable_type', $type)
            ->where('is_quarantined', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getTotalStorageUsed(): int
    {
        return Attachment::sum('size');
    }

    public function getStorageUsageByMimeType(): array
    {
        return Attachment::selectRaw('mime_type, SUM(size) as total_size, COUNT(*) as file_count')
            ->groupBy('mime_type')
            ->orderBy('total_size', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'mime_type' => $item->mime_type,
                    'total_size' => $item->total_size,
                    'file_count' => $item->file_count,
                    'human_size' => $this->formatBytes($item->total_size),
                ];
            })
            ->toArray();
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
