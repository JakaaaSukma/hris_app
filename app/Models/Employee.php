<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['face_reference_data'];

    protected $casts = [
        'face_reference_captured_at' => 'datetime',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function todayAttendance()
    {
        return $this->hasOne(Attendance::class)->whereDate('date', now()->toDateString());
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function reimbursements()
    {
        return $this->hasMany(Reimbursement::class);
    }

    public function salarySlips()
    {
        return $this->hasMany(SalarySlip::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function createdTasks()
    {
        return $this->hasMany(Task::class, 'created_by');
    }

    public function facilityTickets()
    {
        return $this->hasMany(FacilityTicket::class, 'reported_by');
    }

    public function leadProjects()
    {
        return $this->hasMany(LeadProject::class, 'pic_employee_id');
    }

    public function attendanceExcuses()
    {
        return $this->hasMany(AttendanceExcuse::class);
    }

    public function documents()
    {
        return $this->hasMany(UserDocument::class);
    }

    public function getFaceReferenceUrlAttribute(): ?string
    {
        $hasData = !empty($this->face_reference_data);
        if (!$hasData && empty($this->face_reference_photo)) {
            return null;
        }

        $relativePath = parse_url(route('profile.avatar', $this->id), PHP_URL_PATH) ?: route('profile.avatar', $this->id, false);
        $version = $this->face_reference_captured_at?->timestamp ?? '1';

        return $relativePath . '?v=' . $version;
    }

    public function getAvatarUrlAttribute(?string $value): ?string
    {
        $faceUrl = $this->face_reference_url;
        if ($faceUrl) {
            return $faceUrl;
        }

        if ($value && str_contains($value, '/profile/avatar/')) {
            $path = parse_url($value, PHP_URL_PATH);
            $query = parse_url($value, PHP_URL_QUERY);
            if ($path) {
                return $path . ($query ? '?' . $query : '');
            }
        }

        return $value;
    }
}
