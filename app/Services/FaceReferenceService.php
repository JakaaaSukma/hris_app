<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class FaceReferenceService
{
    /**
     * Validate and store live camera portrait photo as the Face ID reference (DB + disk).
     */
    public function saveLiveCameraAvatar(User $user, ?Employee $employee, string $base64Data): array
    {
        if (!$employee) {
            return ['success' => false, 'message' => 'Data karyawan belum terhubung dengan akun ini.'];
        }

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=]+)$/', trim($base64Data), $matches)) {
            return ['success' => false, 'message' => 'Format foto kamera tidak valid. Gunakan pengambilan kamera langsung.'];
        }

        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || strlen($decoded) < 32) {
            return ['success' => false, 'message' => 'Data gambar kamera rusak atau kosong.'];
        }

        if (strlen($decoded) > 4 * 1024 * 1024) {
            return ['success' => false, 'message' => 'Ukuran foto kamera melebihi batas maksimal 4 MB.'];
        }

        if (@getimagesizefromstring($decoded) === false) {
            return ['success' => false, 'message' => 'Berkas tangkapan kamera bukan gambar valid.'];
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $mimeType = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        $version = time();
        $newPath = 'face_references/emp_' . $employee->id . '_' . $version . '.' . $ext;
        $storedOnDisk = false;

        try {
            $disk = Storage::disk('public');
            if (!empty($employee->face_reference_photo) && $disk->exists($employee->face_reference_photo)) {
                $disk->delete($employee->face_reference_photo);
            }
            $storedOnDisk = (bool) $disk->put($newPath, $decoded);
        } catch (\Throwable $e) {
            $storedOnDisk = false;
        }

        if (!$storedOnDisk) {
            $dir = storage_path('app/public/face_references');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $fallbackFullPath = storage_path('app/public/' . $newPath);
            if (is_dir(dirname($fallbackFullPath)) && is_writable(dirname($fallbackFullPath))) {
                $storedOnDisk = @file_put_contents($fallbackFullPath, $decoded) !== false;
            }
        }

        $hasDbDataColumn = Schema::hasColumn('employees', 'face_reference_data');
        if (!$storedOnDisk && !$hasDbDataColumn) {
            return ['success' => false, 'message' => 'Gagal menyimpan file foto profil ke server. Pastikan direktori storage dapat ditulis.'];
        }

        $relativePath = parse_url(route('profile.avatar', $employee->id), PHP_URL_PATH) ?: route('profile.avatar', $employee->id, false);
        $avatarRoute = $relativePath . '?v=' . $version;

        $employee->face_reference_photo = $newPath;
        $employee->face_reference_captured_at = now();
        $employee->avatar_url = $avatarRoute;

        if ($hasDbDataColumn) {
            $employee->face_reference_data = base64_encode($decoded);
            if (Schema::hasColumn('employees', 'face_reference_mime')) {
                $employee->face_reference_mime = $mimeType;
            }
        }

        $employee->save();

        return [
            'success' => true,
            'avatar_url' => $avatarRoute,
            'api_avatar_url' => route('api.auth.avatar', $employee->id) . '?v=' . $version,
            'captured_at' => $employee->face_reference_captured_at->toIso8601String(),
        ];
    }

    /**
     * Stream stored Face ID reference portrait directly from database or disk fallback.
     */
    public function streamAvatarResponse(Employee $employee): Response
    {
        // 1. Prioritas utama: Data Base64 langsung dari Database (kebal cPanel symlink/izin folder)
        if (!empty($employee->face_reference_data)) {
            $rawData = preg_replace('/^data:image\/\w+;base64,/', '', $employee->face_reference_data);
            $binary = base64_decode($rawData, true);
            if ($binary !== false && strlen($binary) >= 32) {
                return response($binary, 200, [
                    'Content-Type' => $employee->face_reference_mime ?: 'image/jpeg',
                    'Cache-Control' => 'private, max-age=3600',
                ]);
            }
        }

        $photoPath = $employee->face_reference_photo;
        if (empty($photoPath)) {
            abort(404, 'Foto acuan Face ID belum tersedia.');
        }

        // 2. Jika tersimpan sebagai Data URI Base64 di face_reference_photo
        if (str_starts_with($photoPath, 'data:image')) {
            $rawData = preg_replace('/^data:image\/\w+;base64,/', '', $photoPath);
            $binary = base64_decode($rawData, true);
            if ($binary !== false && strlen($binary) >= 32) {
                return response($binary, 200, [
                    'Content-Type' => $employee->face_reference_mime ?: 'image/jpeg',
                    'Cache-Control' => 'private, max-age=3600',
                ]);
            }
        }

        $cleanPath = ltrim($photoPath, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $mimeFromExtension = $this->inferMimeFromPath($cleanPath);

        // 3. Cek via Storage disk public dengan proteksi exception (aman meski tanpa ext-fileinfo)
        try {
            $disk = Storage::disk('public');
            if ($disk->exists($cleanPath)) {
                $content = $disk->get($cleanPath);
                if ($content !== null && $content !== '') {
                    return response($content, 200, [
                        'Content-Type' => $mimeFromExtension,
                        'Cache-Control' => 'private, max-age=3600',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Lanjut ke fallback filesystem fisik
        }

        // 4. Fallback berbagai path fisik (storage_path, public_path/storage, public_path)
        foreach ([
            storage_path('app/public/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            public_path($cleanPath),
        ] as $candidatePath) {
            if (is_file($candidatePath) && is_readable($candidatePath)) {
                $bytes = @file_get_contents($candidatePath);
                if ($bytes !== false && $bytes !== '') {
                    return response($bytes, 200, [
                        'Content-Type' => $mimeFromExtension,
                        'Cache-Control' => 'private, max-age=3600',
                    ]);
                }
            }
        }

        abort(404, 'Berkas foto profil tidak ditemukan.');
    }

    private function inferMimeFromPath(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}

