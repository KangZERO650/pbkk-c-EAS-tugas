<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    public const STATUSES = ['active', 'inactive'];

    protected $table            = 'ticket_categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'event_id',
        'ticket_name',
        'price',
        'quota',
        'reserved_qty',
        'sold_qty',
        'max_per_order',
        'sale_start',
        'sale_end',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'id'            => 'permit_empty|is_natural_no_zero',
        'event_id'      => 'required|is_natural_no_zero',
        'ticket_name'   => 'required|min_length[2]|max_length[100]',
        'price'         => 'required|numeric|greater_than_equal_to[0]',
        'quota'         => 'required|integer|greater_than_equal_to[0]',
        'reserved_qty'  => 'permit_empty|integer|greater_than_equal_to[0]',
        'sold_qty'      => 'permit_empty|integer|greater_than_equal_to[0]',
        'max_per_order' => 'required|integer|greater_than[0]',
        'status'        => 'required|in_list[active,inactive]',
    ];

    public function findByEvent(int $eventId, bool $activeOnly = false): array
    {
        $builder = $this->where('event_id', $eventId);
        if ($activeOnly) {
            $builder->where('status', 'active');
        }

        return $builder->orderBy('price', 'ASC')->findAll();
    }
}
