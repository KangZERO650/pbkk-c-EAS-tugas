<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingItemModel extends Model
{
    protected $table            = 'booking_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'ticket_category_id',
        'quantity',
        'unit_price',
        'subtotal',
        'attendee_name',
        'attendee_email',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'booking_id'         => 'required|is_natural_no_zero',
        'ticket_category_id' => 'required|is_natural_no_zero',
        'quantity'           => 'required|integer|greater_than[0]',
        'unit_price'         => 'required|numeric|greater_than_equal_to[0]',
        'subtotal'           => 'required|numeric|greater_than_equal_to[0]',
        'attendee_name'      => 'permit_empty|max_length[120]',
        'attendee_email'     => 'permit_empty|valid_email|max_length[150]',
    ];

    public function findByBooking(int $bookingId): array
    {
        return $this->select('booking_items.*, ticket_categories.ticket_name')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_items.booking_id', $bookingId)
            ->findAll();
    }
}
