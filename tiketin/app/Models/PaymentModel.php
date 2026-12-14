<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    public const STATUSES = ['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'];
    public const METHODS  = ['virtual_account', 'qris', 'e_wallet', 'bank_transfer', 'manual'];

    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'payment_reference',
        'payment_method',
        'amount',
        'payment_status',
        'paid_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'                => 'permit_empty|is_natural_no_zero',
        'booking_id'        => 'required|is_natural_no_zero',
        'payment_reference' => 'required|max_length[80]|is_unique[payments.payment_reference,id,{id}]',
        'payment_method'    => 'required|in_list[virtual_account,qris,e_wallet,bank_transfer,manual]',
        'amount'            => 'required|numeric|greater_than_equal_to[0]',
        'payment_status'    => 'required|in_list[Pending,Paid,Failed,Expired,Refunded]',
    ];

    public function findByReference(string $reference): ?array
    {
        return $this->where('payment_reference', $reference)->first();
    }

    public function findLatestByBooking(int $bookingId): ?array
    {
        return $this->where('booking_id', $bookingId)
            ->orderBy('id', 'DESC')
            ->first();
    }
}
