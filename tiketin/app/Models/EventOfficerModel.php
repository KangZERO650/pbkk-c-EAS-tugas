<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table            = 'event_officers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'event_id',
        'officer_id',
        'assigned_at',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'event_id'   => 'required|is_natural_no_zero',
        'officer_id' => 'required|is_natural_no_zero',
    ];

    public function isOfficerAssigned(int $eventId, int $officerId): bool
    {
        return $this->where('event_id', $eventId)
            ->where('officer_id', $officerId)
            ->countAllResults() > 0;
    }

    /**
     * @return list<int>
     */
    public function getAssignedEventIds(int $officerId): array
    {
        $rows = $this->select('event_id')
            ->where('officer_id', $officerId)
            ->findAll();

        return array_map(static fn (array $r): int => (int) $r['event_id'], $rows);
    }
}
