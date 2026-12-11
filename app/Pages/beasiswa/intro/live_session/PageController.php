<?php

namespace App\Pages\beasiswa\intro\live_session;

use App\Pages\BaseController;

class PageController extends BaseController
{
    public $data = [
        'page_title'  => 'Live Session',
        'module'      => 'courses',
        'active_page' => 'live',
    ];

    public function getData()
    {
        $course_id = 1;
        helper('scholarship');
        
        $Heroic = new \App\Libraries\Heroic();
        $jwt    = $Heroic->checkToken(true);

        $db                   = \Config\Database::connect();
        $this->data['course'] = $db->table('courses')
            ->where('courses.id', $course_id)
            ->get()
            ->getRowArray();

        if ($course_id == 1) {
            $this->data['module'] = 'misi_beasiswa';
        }

        // Get attended events
        $attended = $db->table('live_attendance')
            ->select('live_meeting_id, live_meetings.meeting_code, live_meetings.title, 
            live_meetings.subtitle, live_meetings.theme_code, duration, meeting_feedback_id, 
            meeting_date, meeting_time, live_batch.name as batch_title, 
            live_attendance.status, live_attendance.zoom_join_link, live_meetings.recording_link, ADDTIME(meeting_time, SEC_TO_TIME(meeting_duration * 60)) AS meeting_end')
            ->join('live_meetings', 'live_meetings.id = live_attendance.live_meeting_id')
            ->join('live_batch', 'live_batch.id = live_meetings.live_batch_id')
            ->where('live_attendance.course_id', $course_id)
            ->where('user_id', $jwt->user_id)
            ->where('live_attendance.deleted_at', null)
            ->orderBy('live_meetings.meeting_date', 'asc')
            ->get()
            ->getResultArray();
        if ($attended) {
            $attendedCode = [];
            foreach ($attended as $key => $value) {
                if ($value['status'] === '1')
                    $attendedCode[] = $value['theme_code'];
            }
        }

        // Ambil data participant untuk pengecekan reference
        $participant = $db->table('scholarship_participants')
            ->select('reference, reference_comentor, is_reference_followup, program, prev_chapter, is_participating_other_ai_program')
            ->where('user_id', $jwt->user_id)
            ->get()
            ->getRow();

        // Query live sessions berdasarkan reference
        $liveMeetingsQuery = $db->table('live_meetings')
            ->select('live_meetings.*, live_batch.name as batch_name')
            ->join('live_batch', 'live_batch.id = live_meetings.live_batch_id')
            ->where('live_batch.status', 'ongoing')
            ->where('live_batch.course_id', $course_id)
            ->where('live_meetings.deleted_at', null);

        // if ($participant && isset($participant->reference) && $participant->reference == '965f40') {
        //     // Jika reference 965F40, hanya ambil Batch Comentor Followup dengan meeting_code UNINDRA
        //     $liveMeetingsQuery->where('live_batch.name', 'Batch Comentor Followup');
        //     $liveMeetingsQuery->where('live_meetings.meeting_code', 'UNINDRA');
        //     $this->data['is_followup'] = true;
        // } else {
        //     // Jika bukan reference 965F40, ambil yang bukan Batch Comentor Followup
        //     $liveMeetingsQuery->where('live_batch.name !=', 'Batch Comentor Followup');
        // }
            $this->data['is_followup'] = false;

        $live_sessions = $liveMeetingsQuery
            ->orderBy('meeting_date', 'ASC')
            ->orderBy('meeting_time', 'ASC')
            ->get()
            ->getResultArray();

        $this->data['live_sessions'] = [];

        if ($live_sessions) {
            $readyLiveSessions = [];
            foreach ($live_sessions as $key => $live_session) {
                $readyLiveSessions[$key] = $live_session;

                $feedbackExists = $db->table('live_meeting_feedback')
                    ->where('user_id', $jwt->user_id)
                    ->where('live_meeting_id', $live_session['id'])
                    ->countAllResults() > 0;

                $readyLiveSessions[$key]['feedback_submitted'] = $feedbackExists;

                // Cek apakah user sudah daftar di sesi ini
                $attendanceRecord = null;
                foreach ($attended as $a) {
                    if ((int) $a['live_meeting_id'] === (int) $live_session['id']) {
                        $attendanceRecord = $a;
                        break;
                    }
                }
                $isRegistered = $attendanceRecord !== null;
                $readyLiveSessions[$key]['is_registered'] = $isRegistered;
                $readyLiveSessions[$key]['zoom_join_link'] = $attendanceRecord['zoom_join_link'] ?? null;

                // Cek jika tanggal sudah lewat
                if (date('Y-m-d') === $live_session['meeting_date']) {
                    // Cek jika waktu sudah lewat 2 jam
                    if (date('H:i:s') > date('H:i:s', strtotime('+2 hours', strtotime($live_session['meeting_time'])))) {
                        if (in_array($live_session['id'], $attended, true)) {
                            $readyLiveSessions[$key]['status_date'] = 'attended';
                        } else {
                            $readyLiveSessions[$key]['status_date'] = 'completed';
                        }
                    } elseif (date('H:i:s') < $live_session['meeting_time']) {
                        $readyLiveSessions[$key]['status_date'] = 'upcoming';
                    } else {
                        $readyLiveSessions[$key]['status_date'] = 'ongoing';
                    }
                } elseif (date('Y-m-d') > $live_session['meeting_date']) {
                    if (in_array($live_session['id'], $attended, true)) {
                        $readyLiveSessions[$key]['status_date'] = 'attended';
                    } else {
                        $readyLiveSessions[$key]['status_date'] = 'completed';
                    }
                } else {
                    $readyLiveSessions[$key]['status_date'] = 'upcoming';
                }

                // Pack live meeting by status
                $this->data['live_sessions'][$live_session['status']][] = $readyLiveSessions[$key];
            }
        }

        $this->data['enable_live_recording'] = true;

        $this->data['attended']     = $attended;
        $this->data['attendedCode'] = $attendedCode ?? [];

        // Get course_students
        $this->data['student'] = $db->table('course_students')
            ->select('course_students.progress, course_students.created_at, course_students.graduate, certificates.cert_claim_date, certificates.cert_code, course_students.expire_at, scholarship_participants.program')
            ->join('certificates', 'certificates.user_id = course_students.user_id AND certificates.entity_id = course_students.course_id', 'left')
            ->join('scholarship_participants', 'scholarship_participants.user_id = course_students.user_id', 'left')
            ->where('course_students.course_id', $course_id)
            ->where('course_students.user_id', $jwt->user_id)
            ->get()
            ->getRowArray();

        $countdownStudent = sync_scholarship_course_expiry($jwt->user_id, $course_id);

        if ($this->data['student'] && $countdownStudent) {
            $this->data['student'] = array_merge($this->data['student'], [
                'created_at' => $countdownStudent['created_at'] ?? ($this->data['student']['created_at'] ?? null),
                'expire_at' => $countdownStudent['expire_at'] ?? ($this->data['student']['expire_at'] ?? null),
                'graduate' => $countdownStudent['graduate'] ?? ($this->data['student']['graduate'] ?? 0),
                'countdown_end_at' => $countdownStudent['countdown_end_at'] ?? null,
                'countdown_is_expired' => $countdownStudent['countdown_is_expired'] ?? false,
            ]);
        }

        // Peserta RuangAI2026WSGenAI tidak pernah expire
        $isWSGenAI = isset($this->data['student']['program']) && $this->data['student']['program'] === 'RuangAI2026WSGenAI';
        $countdownExpired = !empty($this->data['student']['countdown_is_expired']);
        $this->data['is_expire'] = $isWSGenAI ? false : ($countdownExpired || ($this->data['student']['expire_at'] && $this->data['student']['expire_at'] < date('Y-m-d H:i:s') ? true : false));

        // Check if user has already completed the course
        $completedLessons = $db->table('course_lessons')
            ->select('count(course_lessons.id) as total_lessons, count(course_lesson_progress.user_id) as completed')
            ->join('course_lesson_progress', 'course_lesson_progress.lesson_id = course_lessons.id AND user_id = ' . $jwt->user_id, 'left')
            ->where('course_lessons.course_id', $course_id)
            ->get()
            ->getRowArray();
        $this->data['total_lessons']    = $completedLessons['total_lessons'] ?? 1;
        $this->data['lesson_completed'] = $completedLessons['completed'] ?? 0;
        $this->data['completed']        = round($completedLessons['completed'] / $completedLessons['total_lessons'] * 100);

        $this->data['user'] = $db->table('users')
            ->select('id, name, role_id')
            ->where('id', $jwt->user_id)
            ->get()
            ->getRowArray();

        $this->data['is_mentor'] = ($jwt->user['role_slug'] ?? '') === 'mentor';
        $this->data['is_comentor'] = ($jwt->user['role_slug'] ?? '') === 'co-mentor';
        $this->data['is_mentee_comentor'] = false;
        $this->data['is_reference_followup'] = $participant && $participant->is_reference_followup == 1 ? true : false;
        $this->data['is_participating_other_ai_program'] = $participant && $participant->is_participating_other_ai_program == 1 ? true : false;
        $this->data['comentor'] = null;
        $this->data['program'] = $participant ? $participant->program : null;
        $this->data['prev_chapter'] = $participant ? $participant->prev_chapter : null;
        
        if ($participant) {
            if (isset($participant->reference_comentor) && trim($participant->reference_comentor) !== '') {
                $this->data['is_mentee_comentor'] = true;
                $comentorData = $db->table('scholarship_participants')
                    ->select('fullname')
                    ->where('scholarship_participants.referral_code_comentor', $participant->reference_comentor)
                    ->get()
                    ->getRow();
                $this->data['comentor'] = $comentorData ? $comentorData->fullname : null;
            }
        }

        // Jika tidak mengandung "CO-" atau "co-", lanjutkan proses
        return $this->respond($this->data);
    }

    public function postCheckAttendedStatus()
    {
        $Heroic = new \App\Libraries\Heroic();
        $jwt    = $Heroic->checkToken();
        $meeting_id = $this->request->getPost('meeting_id');

        // Get meeting_feedback_id by user_id and live_meeting_id
        $db = \Config\Database::connect();
        $meeting_feedback_id = $db->table('live_meeting_feedback')
            ->select('id')
            ->where('user_id', $jwt->user_id)
            ->where('live_meeting_id', $meeting_id)
            ->get()
            ->getRowArray()['id'] ?? null;

        if ($meeting_feedback_id) {
            // Update live_attendance
            $db->table('live_attendance')
                ->where('user_id', $jwt->user_id)
                ->where('live_meeting_id', $meeting_id)
                ->update([
                    'meeting_feedback_id' => $meeting_feedback_id,
                    'status' => 1
                ]);

            return $this->respond([
                'status' => 'success'
            ]);
        }

        return $this->respond([
            'status' => 'failed'
        ]);
    }
}
