<?php

namespace App\Pages\beasiswa\intro;

use App\Pages\BaseController;

class PageController extends BaseController
{
    public $data = [
        'page_title'  => 'Detail Kelas',
        'module'      => 'misi_beasiswa',
        'active_page' => 'intro',
        'body_class'  => 'rd-dashboard-page',
    ];

    public function getData()
    {
        helper('scholarship');
        
        $Heroic             = new \App\Libraries\Heroic();
        $jwt                = $Heroic->checkToken(true);
        $this->data['name'] = $jwt->user['name'];
        $id                 = 1; // Course ID untuk Misi Beasiswa

        $db = \Config\Database::connect();

        // Ambil status validasi email langsung dari database (bisa berbeda dengan JWT token)
        $userValidEmail = $db->table('users')
            ->select('email_valid')
            ->where('id', $jwt->user_id)
            ->get()
            ->getRowArray();
        $this->data['isValidEmail'] = $userValidEmail ? (bool) $userValidEmail['email_valid'] : false;
        
        // For scholarship course (course_id = 1), check if user has scholarship
        if ($id == 1) {
            $hasScholarship = $db->table('scholarship_participants')
                ->where('user_id', $jwt->user_id)
                ->where('deleted_at', null)
                ->countAllResults();
            
            $this->data['has_scholarship'] = $hasScholarship > 0;
        }
        
        // Check if user is scholarship participant
        if (! function_exists('is_scholarship_participant')) helper('scholarship');
        $this->data['is_scholarship_participant'] = \is_scholarship_participant($jwt->user_id);
        $this->data['scholarship_url'] = scholarship_registration_url($jwt->user_id);

        // Get course
        // if (! $course = cache('course_' . $id)) {
        $course = $db->table('courses')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        // Save into the cache for 5 minutes
        // cache()->save('course_' . $id, $course, 300);
        // }

        if ($course) {
            if ($course['id'] == 1) {
                $this->data['module'] = 'misi_beasiswa';
            }

            // Get completed lessons for current user
            $completedLessons = $db->table('course_lessons')
                ->select('count(course_lessons.id) as total_lessons, count(course_lesson_progress.user_id) as completed')
                ->join('course_lesson_progress', 'course_lesson_progress.lesson_id = course_lessons.id AND user_id = ' . $jwt->user_id, 'left')
                ->where('course_lessons.course_id', $id)
                ->where('course_lessons.status', 1)
                ->where('course_lessons.mandatory', 1)
                ->where('course_lessons.deleted_at', null)
                ->get()
                ->getRowArray();

            $this->data['total_lessons']    = $completedLessons['total_lessons'] ?? 1;
            $this->data['lesson_completed'] = $completedLessons['completed'] ?? 0;
            $this->data['course']           = $course;

            // Get count live attendance user
            $this->data['live_attendance'] = $db->table('live_attendance')
                ->where('user_id', $jwt->user_id)
                ->where('course_id', $id)
                ->where('status', 1)
                ->where('deleted_at', null)
                ->countAllResults();

            // Get total live_meetings
            $this->data['live_meetings'] = $db->table('live_meetings')
                ->select('live_meetings.id')
                ->join('live_batch', 'live_batch.id = live_meetings.live_batch_id')
                ->where('course_id', $id)
                ->countAllResults();

            // Get course_students
            $this->data['student'] = $db->table('course_students')
                ->select('course_students.progress, course_students.created_at, course_students.expire_at, course_students.graduate, scholarship_participants.reference_comentor, scholarship_participants.is_reference_followup as is_reference_followup, scholarship_participants.program, scholarship_participants.occupation as sp_occupation, user_profiles.occupation as up_occupation')
                ->join('scholarship_participants', 'scholarship_participants.user_id = course_students.user_id', 'left')
                ->join('user_profiles', 'user_profiles.user_id = course_students.user_id', 'left')
                ->where('course_students.course_id', $id)
                ->where('course_students.user_id', $jwt->user_id)
                ->get()
                ->getRowArray();

            $countdownStudent = sync_scholarship_course_expiry($jwt->user_id, $id);

            if ($this->data['student'] && $countdownStudent) {
                $this->data['student'] = array_merge($this->data['student'], [
                    'created_at' => $countdownStudent['created_at'] ?? ($this->data['student']['created_at'] ?? null),
                    'expire_at' => $countdownStudent['expire_at'] ?? ($this->data['student']['expire_at'] ?? null),
                    'graduate' => $countdownStudent['graduate'] ?? ($this->data['student']['graduate'] ?? 0),
                    'countdown_start_at' => $countdownStudent['countdown_start_at'] ?? null,
                    'countdown_end_at' => $countdownStudent['countdown_end_at'] ?? null,
                    'countdown_remaining_seconds' => $countdownStudent['countdown_remaining_seconds'] ?? null,
                    'countdown_is_expired' => $countdownStudent['countdown_is_expired'] ?? false,
                ]);
            }

            $certificate = $db->table('certificates')
                ->where('user_id', $jwt->user_id)
                ->where('entity_id', $id)
                ->get()
                ->getRowArray();

            $this->data['certificate_id'] = $certificate ? $certificate['id'] : false;

            if ($this->data['student']) {
                $this->data['graduate']             = $this->data['student']['graduate'] === '1' ? true : false;
                $this->data['pdf_read']             = $this->data['student']['progress'] == 100;
                $this->data['course_completed']     = $this->data['graduate'] && $this->data['pdf_read'] ? true : false;
                $this->data['is_enrolled']          = $db->table('course_students')->where('course_id', $id)->where('user_id', $jwt->user_id)->countAllResults() > 0 ? true : false;
                $this->data['has_valid_live_session'] = $db->table('live_attendance')
                    ->where('user_id', $jwt->user_id)
                    ->where('course_id', $id)
                    ->where('status', 1)
                    ->where('duration >=', 1800)
                    ->where('deleted_at', null)
                    ->countAllResults() > 0;
                // Peserta RuangAI2026WSGenAI tidak pernah expire
                $isWSGenAI = isset($this->data['student']['program']) && $this->data['student']['program'] === 'RuangAI2026WSGenAI';
                $countdownExpired = !empty($this->data['student']['countdown_is_expired']);
                $this->data['is_expire']            = $isWSGenAI ? false : ($countdownExpired || ((isset($this->data['student']['expire_at']) && $this->data['student']['expire_at'] && $this->data['student']['expire_at'] < date('Y-m-d H:i:s')) ? true : false));
            } else {
                $this->data['course_completed'] = false;
                $this->data['pdf_read']         = false;
                $this->data['is_enrolled']      = false;
                $this->data['has_valid_live_session'] = false;
                $this->data['is_expire']        = false;
            }

            $today = date('Y-m-d');
            $now   = date('H:i:s');
            $isRAICollaboration = isset($this->data['student']['reference_comentor']) && $this->data['student']['reference_comentor'] == 'rai-career';
            $isUnlimitedAccess = in_array($this->data['student']['up_occupation'] ?? $this->data['student']['sp_occupation'] ?? '', ['freelance', 'fresh_graduate', 'jobseeker']);
            $nextLiveSessionQuery = $db->table('live_meetings')
                ->select('live_meetings.*, live_batch.name as batch_name, live_meetings.zoom_link, live_meetings.zoom_meeting_id, live_meetings.meeting_duration')
                ->join('live_batch', 'live_batch.id = live_meetings.live_batch_id')
                ->where('live_batch.course_id', $id)
                ->where('live_meetings.deleted_at', null)
                ->groupStart()
                    ->where('live_meetings.meeting_date >', $today)
                    ->orWhere('live_meetings.meeting_date', $today)
                ->groupEnd()
                ->orderBy('live_meetings.meeting_date', 'ASC')
                ->orderBy('live_meetings.meeting_time', 'ASC');

            if ($isRAICollaboration || $isUnlimitedAccess) {
                $nextLiveSessionQuery->where('live_meetings.live_batch_id', 12);
                $nextLiveSessionQuery->where('live_batch.status', 'upcoming');
            } else {
                $nextLiveSessionQuery->where('live_batch.status', 'ongoing');
            }

            $nextLiveSession = $nextLiveSessionQuery->get()->getResultArray();

            $this->data['next_live_session'] = null;
            if ($nextLiveSession) {
                foreach ($nextLiveSession as $session) {
                    $duration = isset($session['meeting_duration']) ? intval($session['meeting_duration']) : 120;
                    $meetingEndTime = date('H:i:s', strtotime('+' . $duration . ' minutes', strtotime($session['meeting_time'])));

                    if ($session['meeting_date'] === $today && $now > $meetingEndTime) {
                        continue;
                    }

                    $attendance = $db->table('live_attendance')
                        ->where('user_id', $jwt->user_id)
                        ->where('live_meeting_id', $session['id'])
                        ->where('deleted_at', null)
                        ->get()
                        ->getRowArray();

                    $session['is_registered'] = $attendance ? true : false;
                    $session['zoom_join_link'] = $attendance['zoom_join_link'] ?? $session['zoom_link'] ?? null;
                    $this->data['next_live_session'] = $session;
                    break;
                }
            }


            // Get completed lessons for current user
            $completed = $db->table('course_lesson_progress')
                ->select('lesson_id')
                ->where('user_id', $jwt->user_id)
                ->where('course_id', $id)
                ->get()
                ->getResultArray();

            $completedLessonIds = array_column($completed, 'lesson_id');

            // Get lessons for this course
            if (! $lessons = cache('course_' . $id . '_lessons')) {
                $lessons = $db->table('course_lessons')
                    ->select('course_lessons.*, course_topics.*, course_lessons.id as id')
                    ->join('course_topics', 'course_topics.id = course_lessons.topic_id', 'left')
                    ->where('course_lessons.course_id', $id)
                    ->where('course_lessons.status', 1)
                    ->where('course_lessons.mandatory', 1)
                    ->where('course_lessons.deleted_at', null)
                    ->orderBy('course_topics.topic_order', 'ASC')
                    ->orderBy('course_lessons.lesson_order', 'ASC')
                    ->get()
                    ->getResultArray();

                // Save into the cache for 1 hours
                cache()->save('course_' . $id . '_lessons', $lessons, 3600);
            }

            $lessonsCompleted = [];
            $numCompleted     = 0;

            foreach ($lessons as $key => $lesson) {
                // Tambahkan status is_completed ke setiap lesson
                $this->data['course']['lessons'][$lesson['topic_title']][] = $lesson;
                $lessonsCompleted[] = [
                    'id'        => $lesson['id'],
                    'completed' => in_array($lesson['id'], $completedLessonIds, true),
                ];
                if (in_array($lesson['id'], $completedLessonIds, true)) {
                    $numCompleted++;
                }
            }

            // Last progress: the most recent lesson visited by user for this course
            $lastProgress = $db->table('course_lesson_progress')
                ->select('lesson_id')
                ->where('user_id', $jwt->user_id)
                ->where('course_id', $id)
                ->orderBy('created_at', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $this->data['last_progress_lesson_id'] = $lastProgress['lesson_id'] ?? null;

            $this->data['is_comentor'] = ($jwt->user['role_slug'] ?? '') === 'co-mentor';
            $this->data['group_comentor'] = false;
            if ($this->data['student']['reference_comentor'] ?? null) {
                $this->data['group_comentor'] = $db->table('shorteners')
                    ->where('code', $this->data['student']['reference_comentor'])
                    ->get()
                    ->getRowArray();
            }

            return $this->respond($this->data);
        }

        return $this->respond([
            'response_code'    => 404,
            'response_message' => 'Not found',
        ]);
    }

    public function postHeregister()
    {
        $Heroic = new \App\Libraries\Heroic();
        $jwt    = $Heroic->checkToken();

        // Update expire_at to null
        $db = \Config\Database::connect();
        $db->table('course_students')
            ->where('user_id', $jwt->user_id)
            ->where('course_id', $this->request->getPost('course_id'))
            ->update([
                'expire_at' => null
            ]);

        $courseStudent = $db->table('course_students')
            ->where('user_id', $jwt->user_id)
            ->where('course_id', $this->request->getPost('course_id'))
            ->get()
            ->getRowArray();

        if ($courseStudent['graduate'] !== '1') {
            // Update field program in scholarship_participants to Active program
            $activeProgram = $db->table('scholarship_events')
                ->select('code, title')
                ->where('status', 'ongoing')
                ->get()
                ->getRowArray()['code'] ?? null;

            $db->table('scholarship_participants')
                ->where('user_id', $jwt->user_id)
                ->update([
                    'program' => $activeProgram
                ]);
        }

        return $this->respond([
            'response_code'    => 200,
            'response_message' => 'Success',
            'active_program'   => $activeProgram ?? null,
        ]);
    }

    public function postMarkPdfRead()
    {
        $Heroic = new \App\Libraries\Heroic();
        $jwt    = $Heroic->checkToken();

        $db = \Config\Database::connect();
        $courseId = 1; // Assuming course id is 1 for beasiswa

        // Update progress to 100
        $db->table('course_students')
            ->where('user_id', $jwt->user_id)
            ->where('course_id', $courseId)
            ->update(['progress' => 100]);

        return $this->respond([
            'response_code'    => 200,
            'response_message' => 'PDF marked as read',
        ]);
    }

    public function getPdfViewer()
    {
        return redirect('/beasiswa/intro/pdf_viewer/');
    }
}
