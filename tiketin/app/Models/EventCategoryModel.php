<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table            = 'event_categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category_name',
        'slug',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'id'            => 'permit_empty|is_natural_no_zero',
        'category_name' => 'required|min_length[2]|max_length[100]|is_unique[event_categories.category_name,id,{id}]',
        'slug'          => 'required|min_length[2]|max_length[120]|alpha_dash|is_unique[event_categories.slug,id,{id}]',
        'description'   => 'permit_empty|string',
    ];

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }
}
