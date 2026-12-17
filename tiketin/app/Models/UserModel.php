<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const STATUSES = ['active', 'inactive'];

    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'role_id',
        'name',
        'email',
        'password',
        'phone',
        'status',
        'reset_token_hash',
        'reset_token_expires_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'id'       => 'permit_empty|is_natural_no_zero',
        'role_id'  => 'required|is_natural_no_zero',
        'name'     => 'required|min_length[2]|max_length[120]',
        'email'    => 'required|valid_email|max_length[150]|is_unique[users.email,id,{id}]',
        'password' => 'required|min_length[8]|max_length[255]',
        'phone'    => 'permit_empty|max_length[30]|valid_phone',
        'status'   => 'required|in_list[active,inactive]',
    ];

    public function findWithRoleByEmail(string $email): ?array
    {
        return $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('LOWER(users.email)', strtolower(trim($email)))
            ->first();
    }

    public function findWithRoleById(int $userId): ?array
    {
        return $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $userId)
            ->first();
    }
}
