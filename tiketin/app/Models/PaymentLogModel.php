<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentLogModel extends Model
{
    protected $table            = 'payment_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'payment_id',
        'gateway_event_id',
        'payload',
        'signature_valid',
        'processed_at',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'id'               => 'permit_empty|is_natural_no_zero',
        'payment_id'       => 'permit_empty|is_natural_no_zero',
        'gateway_event_id' => 'permit_empty|max_length[120]|is_unique[payment_logs.gateway_event_id,id,{id}]',
        'payload'          => 'required|string',
    ];

    public function hasProcessedValidEvent(string $gatewayEventId): bool
    {
        return $this->where('gateway_event_id', $gatewayEventId)
            ->where('signature_valid', true)
            ->countAllResults() > 0;
    }
}
