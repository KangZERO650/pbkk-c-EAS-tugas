<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    public const STATUSES = ['success', 'rejected'];

    protected $table            = 'check_ins';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'e_ticket_id',
        'officer_id',
        'checkin_time',
        'status',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'e_ticket_id'  => 'required|is_natural_no_zero',
        'officer_id'   => 'required|is_natural_no_zero',
        'checkin_time' => 'required',
        'status'       => 'required|in_list[success,rejected]',
    ];
}
