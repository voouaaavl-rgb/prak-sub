<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $table = 'event_tickets';

    public function registrations() { return $this->hasMany(Registration::class, 'ticket_id'); }

    public function rule(): ?array { return json_decode((string) $this->special_validity, true) ?: null; }

    public function description(): ?string
    {
        $r = $this->rule();
        return match ($r['type'] ?? null) {
            'date' => __('Available until :date', ['date' => \Carbon\Carbon::parse($r['date'])->translatedFormat(__('F j, Y'))]),
            'amount' => __(':count tickets available', ['count' => $r['amount']]),
            default => null,
        };
    }

    public function available(): bool
    {
        $r = $this->rule();
        if (($r['type'] ?? null) === 'date') {
            $until = \Carbon\Carbon::parse($r['date']);
            // дата без времени действует до конца дня
            return now()->lte(strlen($r['date']) === 10 ? $until->endOfDay() : $until);
        }
        if (($r['type'] ?? null) === 'amount') {
            return $this->registrations()->count() < $r['amount'];
        }
        return true;
    }
}
