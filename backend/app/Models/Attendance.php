<?php
namespace App\Models;

use App\Support\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model {
    /** Au-delà de cette durée sans pointage de départ, l'arrivée est annulée. */
    public const MAX_SHIFT_HOURS = 24;

    protected $fillable = ['user_id','work_date','clock_in','clock_out','minutes_worked','note'];
    protected $casts = ['work_date'=>'date:Y-m-d','clock_in'=>'datetime','clock_out'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }

    /**
     * Supprime les arrivées restées ouvertes plus de 24 h : la journée est comptée comme absence
     * et l'employé peut de nouveau pointer son arrivée. Chaque suppression est inscrite au journal d'activité.
     * Retourne le nombre de pointages annulés.
     */
    public static function expireStale(?int $userId = null): int
    {
        $stale = static::query()
            ->whereNull('clock_out')
            ->where('clock_in', '<=', now()->subHours(self::MAX_SHIFT_HOURS))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get(['id', 'user_id', 'work_date', 'clock_in']);

        foreach ($stale as $row) {
            ActivityLog::record('attendance.expired', $row->user_id, [
                'work_date' => $row->work_date?->toDateString(),
                'clock_in' => $row->clock_in?->toIso8601String(),
            ]);
        }
        if ($stale->isNotEmpty()) {
            static::whereIn('id', $stale->pluck('id'))->delete();
        }

        return $stale->count();
    }
}
