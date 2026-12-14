<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    public const STATUSES = ['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'];

    protected $table            = 'bookings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_code',
        'user_id',
        'event_id',
        'booking_date',
        'subtotal',
        'admin_fee',
        'discount',
        'total_amount',
        'status',
        'expired_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'           => 'permit_empty|is_natural_no_zero',
        'booking_code' => 'required|max_length[40]|is_unique[bookings.booking_code,id,{id}]',
        'user_id'      => 'required|is_natural_no_zero',
        'event_id'     => 'required|is_natural_no_zero',
        'booking_date' => 'required',
        'subtotal'     => 'required|numeric|greater_than_equal_to[0]',
        'admin_fee'    => 'required|numeric|greater_than_equal_to[0]',
        'discount'     => 'permit_empty|numeric|greater_than_equal_to[0]',
        'total_amount' => 'required|numeric|greater_than_equal_to[0]',
        'status'       => 'required|in_list[Pending,Paid,Expired,Cancelled,Refunded]',
        'expired_at'   => 'required',
    ];

    public function findByCode(string $bookingCode): ?array
    {
        return $this->where('booking_code', $bookingCode)->first();
    }
}
