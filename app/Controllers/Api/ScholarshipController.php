<?php

namespace App\Controllers\Api;

use App\Models\OtpWhatsappModel;
use App\Models\ScholarshipParticipantModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\RESTful\ResourceController;
use Firebase\JWT\JWT;

class ScholarshipController extends ResourceController
{
    use ResponseTrait;

    protected $db;
    protected $table            = 'scholarship_participants';
    protected $format           = 'json';
    private $disallowed_domains = [
        'mailinator.com',
        'guerrillamail.com',
        '10minutemail.com',
        'tempmail.com',
        'yopmail.com',
        'throwawaymail.com',
        'emailondeck.com',
        'fakemailgenerator.com',
        'mohmal.com',
        'getnada.com',
        'mytemp.email',
        'maildrop.cc',
        'dispostable.com',
        'mailnesia.com',
        'tempinbox.com',
        'spambog.com',
        'trashmail.com',
        'temp-mail.org',
        'sharklasers.com',
        'mailcatch.com',
        'inboxbear.com',
        'codepolitan.com',
    ];

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function checkToken()
    {
        $Heroic = new \App\Libraries\Heroic();

        return $Heroic->checkToken();
    }

    public function index()
    {
        $data = 'Test Controllers';

        return $this->response->setJSON($data);
    }

