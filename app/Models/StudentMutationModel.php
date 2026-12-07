<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentMutationModel extends Model
{
    protected $table = 'student_mutations';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'student_id', 'type', 'from_school', 'to_school', 'to_school_address',
        'from_class_id', 'to_class_id', 'semester', 'mutation_date',
        'reason', 'letter_number', 'letter_priority', 'attachment_count_text',
        'enclosures', 'parent_name_used', 'parent_job_used', 'parent_address_used',
        'letter_snapshot', 'outgoing_letter_id',
        'signed_file', 'signed_file_history', 'signed_at', 'signed_by',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
        'prev_user_active', 'bk_confirmed',
        'attachment', 'status', 'approved_by', 'approved_at', 'note'
    ];

    public function getFiltered(array $params = [])
    {
        $builder = $this->select('student_mutations.*, students.nisn, students.nis, students.name as student_name,
                                  fc.name as from_class_name, tc.name as to_class_name')
                        ->join('students', 'students.id = student_mutations.student_id', 'left')
                        ->join('classes fc', 'fc.id = student_mutations.from_class_id', 'left')
                        ->join('classes tc', 'tc.id = student_mutations.to_class_id', 'left');

        if (!empty($params['type'])) {
            $builder->where('student_mutations.type', $params['type']);
        }
        if (!empty($params['status'])) {
            $builder->where('student_mutations.status', $params['status']);
        }
        if (!empty($params['date_from'])) {
            $builder->where('student_mutations.mutation_date >=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $builder->where('student_mutations.mutation_date <=', $params['date_to']);
        }
        if (!empty($params['search'])) {
            $builder->groupStart()
                ->like('students.name', $params['search'])
                ->orLike('students.nis', $params['search'])
                ->orLike('students.nisn', $params['search'])
                ->orLike('student_mutations.from_school', $params['search'])
                ->orLike('student_mutations.to_school', $params['search'])
                ->groupEnd();
        }

        return $builder->orderBy('student_mutations.mutation_date', 'DESC')
                       ->orderBy('student_mutations.created_at', 'DESC');
    }

    public function getWithStudent($id)
    {
        $db = $this->db;
        $hasOutgoing = $db->fieldExists('outgoing_letter_id', 'student_mutations');
        $hasSignedBy = $db->fieldExists('signed_by', 'student_mutations');
        $hasCancelBy = $db->fieldExists('cancelled_by', 'student_mutations');

        $select = 'student_mutations.*, students.nisn, students.nis, students.nik, students.name as student_name,
                   students.gender, students.birth_place, students.birth_date,
                   fc.name as from_class_name, tc.name as to_class_name,
                   u.username as approved_by_name';

        if ($hasOutgoing) {
            $select .= ', ol.qr_code_id, ol.status as outgoing_letter_status';
        }
        if ($hasSignedBy) {
            $select .= ', us.username as signed_by_name, us.fullname as signed_by_fullname';
        }
        if ($hasCancelBy) {
            $select .= ', uc.username as cancelled_by_name, uc.fullname as cancelled_by_fullname';
        }

        $builder = $this->select($select)
            ->join('students', 'students.id = student_mutations.student_id', 'left')
            ->join('classes fc', 'fc.id = student_mutations.from_class_id', 'left')
            ->join('classes tc', 'tc.id = student_mutations.to_class_id', 'left')
            ->join('users u', 'u.id = student_mutations.approved_by', 'left');

        if ($hasOutgoing) {
            $builder->join('outgoing_letters ol', 'ol.id = student_mutations.outgoing_letter_id', 'left');
        }
        if ($hasSignedBy) {
            $builder->join('users us', 'us.id = student_mutations.signed_by', 'left');
        }
        if ($hasCancelBy) {
            $builder->join('users uc', 'uc.id = student_mutations.cancelled_by', 'left');
        }

        return $builder->find($id);
    }
}
