<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Employee;
use App\Models\UserDocument;
use App\Services\TwoFactorOtpService;
use App\Traits\ValidatesFileUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use ValidatesFileUpload;

    public function edit()
    {
        $user = Auth::user();
        $employee = $user->employee;

        // Ambil daftar perangkat aktif akun saat ini
        $activeDevices = \App\Models\UserDevice::where('user_id', $user->id)
            ->orderBy('last_active_at', 'desc')
            ->get();

        // Ambil riwayat log login akun (15 terakhir)
        $loginLogs = \App\Models\LoginLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get();

        // Ambil riwayat log aktivitas akun (20 terakhir)
        $activityLogs = \App\Models\ActivityLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        $userDocuments = UserDocument::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'user_id', 'employee_id', 'title', 'category', 'original_filename', 'mime_type', 'file_size', 'notes', 'created_at']);

        $documentCategories = UserDocument::categoryOptions();
        $currentSessionId = session()->getId();

        return view('profile.edit', compact(
            'user',
            'employee',
            'activeDevices',
            'loginLogs',
            'activityLogs',
            'userDocuments',
            'documentCategories',
            'currentSessionId'
        ));
    }

    /**
     * Kirim Kode OTP 2FA via SMTP untuk Verifikasi Penggantian Password Mandiri.
     */
    public function sendPasswordOtp(Request $request, TwoFactorOtpService $otpService)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|string',
        ], [
            'current_password.required' => 'Masukkan password saat ini terlebih dahulu sebelum meminta kode OTP.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini yang Anda masukkan salah.',
                ], 422);
            }
            return back()->withErrors(['current_password' => 'Password saat ini yang Anda masukkan salah.']);
        }

        $sendResult = $otpService->sendOtp($user, 'change_password', $request->ip(), $request->userAgent(), true);

        if ($request->expectsJson()) {
            return response()->json($sendResult, $sendResult['success'] ? 200 : 422);
        }

        if (!$sendResult['success']) {
            return back()->withErrors(['password_otp' => $sendResult['message']]);
        }

        return back()->with('success', $sendResult['message']);
    }

    public function update(Request $request, TwoFactorOtpService $otpService)
    {
        $user = Auth::user();
        $employee = $user->employee;

        if ($request->hasFile('avatar_file') || $request->filled('avatar_url')) {
            return back()->withErrors([
                'live_avatar_photo' => 'Foto profil wajib diambil langsung melalui kamera saat itu juga, tidak dapat diunggah dari galeri atau URL eksternal.',
            ])->withInput();
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:30',
            'live_avatar_photo' => 'nullable|string',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
            'password_otp' => 'nullable|digits:6',
        ], [
            'password_otp.digits' => 'Kode OTP verifikasi harus berupa 6 digit angka.',
        ]);

        $passwordChanged = false;

        // Cek jika user ingin mengubah password -> Wajib verifikasi password lama + OTP Email 2FA
        if ($request->filled('new_password')) {
            if (!$request->filled('current_password')) {
                return back()->withErrors(['current_password' => 'Masukkan password saat ini untuk memverifikasi penggantian password.']);
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Password saat ini yang Anda masukkan salah.']);
            }

            if (!$request->filled('password_otp')) {
                return back()->withErrors(['password_otp' => 'Kode OTP verifikasi 2 langkah wajib diisi. Klik "Kirim Kode OTP" terlebih dahulu.']);
            }

            $verifyResult = $otpService->verifyOtp($user, 'change_password', $request->input('password_otp'));
            if (!$verifyResult['valid']) {
                return back()->withErrors(['password_otp' => $verifyResult['message']]);
            }

            $user->password = Hash::make($request->new_password);
            $passwordChanged = true;
        }

        // Handle Foto Profil Kamera Langsung (Acuan Face ID)
        $avatarPath = null;
        if ($request->filled('live_avatar_photo')) {
            $saveResult = $this->saveLiveCameraAvatar($user, $employee, $request->input('live_avatar_photo'));
            if (!$saveResult['success']) {
                return back()->withErrors(['live_avatar_photo' => $saveResult['message']])->withInput();
            }
            $avatarPath = $saveResult['avatar_url'];
        }

        // Update User Model
        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();

        // Update Employee Model jika terhubung
        if ($employee) {
            $employee->name = $request->name;
            $employee->email = $request->email;
            if ($request->filled('phone')) {
                $employee->phone = $request->phone;
            }
            $employee->save();
        }

        // Catat Log Aktivitas
        if ($passwordChanged) {
            \App\Models\ActivityLog::record(
                'UPDATE_PASSWORD',
                'Keamanan Akun',
                'Pengguna berhasil memperbarui kata sandi akun.',
                ['ip' => $request->ip()]
            );
        }

        \App\Models\ActivityLog::record(
            'UPDATE_PROFILE',
            'Profil Pengguna',
            'Pengguna memperbarui informasi profil akun (Nama/Email/Foto).',
            [
                'name' => $user->name,
                'email' => $user->email,
                'avatar_updated' => !is_null($avatarPath),
            ]
        );

        return back()->with('success', 'Profil dan informasi akun Anda berhasil diperbarui.');
    }

    /**
     * Terminasi / Kick Sesi Perangkat Tertentu Secara Manual
     */
    public function terminateDevice(Request $request, $id)
    {
        $user = Auth::user();
        $device = \App\Models\UserDevice::where('user_id', $user->id)->findOrFail($id);

        // Jangan izinkan kick sesi yang sedang aktif digunakan sekarang via tombol ini (harus lewat logout biasa)
        if ($device->session_id === session()->getId()) {
            return back()->with('error', 'Untuk keluar dari perangkat saat ini, silakan gunakan tombol Logout.');
        }

        $deviceName = $device->device_name;
        $sessionId = $device->session_id;

        // Hapus file sesi fisik jika ada
        $sessionFilePath = storage_path('framework/sessions/' . $sessionId);
        if (\Illuminate\Support\Facades\File::exists($sessionFilePath)) {
            @\Illuminate\Support\Facades\File::delete($sessionFilePath);
        }

        $device->delete();

        // Catat log
        \App\Models\LoginLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => 'terminated',
            'ip_address' => $device->ip_address,
            'user_agent' => $device->user_agent,
            'device_name' => $deviceName,
            'failure_reason' => 'Sesi diakhiri secara manual oleh pengguna melalui Pengaturan Akun.',
        ]);

        \App\Models\ActivityLog::record(
            'TERMINATE_DEVICE',
            'Keamanan Akun',
            "Pengguna memutuskan sesi perangkat '{$deviceName}'.",
            ['session_id' => $sessionId]
        );

        return back()->with('success', "Sesi perangkat {$deviceName} berhasil dihentikan.");
    }

    /**
     * Simpan Foto Profil Hasil Pengambilan Kamera Langsung Sebagai Acuan Face ID.
     */
    public function captureFacePhoto(Request $request)
    {
        $user = Auth::user();
        $employee = $user->employee;

        if (!$employee) {
            $message = 'Profil karyawan tidak ditemukan untuk akun ini.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }

        $request->validate([
            'photo' => 'required|string',
        ], [
            'photo.required' => 'Ambil foto wajah melalui kamera terlebih dahulu.',
        ]);

        $saveResult = $this->saveLiveCameraAvatar($user, $employee, $request->input('photo'));
        if (!$saveResult['success']) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $saveResult['message']], 422)
                : back()->withErrors(['live_avatar_photo' => $saveResult['message']]);
        }

        \App\Models\ActivityLog::record(
            'UPDATE_FACE_REFERENCE',
            'Profil & Face ID',
            'Pengguna memasang foto profil kamera langsung sebagai acuan verifikasi Face ID.',
            ['employee_id' => $employee->id]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Foto profil acuan Face ID berhasil disimpan.',
                'avatar_url' => $saveResult['avatar_url'],
            ]);
        }

        return back()->with('success', 'Foto profil kamera langsung berhasil disimpan sebagai acuan Face ID Anda.');
    }

    /**
     * Stream Foto Profil Acuan Face ID secara Aman (Bypass cPanel Symlink).
     */
    public function streamAvatar($employeeId)
    {
        $employee = Employee::findOrFail($employeeId);

        if (empty($employee->face_reference_photo)) {
            abort(404, 'Foto acuan Face ID belum tersedia.');
        }

        $disk = Storage::disk('public');
        if ($disk->exists($employee->face_reference_photo)) {
            return response($disk->get($employee->face_reference_photo), 200, [
                'Content-Type' => $disk->mimeType($employee->face_reference_photo) ?: 'image/jpeg',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        $fullPath = storage_path('app/public/' . $employee->face_reference_photo);
        if (file_exists($fullPath)) {
            return response(file_get_contents($fullPath), 200, [
                'Content-Type' => mime_content_type($fullPath) ?: 'image/jpeg',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        abort(404, 'Berkas foto profil tidak ditemukan.');
    }

    /**
     * Unggah Berkas Pendukung / Sertifikat ke Database.
     */
    public function storeDocument(Request $request)
    {
        $user = Auth::user();
        $allowedCategories = array_keys(UserDocument::categoryOptions());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|in:' . implode(',', $allowedCategories),
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
            'notes' => 'nullable|string|max:1000',
        ], [
            'document_file.required' => 'Pilih berkas dokumen pendukung terlebih dahulu.',
            'document_file.mimes' => 'Format dokumen harus PDF, JPG, PNG, WEBP, DOC, atau DOCX.',
            'document_file.max' => 'Ukuran dokumen maksimal 10 MB.',
        ]);

        $file = $request->file('document_file');
        $secCheck = $this->validateUploadSecurity($file, 'document', 10);
        if (!$secCheck['safe']) {
            return back()->withInput()->withErrors(['document_file' => $secCheck['message']]);
        }

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false) {
            return back()->withInput()->withErrors(['document_file' => 'Gagal membaca isi berkas dokumen.']);
        }

        $doc = UserDocument::create([
            'user_id' => $user->id,
            'employee_id' => $user->employee_id ?? $user->employee?->id,
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'file_content' => base64_encode($rawBytes),
            'notes' => $validated['notes'] ?? null,
        ]);

        \App\Models\ActivityLog::record(
            'UPLOAD_DOCUMENT',
            'Berkas Profil',
            "Pengguna mengunggah berkas pendukung '{$doc->title}' ({$doc->category_label}) ke database.",
            ['document_id' => $doc->id]
        );

        return back()->with('success', "Berkas '{$doc->title}' berhasil diunggah dan tersimpan di database.");
    }

    /**
     * Akses / Unduh Berkas Pendukung dari Database (Khusus Pemilik, Manager HR, & Direktur).
     */
    public function viewDocument($id)
    {
        $authUser = Auth::user();
        $doc = UserDocument::findOrFail($id);

        if (!$authUser->canAccessUserDocuments((int) $doc->user_id)) {
            abort(403, 'Akses Ditolak: Berkas pendukung profil hanya dapat diakses oleh pemilik berkas atau Manager HR.');
        }

        $binary = base64_decode($doc->file_content, true);
        if ($binary === false) {
            abort(500, 'Berkas dokumen di database rusak atau tidak valid.');
        }

        $disposition = (str_starts_with($doc->mime_type, 'image/') || $doc->mime_type === 'application/pdf')
            ? 'inline'
            : 'attachment';

        $safeFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc->original_filename);

        return response($binary, 200, [
            'Content-Type' => $doc->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
        ]);
    }

    /**
     * Hapus Berkas Pendukung Milik Pengguna Sendiri dari Database.
     */
    public function destroyDocument($id)
    {
        $authUser = Auth::user();
        $doc = UserDocument::findOrFail($id);

        if ((int) $doc->user_id !== (int) $authUser->id) {
            abort(403, 'Akses Ditolak: Anda hanya dapat menghapus berkas milik Anda sendiri.');
        }

        $title = $doc->title;
        $doc->delete();

        \App\Models\ActivityLog::record(
            'DELETE_DOCUMENT',
            'Berkas Profil',
            "Pengguna menghapus berkas pendukung '{$title}' dari database.",
            ['document_id' => (int) $id]
        );

        return back()->with('success', "Berkas '{$title}' berhasil dihapus.");
    }

    private function saveLiveCameraAvatar(User $user, ?Employee $employee, string $base64Data): array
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
        $newPath = 'face_references/emp_' . $employee->id . '_' . time() . '.' . $ext;

        if (!empty($employee->face_reference_photo) && Storage::disk('public')->exists($employee->face_reference_photo)) {
            Storage::disk('public')->delete($employee->face_reference_photo);
        }

        Storage::disk('public')->put($newPath, $decoded);

        $avatarRoute = route('profile.avatar', $employee->id) . '?v=' . time();
        $employee->face_reference_photo = $newPath;
        $employee->face_reference_captured_at = now();
        $employee->avatar_url = $avatarRoute;
        $employee->save();

        return ['success' => true, 'avatar_url' => $avatarRoute];
    }
}
