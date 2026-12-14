<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table            = 'activity_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'activity',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'user_id'     => 'permit_empty|is_natural_no_zero',
        'activity'    => 'required|max_length[100]',
        'description' => 'permit_empty|string',
        'ip_address'  => 'permit_empty|max_length[45]',
    ];

    public function record(?int $userId, string $activity, string $description = '', ?string $ipAddress = null): int|false
    {
        $id = $this->insert([
            'user_id'     => $userId,
            'activity'    => $activity,
            'description' => $description,
            'ip_address'  => $ipAddress ?? '127.0.0.1',
            'created_at'  => date('Y-m-d H:i:s'),
        ], true);

        return $id === false ? false : (int) $id;
    }
}
