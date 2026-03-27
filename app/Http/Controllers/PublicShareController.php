<?php

namespace App\Http\Controllers;

use App\Models\PublicShare;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PublicShareController extends Controller
{
    /**
     * Generate share link untuk dokumen (AUTH REQUIRED)
     */
    public function generateShareLink(Request $request, $documentId)
    {
        try {
            $document = Document::findOrFail($documentId);

            // Check if already has active share
            $existingShare = $document->activePublicShare;

            if ($existingShare) {
                return response()->json([
                    'success' => true,
                    'share_url' => $existingShare->getShortUrl(),
                    'short_token' => $existingShare->short_token,
                    'message' => 'Link berbagi sudah ada',
                    'share' => [
                        'id' => $existingShare->id,
                        'created_at' => $existingShare->created_at->format('d M Y H:i'),
                        'access_count' => $existingShare->access_count,
                        'expires_at' => $existingShare->formatted_expiration,
                        'is_active' => $existingShare->is_active
                    ]
                ]);
            }

            // Create new share with options from request
            $options = [];

            if ($request->has('expires_in_days')) {
                $options['expires_in_days'] = (int) $request->expires_in_days;
            }

            if ($request->has('max_access')) {
                $options['max_access'] = (int) $request->max_access;
            }

            if ($request->has('password')) {
                $options['password'] = $request->password;
            }

            $share = PublicShare::createShare($document->id, Auth::id(), $options);

            Log::info('Public share created', [
                'document_id' => $document->id,
                'share_id' => $share->id,
                'short_token' => $share->short_token,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'share_url' => $share->getShortUrl(),
                'short_token' => $share->short_token,
                'message' => 'Link berbagi berhasil dibuat',
                'share' => [
                    'id' => $share->id,
                    'created_at' => $share->created_at->format('d M Y H:i'),
                    'access_count' => $share->access_count,
                    'expires_at' => $share->formatted_expiration,
                    'is_active' => $share->is_active
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate share link', [
                'document_id' => $documentId,
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat link berbagi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * View shared document (PUBLIC - NO AUTH REQUIRED)
     */
    public function viewSharedDocument($token)
    {
        try {
            $share = PublicShare::where('short_token', $token)->firstOrFail();

            // Validate share
            if (!$share->isValid()) {
                return view('public.share-expired', [
                    'reason' => $this->getExpirationReason($share)
                ]);
            }

            // Check password if required
            if ($share->hasPassword() && !session()->has("share_verified_{$share->id}")) {
                return view('public.share-password', [
                    'share' => $share,
                    'token' => $token
                ]);
            }

            // Record access
            $share->recordAccess(request());

            // Load document with relationships
            $document = $share->document()->with(['standarAkreditasi', 'additionalDocuments'])->first();

            if (!$document) {
                abort(404, 'Dokumen tidak ditemukan');
            }

            return view('public.shared-document', [
                'document' => $document,
                'share' => $share
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Link berbagi tidak ditemukan');
        } catch (\Exception $e) {
            Log::error('Error viewing shared document', [
                'token' => $token,
                'error' => $e->getMessage()
            ]);

            abort(500, 'Terjadi kesalahan saat mengakses dokumen');
        }
    }

    /**
     * Verify password untuk protected share
     */
    public function verifyPassword(Request $request, $token)
    {
        $request->validate([
            'password' => 'required|string'
        ]);

        try {
            $share = PublicShare::where('short_token', $token)->firstOrFail();

            if ($share->verifyPassword($request->password)) {
                session()->put("share_verified_{$share->id}", true);

                return redirect()->route('public.share.view', $token);
            }

            return back()->withErrors([
                'password' => 'Password salah'
            ])->withInput();

        } catch (\Exception $e) {
            return back()->withErrors([
                'password' => 'Terjadi kesalahan'
            ]);
        }
    }

    /**
     * Revoke share link (AUTH REQUIRED)
     */
    public function revokeShareLink($documentId)
    {
        try {
            $document = Document::findOrFail($documentId);

            $revokedCount = $document->publicShares()
                ->where('is_active', true)
                ->update(['is_active' => false]);

            Log::info('Share links revoked', [
                'document_id' => $documentId,
                'count' => $revokedCount,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Link berbagi berhasil dicabut'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to revoke share link', [
                'document_id' => $documentId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mencabut link berbagi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get share statistics (AUTH REQUIRED)
     */
    public function getShareStats($documentId)
    {
        try {
            $document = Document::findOrFail($documentId);

            $share = $document->activePublicShare;

            if (!$share) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen belum dibagikan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'stats' => [
                    'access_count' => $share->access_count,
                    'last_accessed' => $share->last_accessed_at ? $share->last_accessed_at->diffForHumans() : 'Belum pernah',
                    'created_at' => $share->created_at->format('d M Y H:i'),
                    'expires_at' => $share->formatted_expiration,
                    'is_active' => $share->is_active,
                    'has_password' => $share->hasPassword(),
                    'share_url' => $share->getShortUrl()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan statistik'
            ], 500);
        }
    }

    /**
     * Helper: Get expiration reason
     */
    private function getExpirationReason($share)
    {
        if (!$share->is_active) {
            return 'Link berbagi telah dinonaktifkan';
        }

        if ($share->expires_at && $share->expires_at->isPast()) {
            return 'Link berbagi telah kadaluarsa';
        }

        if ($share->max_access_count && $share->access_count >= $share->max_access_count) {
            return 'Batas akses maksimal telah tercapai';
        }

        return 'Link berbagi tidak valid';
    }

    /**
     * Download file dari shared document (PUBLIC - NO AUTH)
     */
    public function downloadSharedFile($token, $fileId = null)
    {
        try {
            $share = PublicShare::where('short_token', $token)->firstOrFail();

            // Validate share
            if (!$share->isValid()) {
                abort(403, 'Link berbagi tidak valid atau sudah kadaluarsa');
            }

            // Check password if required
            if ($share->hasPassword() && !session()->has("share_verified_{$share->id}")) {
                return redirect()->route('public.share.view', $token);
            }

            $document = $share->document;

            // Download main document
            if ($fileId === null) {
                if (!$document->hasFile()) {
                    abort(404, 'File tidak ditemukan');
                }

                $filePath = storage_path('app/public/' . $document->file_path);

                if (!file_exists($filePath)) {
                    abort(404, 'File tidak ditemukan');
                }

                // Record access
                $share->recordAccess(request());

                return response()->download($filePath, $document->file_name);
            }

            // Download additional document
            $additionalDoc = $document->additionalDocuments()->findOrFail($fileId);

            if (!$additionalDoc->fileExists()) {
                abort(404, 'File tidak ditemukan');
            }

            $filePath = storage_path('app/public/' . $additionalDoc->path_file);

            // Record access
            $share->recordAccess(request());

            return response()->download($filePath, $additionalDoc->nama_file);

        } catch (\Exception $e) {
            Log::error('Error downloading shared file', [
                'token' => $token,
                'file_id' => $fileId,
                'error' => $e->getMessage()
            ]);

            abort(500, 'Terjadi kesalahan saat mengunduh file');
        }
    }

    /**
     * Preview file dari shared document (PUBLIC - NO AUTH)
     */
    public function previewSharedFile($token, $fileId = null)
    {
        try {
            $share = PublicShare::where('short_token', $token)->firstOrFail();

            // Validate share
            if (!$share->isValid()) {
                abort(403, 'Link berbagi tidak valid atau sudah kadaluarsa');
            }

            // Check password if required
            if ($share->hasPassword() && !session()->has("share_verified_{$share->id}")) {
                return redirect()->route('public.share.view', $token);
            }

            $document = $share->document;

            // Preview main document
            if ($fileId === null) {
                if (!$document->hasFile()) {
                    abort(404, 'File tidak ditemukan');
                }

                $filePath = storage_path('app/public/' . $document->file_path);

                if (!file_exists($filePath)) {
                    abort(404, 'File tidak ditemukan');
                }

                // Record access
                $share->recordAccess(request());

                $mimeType = mime_content_type($filePath);

                return response()->file($filePath, [
                    'Content-Type' => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . $document->file_name . '"'
                ]);
            }

            // Preview additional document
            $additionalDoc = $document->additionalDocuments()->findOrFail($fileId);

            if (!$additionalDoc->fileExists()) {
                abort(404, 'File tidak ditemukan');
            }

            $filePath = storage_path('app/public/' . $additionalDoc->path_file);

            // Record access
            $share->recordAccess(request());

            $mimeType = mime_content_type($filePath);

            return response()->file($filePath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . $additionalDoc->nama_file . '"'
            ]);

        } catch (\Exception $e) {
            Log::error('Error previewing shared file', [
                'token' => $token,
                'file_id' => $fileId,
                'error' => $e->getMessage()
            ]);

            abort(500, 'Terjadi kesalahan saat menampilkan file');
        }
    }
}