    public function register()
    {
        $data   = $this->request->getPost();
        $Heroic = new \App\Libraries\Heroic();

        // Check if user already logged in (has JWT from scholarship URL or normal login)
        $jwt = $Heroic->decodeScholarshipToken();
        $userId = $jwt->user_id ?? null;

        // Minimum validate
        if (! isset($data['fullname'], $data['email'])) {
            return $this->failValidationErrors(['message' => 'Mohon untuk melengkapi data.']);
        }

        // Sanitize nama: strip HTML tags, template syntax, batasi panjang
        $data['fullname'] = strip_tags($data['fullname']);
        $data['fullname'] = preg_replace('/\{\{.*?\}\}|\$\{.*?\}|<%.*?%>|\{\%.*?\%\}/', '', $data['fullname']);
        $data['fullname'] = mb_substr(trim($data['fullname']), 0, 255);

        if ($data['fullname'] === '') {
            return $this->failValidationErrors(['message' => 'Nama lengkap tidak valid.']);
        }

        if ($this->isDisallowedDomain($data['email'])) {
            return $this->fail(['status' => 'failed', 'message' => 'Domain email tidak diizinkan.']);
        }

        // Check valid referral
        $participantModel = new ScholarshipParticipantModel();

        // Process mentee of co-mentor registration
        $data['prev_chapter'] = $data['program'];
        if (isset($data['reference']) && $data['program'] === 'RuangAI2025CM') {
            $participantCM      = $participantModel->where('referral_code_comentor', $data['reference'])->where('deleted_at', null)->first();

            if (! $participantCM) {
                return $this->fail(['status' => 'failed', 'message' => 'Referral code tidak valid. Periksa kembali link co-mentor']);
            }

            // Add this user to active program
            $activeProgram = $this->db->table('scholarship_events')
                ->select('code')
                ->where('status', 'ongoing')
                ->get()
                ->getRowArray()['code'] ?? null;
            $data['program'] = $activeProgram;
            $data['reference_comentor'] = strtolower($data['reference']);
            $data['reference'] = null;
        }

        $number = $Heroic->normalizePhoneNumber($data['whatsapp_number']);
        $userModel = new UserModel();

        // If user has JWT, use existing account
        if ($userId) {
            // User already logged in, verify the account exists
            $user = $userModel->find($userId);
            
            if (!$user) {
                return $this->fail(['status' => 'failed', 'message' => 'Akun tidak ditemukan.']);
            }
            
            // Check if already registered for scholarship
            $participant = $participantModel->where('user_id', $userId)->where('deleted_at', null)->first();
            if ($participant) {
                return $this->fail(['status' => 'failed', 'message' => 'Beasiswa sudah pernah terdaftar.']);
            }
        } else {
            // No JWT, create new account
            $existingByEmail = $userModel->where('LOWER(email)', strtolower($data['email']))
                ->where('deleted_at', null)
                ->first();

            $source = isset($data['source']) && $data['source'] !== '' ? $data['source'] : 'scholarship';

            if ($existingByEmail) {
                return $this->fail(['status' => 'failed', 'message' => 'Akun sudah pernah terdaftar.']);
            }

            $existingByPhone = $userModel->where('phone', $number)
                ->where('deleted_at', null)
                ->first();

            if ($existingByPhone) {
                $activeEnrollment = $this->db->table('course_students')
                    ->where('user_id', $existingByPhone['id'])
                    ->where('course_id', 1)
                    ->where('deleted_at', null)
                    ->where('expire_at', null)
                    ->countAllResults();

                if ($source === 'RuangAIxMayar') {
                    return $this->fail(['status' => 'failed', 'message' => 'Harus menggunakan email dan nomor telepon baru.']);
                }

                if ($activeEnrollment > 0) {
                    return $this->fail(['status' => 'failed', 'message' => 'Nomor telepon sudah digunakan pada akun aktif.']);
                }

                if (strtolower($existingByPhone['email']) === strtolower($data['email'])) {
                    return $this->fail(['status' => 'failed', 'message' => 'Gunakan email berbeda untuk akun yang sudah tidak aktif.']);
                }
            }

            // Get username from fullname, remove space and lowercase all with sufix random
            $username = str_replace(' ', '', strtolower($data['fullname'])) . '_' . bin2hex(random_bytes(4));

            $Phpass   = new \App\Libraries\Phpass();
            $password = $Phpass->HashPassword($data['password']);
            $source   = isset($data['source']) && $data['source'] !== '' ? $data['source'] : 'scholarship';

            if ($source === 'RuangAIxMayar') {
                $data['reference_comentor'] = 'Mentor-Vira';
            }

            if ($source === 'RuangAIxBetterAndCo') {
                $data['reference_comentor'] = 'rai-career';
            }

            // Kerjasama RAI-CAREER: program RuangAIWebinar / source AIforMarketer
            if ($source === 'AIforMarketer' || ($data['program'] ?? '') === 'RuangAIWebinar') {
                $data['reference_comentor'] = 'rai-career';
            }

            $userId   = $userModel->insert([
                'name'     => $data['fullname'],
                'username' => $username,
                'email'    => strtolower($data['email']),
                'phone'    => $number,
                'pwd'      => $password,
                'source'   => $source,
            ]);

            // if failed insert users
            if (! $userId) {
                return $this->fail(['status' => 'failed', 'message' => 'Registrasi gagal.']);
            }
        }

        $data['user_id']       = $userId;
        $data['whatsapp']      = $number;
        $data['referral_code'] = strtoupper(substr(uniqid(), -6));
        $data['status']        = 'terdaftar';

        // Check existing by user_id before insert
        $participant = $participantModel->where('user_id', $userId)->where('deleted_at', null)->first();

        if ($participant) {
            return $this->fail(['status' => 'failed', 'message' => 'Beasiswa sudah pernah terdaftar.']);
        }

        // Prepare profile fields (akan disimpan ke user_profiles)
        $profileFields = [
            'birthday', 'gender', 'province', 'city', 'occupation', 
            'work_experience', 'skill', 'institution', 'major', 
            'type_of_business', 'business_duration', 'education_level', 
            'graduation_year', 'link_business', 'last_project'
        ];

        // Extract profile data from $data
        $profileData = [];
        foreach ($profileFields as $field) {
            if (isset($data[$field])) {
                $profileData[$field] = $data[$field];
                unset($data[$field]); // Remove from scholarship_participants data
            }
        }

        // Handle semester and grade (bisa ada di scholarship_participants DAN user_profiles)
        $profileData['semester'] = !empty($data['semester']) ? $data['semester'] : 0;
        $profileData['grade'] = !empty($data['grade']) ? $data['grade'] : 0;

        // Insert data to scholarship_participants
        $data['accept_terms']                      = ! empty($data['accept_terms']) ? $data['accept_terms'] : 0;
        $data['accept_agreement']                  = ! empty($data['accept_agreement']) ? $data['accept_agreement'] : 0;
        $data['is_participating_other_ai_program'] = ! empty($data['is_participating_other_ai_program']) ? $data['is_participating_other_ai_program'] : 0;

        $data['reference'] = strtolower($data['reference']);
        $participantModel->insert($data);

        // Insert data to course_students
        $courseStudentModel = new \Course\Models\CourseStudentModel();
        $courseStudentModel->insert([
            'user_id'    => $userId,
            'course_id'  => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Insert/update user profile data
        $userProfileModel = new \App\Models\UserProfile();
        $profilePayload = array_merge([
            'user_id' => $userId,
            'whatsapp' => $number,
        ], $profileData);

        // Check if profile exists
        $existingProfile = $userProfileModel->where('user_id', $userId)->where('deleted_at', null)->first();
        
        if ($existingProfile) {
            $userProfileModel->update($existingProfile['id'], $profilePayload);
        } else {
            $userProfileModel->insert($profilePayload);
        }

        // Jwt minimal: hanya user_id dengan exp
        $jwt = JWT::encode([
            'user_id' => $userId,
            'exp'     => time() + 7 * 24 * 60 * 60,
        ], config('Heroic')->jwtKey['secret'], 'HS256');

        // If registration source is RuangAIxMayar, send onboarding email with WhatsApp group link
        try {
            $sourceInput = $this->request->getPost('source') ?? ($data['source'] ?? null);
            if ($sourceInput === 'RuangAIxMayar') {
                $to = strtolower($data['email']);
                $subject = 'Segera Gabung Grup WhatsApp Peserta RuangAI';

                $fullname = isset($data['fullname']) ? $data['fullname'] : '';
                $body = [
                    'name' => $fullname,
                    'group_link' => 'https://chat.whatsapp.com/C6X21W8WIcDH9EJc4eaoiK?s=cl&p=i&ilr=0',
                    'page_title' => 'Selamat Datang di RuangAI',
                ];

                $EmailSender = new \App\Libraries\EmailSender();
                $EmailSender->setTemplate('mayar_onboarding', $body);
                $EmailSender->send($to, $subject);
            }
        } catch (\Throwable $e) {
            // swallow email exceptions to not block registration
            log_message('error', 'Failed to send RuangAIxMayar onboarding email: ' . $e->getMessage());
        }

        return $this->respondCreated([
            'status'  => 'success',
            'message' => 'Registrasi berhasil, selamat anda telah mendapatkan Beasiswa RuangAI.',
            'token'   => $jwt,
        ]);
    }

    public function userReferral()
    {
        $jwt              = $this->checkToken();
        $participantModel = new ScholarshipParticipantModel();
        $Heroic           = new \App\Libraries\Heroic();

        $leader = $participantModel
            ->select('scholarship_participants.*, scholarship_events.title as program_title, scholarship_events.telegram_link, scholarship_events.date_start')
            ->join('scholarship_events', 'scholarship_events.code = scholarship_participants.program', 'left')
            ->where('scholarship_participants.user_id', $jwt->user_id)
            ->where('scholarship_participants.deleted_at', null)
            ->orderBy('scholarship_participants.created_at', 'DESC')
            ->first();

        if (! $leader) {
            return $this->respond(['status' => 'failed', 'message' => 'Pengguna tidak ditemukan.']);
        }

        // Get data bank from user profile
        $userProfileModel = new \App\Models\UserProfile();
        $profile          = $userProfileModel->where('user_id', $leader['user_id'])->where('deleted_at', null)->first();

        // Save bank on type object
        $bank = null;
        if ($profile) {
            $bank = (object) [
                'bank_name'           => $profile['bank_name'],
                'account_name'        => $profile['account_name'],
                'account_number'      => $profile['account_number'],
                'identity_card_image' => $profile['identity_card_image'],
            ];
        }

        $memberQuery = $participantModel->select("
                scholarship_participants.fullname,
                scholarship_participants.program,
                scholarship_participants.created_at as joined_at, 
                course_students.graduate, 
                course_students.progress, 
                COUNT(CASE WHEN live_attendance.status = 1 THEN 1 END) as total_live_session
            ")
            ->join('course_students', 'course_students.user_id = scholarship_participants.user_id', 'left')
            ->join('live_attendance', 'live_attendance.user_id = scholarship_participants.user_id', 'left')
            ->where('scholarship_participants.reference', $leader['referral_code'])
            ->where('scholarship_participants.deleted_at', null)
            ->groupBy([
                'scholarship_participants.user_id',
                'scholarship_participants.program',
                'scholarship_participants.fullname',
                'scholarship_participants.created_at',
                'course_students.graduate',
                'course_students.progress'
            ])
            ->get();

        $members = $memberQuery->getResultArray();

        foreach ($members as $key => $member) {
            $members[$key]['status'] = $member['graduate'] == 1 ? 'lulus' : 'terdaftar';
        }

        // Filter member graduated by status completed
        $totalGraduated = count(array_filter($members, static fn($member) => $member['status'] === 'lulus'));

        // Get graduated per program
        $graduatedPerProgram = array_reduce($members, function ($carry, $member) {
            $program = $member['program'];
            $status  = $member['status'];

            if (! isset($carry[$program])) {
                $carry[$program] = 0;
            }

            if ($status === 'lulus') {
                $carry[$program]++;
            }

            return $carry;
        }, []);

        $commision = $leader['commission_per_graduate'];
        $disbursed = $leader['withdrawal'];
        $referral = model('ReferralModel')->where('user_id', $leader['user_id'])->first();

        $data['withdrawal']         = model('ReferralWithdrawalModel')->select('amount, withdrawn_at, description, created_at')->where('user_id', $leader['user_id'])->get()->getResultArray();
        $data['referral_code']      = $leader['referral_code'];
        $data['is_sponsorship']     = $leader['is_sponsorship'] === 1 ? true : false;
        $data['program']            = $leader['program'];
        $data['program_title']      = $leader['program_title'];
        $data['program_date_start'] = $leader['date_start'];
        $data['telegram_link']      = $leader['telegram_link'];
        $data['bank']               = $bank;
        $data['members']            = $members;
        $data['total_member']       = $memberQuery->getNumRows();
        $data['total_graduated']    = $referral ? (int) $referral['total_referral_graduate'] : 0;
        $data['total_commission']   = $referral ? (int) $referral['balance'] : 0;
        $data['total_disbursed']    = $referral ? (int) $referral['withdrawal'] : 0;
        $data['graduated']          = $graduatedPerProgram;

        return $this->respond($data);
    }

    public function program()
    {
        $programCode = $this->request->getGet('name');

        $scholarshipModel   = new ScholarshipParticipantModel();
        $courseStudentModel = new \Course\Models\CourseStudentModel();
        $eventModel         = new \App\Models\Events();

        if ($programCode && ! in_array($programCode, ['RuangAI2025B1', 'RuangAI2025B2'])) {
            $masterProgram   = $eventModel->where('code', $programCode)->first();
            $program         = $masterProgram['title'];
            $data['program'] = $program;
        }

        $user_registered = $scholarshipModel
            ->where('deleted_at', null)
            ->countAllResults();

        $db = \Config\Database::connect();
        $activeProgram = $db->table('scholarship_events')
                ->select('code')
                ->where('status', 'ongoing')
                ->get()
                ->getRowArray()['code'] ?? null;

        $count_user_progress = $db->table('view_participants')
                ->where('progress >', 0)
                ->where('progress <', 100)
                ->where('graduate', 0)
                ->where('tanggal_expire', null)
                ->countAllResults();

        if ($programCode === 'RuangAI2025B1') {
            $quota      = $masterProgram['quota'];
            $quota_used = $scholarshipModel->where('program', $programCode)->where('deleted_at', null)->countAllResults();
            $graduated  = $courseStudentModel->where('course_id', 1)->where('graduate', 1)->where('deleted_at', null)->countAllResults();

            $data['quota']         = $quota ?? 0;
            $data['quota_used']    = $quota_used ?? 0;
            $data['quota_left']    = $quota - $graduated;
            $data['graduated']     = $graduated ?? 0;
            $data['user_progress'] = $count_user_progress;
        }

        if ($programCode === 'RuangAI2025B2') {
            $graduated       = $courseStudentModel->join('scholarship_participants', 'scholarship_participants.user_id = course_students.user_id')
                ->where('scholarship_participants.program', $programCode)
                ->where('course_students.graduate', 1)
                ->where('course_students.deleted_at', null)
                ->countAllResults();

            $data['user_registered'] = $user_registered ?? 0;
            $data['user_progress']   = $count_user_progress;
            $data['graduated']       = $graduated ?? 0;
        }

        if (!$programCode) {
            $graduatedB1 = $db->table('view_participants')
                ->where('program', 'RuangAI2025B1')
                ->where('graduate', 1)
                ->where('prev_chapter !=', 'RuangAI2025CM')
                ->countAllResults();

            $graduatedB2 = $db->table('view_participants')
                ->where('program', 'RuangAI2025B2')
                ->where('graduate', 1)
                ->where('prev_chapter !=', 'RuangAI2025CM')
                ->countAllResults();

            $graduatedB3 = $db->table('view_participants')
                ->where('program', 'RuangAI2025B3')
                ->where('graduate', 1)
                ->where('prev_chapter !=', 'RuangAI2025CM')
                ->countAllResults();

            $graduatedB4 = $db->table('view_participants')
                ->where('program', 'RuangAI2025B4')
                ->where('graduate', 1)
                ->countAllResults();

            $data['user_registered'] = $user_registered ?? 0;
            $data['user_progress']   = $count_user_progress;
            $data['graduated']       = (object) [
                'RuangAI2025B1' => $graduatedB1 ?? 0,
                'RuangAI2025B2' => $graduatedB2 ?? 0,
                'RuangAI2025B3' => $graduatedB3 ?? 0,
                'RuangAI2025B4' => $graduatedB4 ?? 0,
            ];
            $data['total_graduated'] = $db->table('view_participants')->where('graduate', 1)->countAllResults();
        }

        return $this->respond($data);
    }

    public function isDisallowedDomain($email)
    {
        // Pisahkan email menjadi username dan domain
        [$user, $domain] = explode('@', strtolower($email));

        // Cek apakah domain ada di dalam daftar disallowed_domains
        if (in_array($domain, $this->disallowed_domains, true)) {
            return true;
        }

        return false;
    }

    public function frontendSettings()
    {
        $db                    = \Config\Database::connect();
        $course                = $db->table('courses')->where('id', 1)->get()->getRowArray();
        $data['publish_class'] = $course['status'] === 'publish' ? true : false;

        return $this->respond($data);
    }

    public function nearestLiveMeeting()
    {
        $courseId = (int) ($this->request->getGet('course_id') ?? 1);
        $now      = date('Y-m-d H:i:s');

        $meetings = $this->db->table('live_meetings')
            ->select('live_meetings.meeting_code, live_meetings.title, live_meetings.subtitle, live_meetings.mentor_name, live_meetings.meeting_date, live_meetings.meeting_time, live_meetings.meeting_duration, live_meetings.status, live_meetings.zoom_link, live_meetings.zoom_meeting_id, live_meetings.thumbnail, live_meetings.whatsapp_group, live_batch.name as batch_name')
            ->join('live_batch', 'live_batch.id = live_meetings.live_batch_id')
            ->where('live_batch.course_id', $courseId)
            ->where('live_batch.status', 'ongoing')
            ->where('live_batch.deleted_at', null)
            ->where('live_meetings.deleted_at', null)
            ->where("CONCAT(live_meetings.meeting_date, ' ', live_meetings.meeting_time) >=", $now)
            ->whereNotIn('live_meetings.status', ['completed', 'canceled'])
            ->orderBy('live_meetings.meeting_date', 'ASC')
            ->orderBy('live_meetings.meeting_time', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return $this->respond([
            'status' => 'success',
            'data' => $meetings,
        ]);
    }

    public function syncGraduatedB1()
    {
        // Get course_students yang progressnya sudah 100 tapi graduate masih 0
        $courseStudentModel = new \Course\Models\CourseStudentModel();
        $students           = $courseStudentModel->select('course_students.user_id, progress, graduate')
            ->where('course_id', 1)
            ->where('course_students.graduate', 0)
            ->where('course_students.progress', 100)
            ->get()
            ->getResultArray();
        if ($students) {
            echo 'Ada ' . count($students) . ' student yang 100% progress dan belum ditandai lulus <br>';

            $students = array_column($students, 'user_id');

            // Count live attendance
            $liveAttendanceModel = new \App\Models\LiveAttendance();
            $live_attendance     = $liveAttendanceModel->select('user_id, COUNT(DISTINCT live_meeting_id) as total')
                ->where('course_id', 1)
                ->whereIn('user_id', $students)
                ->groupBy('user_id')
                ->having('COUNT(DISTINCT live_meeting_id) >=', 3)
                ->get()
                ->getResultArray();

            if ($live_attendance) {
                echo 'Ada ' . count($live_attendance) . ' student yang hadir di >= 3 live meeting <br>';

                $live_attendance = array_combine(array_column($live_attendance, 'user_id'), array_column($live_attendance, 'total'));
                $graduated       = array_keys($live_attendance);

                // Update graduate menjadi 1
                $courseStudentModel->whereIn('user_id', $graduated)
                    ->set(['graduate' => 1])
                    ->update();

                // Update status menjadi lulus
                $participantModel = new ScholarshipParticipantModel();
                $participantModel->where('program', 'RuangAI2025B1')
                    ->whereIn('user_id', $graduated)
                    ->set(['status' => 'lulus'])
                    ->update();

                echo 'Updated: ' . $courseStudentModel->affectedRows() . ' rows & ' . $participantModel->affectedRows() . ' rows';
            } else {
                echo 'Belum ada yang hadir di minimal 3 live meeting';
            }
        } else {
            echo 'Belum ada student yang 100% progress';
        }
    }

    public function generateTokenUserGraduate()
    {
        $program = $this->request->getVar('program');
        $course_id = $this->request->getVar('course_id');

        $programExists = ['RuangAI2025B2'];
        if (!in_array($program, $programExists)) {
            return $this->respond([
                'status'  => 'failed',
                'message' => 'Program tidak ditemukan'
            ]);
        }

        $bulkGenerate = model('UserToken')->generateByGraduate($program, $course_id);

        if($bulkGenerate['status'] == 'success') {
            $course = model('Course')->find($course_id);
            return $this->respond([
                'status' => 'success',
                'message' => $bulkGenerate['total_generated'] . ' peserta ' .  $program . ' Course ' . $course['course_title'] . ' berhasil mendapatkan token dari kelulusan'
            ]);
        }
    }

    public function leaderboard()
    {
        $db = \Config\Database::connect();

        // Default event status on going from scholarship_events table
        $activeProgram = $db->table('scholarship_events')
                ->select('code')
                ->where('status', 'ongoing')
                ->get()
                ->getRowArray()['code'] ?? null;

        // Get program from query param or default to RuangAI2025B4
        $program = $this->request->getGet('program') ?? $activeProgram;

        // perpage and page
        $perPage = $this->request->getGet('per_page') ? (int) $this->request->getGet('per_page') : 20;
        $page    = $this->request->getGet('page') ? (int) $this->request->getGet('page') : 1;
        $offset  = ($page - 1) * $perPage;

        // Get participants from RuangAI2025B4 with their referral graduates count
        $leaderboard = $db->table('scholarship_participants as sp')
            ->select('sp.fullname, sp.referral_code, COUNT(DISTINCT CASE WHEN cs.graduate = 1 THEN referred.id END) as total_referral_lulus')
            ->join('scholarship_participants as referred', 'LOWER(referred.reference) = LOWER(sp.referral_code) AND referred.deleted_at IS NULL', 'left')
            ->join('course_students as cs', 'cs.user_id = referred.user_id AND cs.course_id = 1 AND cs.deleted_at IS NULL', 'left')
            ->where('sp.program', $program)
            ->where('sp.deleted_at', null)
            ->groupBy('sp.id, sp.fullname, sp.referral_code')
            ->having('COUNT(DISTINCT CASE WHEN cs.graduate = 1 THEN referred.id END) >', 0)
            ->orderBy('total_referral_lulus', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return $this->respond([
            'status' => 'success',
            'data' => $leaderboard
        ]);
    }
}
