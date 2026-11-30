<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    use \App\Traits\AuditTrailTrait;

    public function __construct(\CodeIgniter\Database\ConnectionInterface &$db = null, \CodeIgniter\Validation\ValidationInterface $validation = null)
    {
        parent::__construct($db, $validation);
        $this->setupAuditTrail();
    }
    protected $table      = 'users';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;

    protected $allowedFields = [
        'username',
        'password',
        'fullname',
        'email',
        'role_id',
        'finance_role',
        'related_id',
        'related_type',
        'must_change_password',
        'password_changed_at',
        'is_active',
        'active_session_id',
        'last_activity',
        'gemini_api_key',
        'ai_provider'
    ];
}
