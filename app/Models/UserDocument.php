<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_id',
        'title',
        'category',
        'original_filename',
        'mime_type',
        'file_size',
        'file_content',
        'notes',
    ];

    protected $hidden = [
        'file_content',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public static function categoryOptions(): array
    {
        return [
            'sertifikat' => 'Sertifikat Kompetensi / Pelatihan',
            'ijazah' => 'Ijazah / Transkrip Nilai',
            'ktp_identitas' => 'Kartu Identitas (KTP / Paspor / SIM)',
            'npwp_bpjs' => 'NPWP / BPJS Kesehatan & Ketenagakerjaan',
            'kontrak_kerja' => 'Dokumen Kontrak / SK Kerja',
            'lainnya' => 'Berkas Pendukung Lainnya',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return static::categoryOptions()[$this->category] ?? ucfirst($this->category);
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
