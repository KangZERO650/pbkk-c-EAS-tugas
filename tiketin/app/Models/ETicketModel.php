<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    public const STATUSES = ['Valid', 'Used', 'Cancelled'];

    protected $table            = 'e_tickets';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_item_id',
        'ticket_code',
        'attendee_name',
        'attendee_email',
        'qr_token',
        'status',
        'issued_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'              => 'permit_empty|is_natural_no_zero',
        'booking_item_id' => 'required|is_natural_no_zero',
        'ticket_code'     => 'required|max_length[50]|is_unique[e_tickets.ticket_code,id,{id}]',
        'attendee_name'   => 'required|min_length[2]|max_length[120]',
        'attendee_email'  => 'required|valid_email|max_length[150]',
        'qr_token'        => 'required|max_length[100]|is_unique[e_tickets.qr_token,id,{id}]',
        'status'          => 'required|in_list[Valid,Used,Cancelled]',
    ];

    public function findByCode(string $ticketCode): ?array
    {
        return $this->where('ticket_code', $ticketCode)->first();
    }

    public function findByQrToken(string $qrToken): ?array
    {
        return $this->where('qr_token', $qrToken)->first();
    }
}
