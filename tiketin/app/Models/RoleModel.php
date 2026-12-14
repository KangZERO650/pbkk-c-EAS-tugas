<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'role_name',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'id'          => 'permit_empty|is_natural_no_zero',
        'role_name'   => 'required|min_length[2]|max_length[50]|is_unique[roles.role_name,id,{id}]',
        'description' => 'permit_empty|string',
    ];

    public function findByName(string $roleName): ?array
    {
        return $this->where('role_name', $roleName)->first();
    }
}
