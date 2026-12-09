<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Task extends Model
{
    protected $fillable = [
        'title',
        'category',
        'status',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    // Label mata kuliah
    public static array $mataKuliahLabels = [
        'pwl'  => 'Pemrograman Web Lanjut',
        'ppm'  => 'Pemrograman Mobile',
        'api'  => 'Pemrograman API',
        'ppl'  => 'Pengujian Perangkat Lunak',
        'stat' => 'Statistika',
        'uix'  => 'Desain UI/UX',
    ];

    public static array $statusLabels = [
        'todo' => 'Belum Mulai',
        'wip'  => 'Sedang Dikerjakan',
        'done' => 'Selesai',
    ];

    // Hitung mundur deadline
    public function getDaysLeftAttribute(): ?int
    {
        if (!$this->deadline) return null;
        return (int) now()->startOfDay()->diffInDays($this->deadline, false);
    }

    // Deadline mendesak (kurang dari 2 hari)
    public function getIsUrgentAttribute(): bool
    {
        $d = $this->days_left;
        return $d !== null && $d >= 0 && $d <= 2 && $this->status !== 'done';
    }

    public function getMataKuliahLabelAttribute(): string
    {
        return self::$mataKuliahLabels[$this->category] ?? $this->category;
    }

    public function getStatusLabelAttribute(): string
    {
        if (isset(self::$statusLabels[$this->status])) {
            return self::$statusLabels[$this->status];
        }

        if (in_array($this->status, self::$statusLabels, true)) {
            return $this->status;
        }

        return $this->status;
    }
}