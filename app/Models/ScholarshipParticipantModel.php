<?php

namespace App\Models;

use CodeIgniter\Model;

class ScholarshipParticipantModel extends Model
{
    protected $table         = 'scholarship_participants';
    protected $allowedFields = [
        'user_id', 'fullname', 'email', 'whatsapp', 'birthday',
        'gender', 'province', 'city', 'occupation', 'work_experience',
        'skill', 'institution', 'major', 'semester', 'grade',
        'type_of_business', 'business_duration', 'education_level', 'graduation_year', 'link_business', 'last_project', 'webinar_expectation', 'reference', 'reference_comentor','program', 'prev_chapter', 'referral_code', 'referral_code_comentor', 'accept_terms', 'accept_agreement', 'withdrawal', 'status', 'is_participating_other_ai_program',
    ];
    protected $useTimestamps = true;
}
