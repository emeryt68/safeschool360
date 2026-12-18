<?php

namespace App\Modules\Incidents;

use App\Models\Attachment;
use App\Models\Incident;
use App\Models\User;
use App\Modules\Audit\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Zdjęcia do zgłoszeń technicznych i sanitarnych (F-09, F-23).
 * Weryfikacja MIME po zawartości, dekodowanie obrazu i ponowne kodowanie (usuwa EXIF),
 * losowy klucz poza katalogiem publicznym. Skan antymalware wyłączony decyzją właściciela produktu.
 */
final class AttachmentService
{
    public function store(User $user, Incident $incident, UploadedFile $file): Attachment
    {
        Gate::forUser($user)->authorize('view', $incident);
        if (! Gate::forUser($user)->allows('attach', $incident)) {
            throw new AuthorizationException('Nie można dodać zdjęcia do tego zgłoszenia.');
        }

        $cfg = config('safeschool.attachments');
        $mime = $file->getMimeType(); // na podstawie zawartości (finfo)
        if (! in_array($mime, $cfg['mimes'], true) || $file->getSize() > $cfg['max_kb'] * 1024) {
            throw ValidationException::withMessages(['file' => 'Dozwolone: JPEG, PNG lub WebP do 5 MB.']);
        }

        $binary = $this->reencode($file->getRealPath(), $mime);
        $key = 'incidents/'.Str::ulid().'.'.['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        Storage::disk($cfg['disk'])->put($key, $binary);

        $a = $incident->attachments()->create([
            'uploaded_by' => $user->id,
            'storage_key' => $key,
            'mime' => $mime,
            'size' => strlen($binary),
            'scan_status' => 'skipped',
            'checksum' => hash('sha256', $binary),
        ]);
        Audit::log('incident.attachment_added', $incident, meta: ['attachment' => $a->public_id]);

        return $a;
    }

    /** Dekodowanie i ponowne kodowanie – odrzuca uszkodzone pliki i usuwa metadane EXIF. */
    private function reencode(string $path, string $mime): string
    {
        $img = @match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
        };
        if (! $img) {
            throw ValidationException::withMessages(['file' => 'Plik nie jest poprawnym obrazem.']);
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = @exif_read_data($path)['Orientation'] ?? 1;
            $img = match ($o) {
                3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img
            };
        }
        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($img, null, 85),
            'image/png' => imagepng($img),
            'image/webp' => imagewebp($img, null, 85),
        };
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
