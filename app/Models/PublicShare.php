<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class PublicShare extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'short_token',
        'secure_token',
        'document_id',
        'shared_by_user_id',
        'expires_at',
        'access_count',
        'max_access_count',
        'last_accessed_at',
        'password_hash',
        'is_active',
        'require_verification',
        'access_logs'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_accessed_at' => 'datetime',
        'is_active' => 'boolean',
        'require_verification' => 'boolean',
        'access_logs' => 'array'
    ];

    // ===== RELATIONSHIPS =====

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function sharedBy()
    {
        return $this->belongsTo(User::class, 'shared_by_user_id');
    }

    // ===== TOKEN GENERATION (SHORT URL LIKE GOOGLE DRIVE) =====

    /**
     * Generate short token (8-10 characters)
     * Format: abc123XYZ (mixed case + numbers untuk keamanan)
     */
    public static function generateShortToken($length = 10)
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        do {
            $token = '';
            $max = strlen($characters) - 1;

            for ($i = 0; $i < $length; $i++) {
                $token .= $characters[random_int(0, $max)];
            }

            // Pastikan token unik
        } while (self::where('short_token', $token)->exists());

        return $token;
    }

    /**
     * Generate secure token (64 characters) untuk extra security
     */
    public static function generateSecureToken()
    {
        do {
            $token = Str::random(64);
        } while (self::where('secure_token', $token)->exists());

        return $token;
    }

    /**
     * Generate complete share dengan short token
     */
    public static function createShare($documentId, $userId = null, $options = [])
    {
        $share = new self();
        $share->short_token = self::generateShortToken();
        $share->secure_token = self::generateSecureToken();
        $share->document_id = $documentId;
        $share->shared_by_user_id = $userId;

        // Optional settings
        if (isset($options['expires_in_days'])) {
            $share->expires_at = now()->addDays($options['expires_in_days']);
        }

        if (isset($options['max_access'])) {
            $share->max_access_count = $options['max_access'];
        }

        if (isset($options['password'])) {
            $share->password_hash = Hash::make($options['password']);
        }

        if (isset($options['require_verification'])) {
            $share->require_verification = $options['require_verification'];
        }

        $share->is_active = true;
        $share->save();

        return $share;
    }

    // ===== VALIDATION & SECURITY =====

    /**
     * Cek apakah share link masih valid
     */
    public function isValid()
    {
        // Cek status aktif
        if (!$this->is_active) {
            return false;
        }

        // Cek expiration
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        // Cek max access count
        if ($this->max_access_count && $this->access_count >= $this->max_access_count) {
            return false;
        }

        return true;
    }

    /**
     * Verify password jika ada
     */
    public function verifyPassword($password)
    {
        if (!$this->password_hash) {
            return true; // No password required
        }

        return Hash::check($password, $this->password_hash);
    }

    /**
     * Cek apakah memerlukan password
     */
    public function hasPassword()
    {
        return !empty($this->password_hash);
    }

    // ===== ACCESS TRACKING =====

    /**
     * Record akses dengan detail (IP, user agent, etc)
     */
    public function recordAccess($request = null)
    {
        $this->increment('access_count');
        $this->last_accessed_at = now();

        // Log akses detail
        if ($request) {
            $accessLog = [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
                'referrer' => $request->header('referer')
            ];

            $logs = $this->access_logs ?? [];
            $logs[] = $accessLog;

            // Keep only last 100 logs
            if (count($logs) > 100) {
                $logs = array_slice($logs, -100);
            }

            $this->access_logs = $logs;
        }

        $this->save();
    }

    // ===== URL GENERATION =====

    /**
     * Get short public URL
     */
    public function getShortUrl()
    {
        return route('public.share.view', ['token' => $this->short_token]);
    }

    /**
     * Get secure URL dengan secure token
     */
    public function getSecureUrl()
    {
        return route('public.share.view', [
            'token' => $this->short_token,
            'secure' => $this->secure_token
        ]);
    }

    // ===== MANAGEMENT =====

    /**
     * Revoke (cabut) akses
     */
    public function revoke()
    {
        $this->is_active = false;
        $this->save();
    }

    /**
     * Extend expiration date
     */
    public function extendExpiration($days)
    {
        if ($this->expires_at) {
            $this->expires_at = $this->expires_at->addDays($days);
        } else {
            $this->expires_at = now()->addDays($days);
        }

        $this->save();
    }

    /**
     * Set password protection
     */
    public function setPassword($password)
    {
        $this->password_hash = Hash::make($password);
        $this->save();
    }

    /**
     * Remove password protection
     */
    public function removePassword()
    {
        $this->password_hash = null;
        $this->save();
    }

    // ===== SCOPES =====

    /**
     * Scope untuk hanya share yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where(function($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>', now());
                    });
    }

    /**
     * Scope untuk share yang expired
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope untuk share oleh user tertentu
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('shared_by_user_id', $userId);
    }

    // ===== ACCESSORS =====

    /**
     * Get formatted expiration date
     */
    public function getFormattedExpirationAttribute()
    {
        if (!$this->expires_at) {
            return 'Permanent';
        }

        if ($this->expires_at->isPast()) {
            return 'Expired';
        }

        return $this->expires_at->locale('id')->diffForHumans();
    }

    /**
     * Get status text
     */
    public function getStatusTextAttribute()
    {
        if (!$this->is_active) {
            return 'Nonaktif';
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'Kadaluarsa';
        }

        if ($this->max_access_count && $this->access_count >= $this->max_access_count) {
            return 'Batas Akses Tercapai';
        }

        return 'Aktif';
    }

    /**
     * Get protection info
     */
    public function getProtectionInfoAttribute()
    {
        $protections = [];

        if ($this->hasPassword()) {
            $protections[] = 'Password';
        }

        if ($this->expires_at) {
            $protections[] = 'Expiration';
        }

        if ($this->max_access_count) {
            $protections[] = 'Access Limit';
        }

        if ($this->require_verification) {
            $protections[] = 'Verification';
        }

        return empty($protections) ? 'Public' : implode(', ', $protections);
    }
}