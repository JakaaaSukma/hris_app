<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\FaceReferenceService;
use App\Services\TwoFactorOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    /**
     * Format standard user, employee, and permission payload for mobile clients.
     */
    protected function formatUserPayload(User $user): array
    {
        $user->loadMissing('employee');
        $emp = $user->employee;
        $hasFaceRef = $user->hasVerifiedFaceProfile();

        $faceRefUrl = null;
        if ($emp && $hasFaceRef) {
            $ver = $emp->face_reference_captured_at?->timestamp ?? $emp->updated_at?->timestamp ?? time();
            $faceRefUrl = route('api.auth.avatar', $emp->id) . '?v=' . $ver;
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'department' => $user->department,
                'sub_department' => $user->sub_department,
                'employee_id' => $user->employee_id,
                'has_verified_face_profile' => $hasFaceRef,
                'face_reference_url' => $faceRefUrl,
            ],
            'employee' => $emp ? [
                'id' => $emp->id,
                'nip' => $emp->nip,
                'name' => $emp->name,
                'position' => $emp->position,
                'department' => $emp->department,
                'phone' => $emp->phone,
                'address' => $emp->address,
                'join_date' => $emp->join_date,
                'annual_leave_quota' => $emp->annual_leave_quota,
                'annual_leave_used' => $emp->annual_leave_used,
                'annual_leave_remaining' => max(0, ($emp->annual_leave_quota ?? 12) - ($emp->annual_leave_used ?? 0)),
                'has_verified_face_profile' => $hasFaceRef,
                'face_reference_url' => $faceRefUrl,
                'face_reference_captured_at' => $emp->face_reference_captured_at?->toIso8601String(),
            ] : null,
            'permissions' => [
                'can_face_clock' => $user->canFaceClock(),
                'can_approve_leaves' => $user->canApproveLeaves(),
                'can_view_client_contracts' => $user->canViewClientContracts(),
                'can_manage_client_contracts' => $user->canManageClientContracts(),
                'can_manage_invoices' => $user->canManageInvoices(),
                'is_manager' => $user->isManager(),
                'is_direktur' => $user->isDirektur(),
                'is_karyawan' => $user->isKaryawan(),
                'is_sekretaris' => $user->isSekretaris(),
            ],
        ];
    }

    /**
     * Mobile Login API via Bearer Token (Sanctum)
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password yang Anda masukkan salah.',
            ], 401);
        }

        $deviceName = $request->device_name ?: 'Android HRIS Mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat datang di HRIS Mobile.',
            'data' => array_merge([
                'token' => $token,
                'token_type' => 'Bearer',
            ], $this->formatUserPayload($user)),
        ]);
    }

    /**
     * Get Current Authenticated User & Employee Profile
     */
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->formatUserPayload($request->user()),
        ]);
    }

    /**
     * Update Profile Data (Name / Phone / Address)
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Profil karyawan tidak ditemukan untuk akun ini.',
            ], 422);
        }

        $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
        ]);

        if ($request->filled('name')) {
            $user->name = trim($request->input('name'));
            $user->save();
            $employee->name = $user->name;
        }

        if ($request->has('phone')) {
            $employee->phone = $request->input('phone');
        }
        if ($request->has('address')) {
            $employee->address = $request->input('address');
        }
        $employee->save();

        ActivityLog::record(
            'UPDATE_PROFILE_MOBILE',
            'Profil Pengguna',
            'Pengguna memperbarui data profil melalui aplikasi mobile.',
            ['user_id' => $user->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUserPayload($user->fresh('employee')),
        ]);
    }

    /**
     * Capture Live Camera Profile Photo as Official Face ID Reference
     */
    public function captureFacePhoto(Request $request, FaceReferenceService $faceService)
    {
        $request->validate([
            'photo' => 'required|string',
        ], [
            'photo.required' => 'Ambil foto wajah melalui kamera langsung terlebih dahulu.',
        ]);

        $user = $request->user();
        $employee = $user->employee;

        $saveResult = $faceService->saveLiveCameraAvatar($user, $employee, $request->input('photo'));
        if (!$saveResult['success']) {
            return response()->json([
                'success' => false,
                'message' => $saveResult['message'],
            ], 422);
        }

        ActivityLog::record(
            'UPDATE_FACE_REFERENCE',
            'Profil & Face ID',
            'Pengguna memasang foto profil kamera langsung melalui aplikasi mobile sebagai acuan verifikasi Face ID.',
            ['employee_id' => $employee->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Foto profil acuan Face ID berhasil disimpan.',
            'data' => array_merge([
                'avatar_url' => $saveResult['api_avatar_url'],
                'captured_at' => $saveResult['captured_at'],
            ], $this->formatUserPayload($user->fresh('employee'))),
        ]);
    }

    /**
     * Stream Reference Avatar Image Safely
     */
    public function avatar($employeeId, FaceReferenceService $faceService)
    {
        $employee = Employee::findOrFail($employeeId);

        return $faceService->streamAvatarResponse($employee);
    }

    /**
     * Send 2FA Email OTP for Logged-in Password Change
     */
    public function sendPasswordOtp(Request $request, TwoFactorOtpService $otpService)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini terlebih dahulu.',
        ]);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini yang Anda masukkan salah.',
            ], 422);
        }

        $result = $otpService->sendOtp($user, 'change_password', $request->ip(), $request->userAgent(), true);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Verify OTP & Update Password for Logged-in User
     */
    public function updatePasswordWithOtp(Request $request, TwoFactorOtpService $otpService)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
            'otp' => 'required|digits:6',
        ], [
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'otp.digits' => 'Kode OTP verifikasi harus 6 digit angka.',
        ]);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini yang Anda masukkan salah.',
            ], 422);
        }

        $verify = $otpService->verifyOtp($user, 'change_password', $request->input('otp'));
        if (!$verify['valid']) {
            return response()->json([
                'success' => false,
                'message' => $verify['message'],
            ], 422);
        }

        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        ActivityLog::record(
            'UPDATE_PASSWORD_MOBILE',
            'Keamanan Akun',
            'Pengguna memperbarui kata sandi melalui aplikasi mobile dengan verifikasi 2FA OTP email.',
            ['ip' => $request->ip()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi akun berhasil diperbarui.',
        ]);
    }

    /**
     * Public: Send 2FA Email OTP for Self-Service Forgot Password
     */
    public function sendForgotPasswordOtp(Request $request, TwoFactorOtpService $otpService)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', trim($request->input('email')))->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat email tersebut tidak terdaftar dalam sistem HRIS.',
            ], 404);
        }

        $result = $otpService->sendOtp($user, 'forgot_password', $request->ip(), $request->userAgent(), true);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Public: Verify OTP & Reset Password
     */
    public function resetForgotPassword(Request $request, TwoFactorOtpService $otpService)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', trim($request->input('email')))->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna tidak ditemukan.',
            ], 404);
        }

        $verify = $otpService->verifyOtp($user, 'forgot_password', $request->input('otp'));
        if (!$verify['valid']) {
            return response()->json([
                'success' => false,
                'message' => $verify['message'],
            ], 422);
        }

        $user->password = Hash::make($request->input('password'));
        $user->save();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'RESET_PASSWORD_2FA_MOBILE',
            'module' => 'Keamanan Akun',
            'description' => 'Pengguna mereset kata sandi melalui aplikasi mobile menggunakan verifikasi OTP email.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi Anda berhasil direset. Silakan masuk dengan kata sandi baru.',
        ]);
    }

    /**
     * Store or Update FCM Device Token for Push Notifications
     */
    public function updateFcmToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $user = $request->user();
        $user->update([
            'fcm_token' => $request->fcm_token,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Token FCM berhasil diperbarui.',
        ]);
    }

    /**
     * Logout and Revoke Current Sanctum Token
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout. Sesi token telah dicabut.',
        ]);
    }
}
