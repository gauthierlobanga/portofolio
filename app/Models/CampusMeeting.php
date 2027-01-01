<?php

namespace App\Models;

use Database\Factories\CampusMeetingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CampusMeeting extends Model
{
    private const CALENDAR_DURATION_MINUTES = 60;

    /** @use HasFactory<CampusMeetingFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = [
        'student_id',
        'trainer_id',
        'campus_project_id',
        'topic',
        'modality',
        'requested_at',
        'starts_at',
        'status',
        'meeting_url',
        'student_note',
        'trainer_note',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'starts_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CampusProject::class, 'campus_project_id');
    }

    /** @return HasOne<CampusMeetingMinute, $this> */
    public function minutes(): HasOne
    {
        return $this->hasOne(CampusMeetingMinute::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CampusMeetingTask::class);
    }

    /**
     * @return array{google: string, microsoft: string}|null
     */
    public function calendarUrls(bool $includeMeetingLink = true): ?array
    {
        if ($this->starts_at === null || ! in_array($this->status, ['requested', 'confirmed'], true)) {
            return null;
        }

        $meetingUrl = $includeMeetingLink ? $this->meeting_url : null;
        $start = $this->starts_at->copy();
        $end = $start->copy()->addMinutes(self::CALENDAR_DURATION_MINUTES);
        $googleStart = $start->copy()->utc();
        $googleEnd = $end->copy()->utc();
        $details = implode("\n", array_filter([
            __('campus.meeting_calendar.duration'),
            __('campus.meeting_calendar.mode', ['modality' => __('campus.modality.'.$this->modality)]),
            $this->status === 'requested' ? __('campus.meeting_calendar.pending') : null,
            filled($meetingUrl) ? __('campus.meeting_calendar.join_link', ['url' => $meetingUrl]) : null,
        ]));

        return [
            'google' => 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE',
                'text' => $this->topic,
                'dates' => $googleStart->format('Ymd\\THis\\Z').'/'.$googleEnd->format('Ymd\\THis\\Z'),
                'details' => $details,
                'location' => $meetingUrl ?? '',
            ]),
            'microsoft' => 'https://outlook.office.com/calendar/0/deeplink/compose?'.http_build_query([
                'path' => '/calendar/action/compose',
                'rru' => 'addevent',
                'allday' => 'false',
                'subject' => $this->topic,
                'body' => $details,
                'location' => $meetingUrl ?? '',
                'startdt' => $start->format('Y-m-d\\TH:i:s'),
                'enddt' => $end->format('Y-m-d\\TH:i:s'),
            ]),
        ];
    }
}
