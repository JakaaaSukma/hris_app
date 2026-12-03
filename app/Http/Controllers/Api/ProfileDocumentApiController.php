<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\UserDocument;
use App\Traits\ValidatesFileUpload;
use Illuminate\Http\Request;

class ProfileDocumentApiController extends Controller
{
    use ValidatesFileUpload;

    /**
     * List Supporting Documents Belonging to Authenticated User
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $documents = UserDocument::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get([
                'id',
                'user_id',
                'employee_id',
                'title',
                'category',
                'original_filename',
                'mime_type',
                'file_size',
                'notes',
                'created_at',
            ])
            ->map(function (UserDocument $doc) {
                return [
                    'id' => $doc->id,
                    'title' => $doc->title,
                    'category' => $doc->category,
                    'category_label' => $doc->category_label,
                    'original_filename' => $doc->original_filename,
                    'mime_type' => $doc->mime_type,
                    'file_size' => (int) $doc->file_size,
                    'formatted_size' => $doc->formatted_size,
                    'notes' => $doc->notes,
                    'created_at' => $doc->created_at?->toIso8601String(),
                    'created_at_label' => $doc->created_at?->format('d M Y H:i'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => UserDocument::categoryOptions(),
                'documents' => $documents,
            ],
        ]);
    }

    /**
     * Upload Supporting Document to Database
     */
    public function store(Request $request)
    {
        $user = $request->user();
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
            return response()->json([
                'success' => false,
                'message' => $secCheck['message'],
            ], 422);
        }

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca isi berkas dokumen.',
            ], 422);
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

        ActivityLog::record(
            'UPLOAD_DOCUMENT_MOBILE',
            'Berkas Profil',
            "Pengguna mengunggah berkas pendukung '{$doc->title}' ({$doc->category_label}) melalui aplikasi mobile.",
            ['document_id' => $doc->id]
        );

        return response()->json([
            'success' => true,
            'message' => "Berkas '{$doc->title}' berhasil diunggah ke database.",
            'data' => [
                'id' => $doc->id,
                'title' => $doc->title,
                'category' => $doc->category,
                'category_label' => $doc->category_label,
                'original_filename' => $doc->original_filename,
                'mime_type' => $doc->mime_type,
                'formatted_size' => $doc->formatted_size,
            ],
        ], 201);
    }

    /**
     * Stream / Download Supporting Document (Owner, HR Manager, or Director)
     */
    public function view(Request $request, $id)
    {
        $authUser = $request->user();
        $doc = UserDocument::findOrFail($id);

        if (!$authUser->canAccessUserDocuments((int) $doc->user_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki hak akses ke berkas ini.',
            ], 403);
        }

        $binary = base64_decode($doc->file_content, true);
        if ($binary === false) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas dokumen di database rusak atau tidak valid.',
            ], 500);
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc->original_filename);

        return response($binary, 200, [
            'Content-Type' => $doc->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
        ]);
    }

    /**
     * Delete Supporting Document Owned by Authenticated User
     */
    public function destroy(Request $request, $id)
    {
        $authUser = $request->user();
        $doc = UserDocument::findOrFail($id);

        if ((int) $doc->user_id !== (int) $authUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda hanya dapat menghapus berkas milik Anda sendiri.',
            ], 403);
        }

        $title = $doc->title;
        $doc->delete();

        ActivityLog::record(
            'DELETE_DOCUMENT_MOBILE',
            'Berkas Profil',
            "Pengguna menghapus berkas pendukung '{$title}' melalui aplikasi mobile.",
            ['document_id' => (int) $id]
        );

        return response()->json([
            'success' => true,
            'message' => "Berkas '{$title}' berhasil dihapus.",
        ]);
    }
}

