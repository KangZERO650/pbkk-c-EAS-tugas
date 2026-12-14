<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    protected $table            = 'events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'organizer_id',
        'category_id',
        'event_name',
        'slug',
        'description',
        'poster',
        'event_date',
        'start_time',
        'end_time',
        'venue',
        'address',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'id'           => 'permit_empty|is_natural_no_zero',
        'organizer_id' => 'required|is_natural_no_zero',
        'category_id'  => 'required|is_natural_no_zero',
        'event_name'   => 'required|min_length[3]|max_length[180]',
        'slug'         => 'required|min_length[3]|max_length[200]|alpha_dash|is_unique[events.slug,id,{id}]',
        'description'  => 'permit_empty|string',
        'poster'       => 'permit_empty|max_length[255]',
        'event_date'   => 'required|valid_date[Y-m-d]',
        'start_time'   => 'required',
        'end_time'     => 'required',
        'venue'        => 'required|min_length[2]|max_length[180]',
        'address'      => 'permit_empty|string',
        'status'       => 'required|in_list[draft,published,archived]',
    ];

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.slug', $slug)
            ->where('events.status', 'published')
            ->first();
    }
}
