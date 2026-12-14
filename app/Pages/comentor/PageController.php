<?php

namespace App\Pages\comentor;

use App\Pages\BaseController;
use Firebase\JWT\JWT;

class PageController extends BaseController
{
    public $data = [
        'page_title'  => 'Co-Mentor',
        'module'      => 'comentor',
        'active_page' => 'comentor',
        'body_class'  => 'rd-dashboard-page',
        'data_url'    => '/comentor/data/',
    ];

    public function getData()
    {
        helper('scholarship');
        
        $Heroic = new \App\Libraries\Heroic();
        $jwt = $Heroic->checkToken(true);
        $this->data['name'] = $jwt->user['name'];

        // Role Mentor (5) melihat peserta kerjasama RAI-CAREER
        $isMentor = ($jwt->user['role_slug'] ?? '') === 'mentor';
        if ($isMentor) {
            $this->data['page_title'] = 'Mentor';
        }

        $db = \Config\Database::connect();
        
        // Check if user is scholarship participant
        if (! function_exists('is_scholarship_participant')) helper('scholarship');
        $this->data['is_scholarship_participant'] = \is_scholarship_participant($jwt->user_id);
        $this->data['scholarship_url'] = scholarship_registration_url($jwt->user_id);
        
        // If user is not scholarship participant, return early with empty data
        if (! $this->data['is_scholarship_participant'] && ! $isMentor) {
            $this->data['leader'] = null;
            $this->data['members'] = [];
            $this->data['total_member'] = 0;
            $this->data['total_graduate'] = 0;
            $this->data['leaderboard'] = [];
            return $this->respond($this->data);
        }

        $participantModel = new \App\Models\ScholarshipParticipantModel();
        $leader = $participantModel
            ->select('scholarship_participants.*, users.role_id, roles.role_slug, user_profiles.occupation as jobs')
            ->join('users', 'users.id = scholarship_participants.user_id')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->join('user_profiles', 'user_profiles.user_id = scholarship_participants.user_id', 'left')
            ->where('scholarship_participants.user_id', $jwt->user_id)
            ->where('scholarship_participants.deleted_at', null)
            ->first();
        
        // Additional null check for leader
        if (! $leader && ! $isMentor) {
            $this->data['leader'] = null;
            $this->data['members'] = [];
            $this->data['total_member'] = 0;
            $this->data['total_graduate'] = 0;
            $this->data['leaderboard'] = [];
            return $this->respond($this->data);
        }

        // $memberQuery = $participantModel->select("
        //         scholarship_participants.user_id,
        //         MAX(scholarship_participants.fullname) as fullname,
        //         MAX(scholarship_participants.whatsapp) as whatsapp,
        //         MAX(scholarship_participants.email) as email,
        //         MAX(scholarship_participants.occupation) as occupation,
        //         MAX(scholarship_participants.program) as program,
        //         MAX(scholarship_participants.prev_chapter) as prev_chapter,
        //         MAX(scholarship_participants.created_at) as joined_at, 
        //         MAX(course_students.graduate) as graduate, 
        //         MAX(course_students.progress) as progress, 
        //         MAX(course_students.cert_claim_date) as cert_claim_date, 
        //         COUNT(CASE WHEN live_attendance.status = 1 THEN 1 END) as total_live_session,
        //         COUNT(CASE WHEN live_attendance.status = 1 AND live_attendance.created_at >= '2025-08-12' THEN 1 END) as valid_live_since_batch2,
        //         MIN(CASE WHEN live_attendance.status = 1 THEN live_attendance.created_at END) as graduated_at,
        //         MAX(scholarship_participants.is_reference_followup) as is_reference_followup,
        //         scholarship_participants.reference_comentor
        //     ")
        //     ->join('course_students', 'course_students.user_id = scholarship_participants.user_id', 'left')
        //     ->join('live_attendance', 'live_attendance.user_id = scholarship_participants.user_id', 'left')
        //     ->where('scholarship_participants.reference_comentor', $leader['referral_code_comentor'])
        //     ->where('scholarship_participants.deleted_at', null)
        //     ->groupBy('scholarship_participants.user_id')
        //     ->get();

        // Get memberQuery from view_participants
        if ($isMentor) {
            // Meeting live yang pendaftarnya ikut masuk daftar mentee RAI-CAREER,
            // walau users.source-nya bukan AIforMarketer.
            $mentorMeetingCodes = ['WEBINAR17DESEMBER']; // Webinar Desember 2026

            $liveRegistrations = $db->table('live_attendance')
                ->select('live_attendance.user_id, live_attendance.created_at AS registered_at, live_meetings.title, live_meetings.meeting_date, live_meetings.thumbnail')
                ->join('live_meetings', 'live_meetings.id = live_attendance.live_meeting_id')
                ->whereIn('live_meetings.meeting_code', $mentorMeetingCodes)
                ->where('live_attendance.deleted_at', null)
                ->orderBy('live_attendance.created_at', 'DESC')
                ->get()
                ->getResultArray();

            $liveRegistrantIds = [];
            $liveRegisteredAt  = [];
            $liveMeetingLabels = [];
            $liveMeetingThumbs = [];
            foreach ($liveRegistrations as $registration) {
                $userId                     = $registration['user_id'];
                $liveRegistrantIds[$userId] = $userId;
                $liveRegisteredAt[$userId]  ??= $registration['registered_at'];

                $label = trim($registration['title'] . ' (' . date('d/m/Y', strtotime($registration['meeting_date'])) . ')');
                $liveMeetingLabels[$userId][$label] = $label;

                if (! isset($liveMeetingThumbs[$userId]) && ! empty($registration['thumbnail'])) {
                    $liveMeetingThumbs[$userId] = $registration['thumbnail'];
                }
            }
            $liveRegistrantIds = array_values($liveRegistrantIds);

            $membersQuery = $db->table('users')
                ->select('users.id as user_id, users.name as fullname, users.email, users.phone as whatsapp, users.avatar, users.source, user_profiles.occupation, users.created_at as tanggal_daftar')
                ->join('user_profiles', 'user_profiles.user_id = users.id AND user_profiles.deleted_at IS NULL', 'left')
                ->groupStart()
                    ->whereIn('users.source', ['AIforMarketer', 'RuangAIxBetterAndCo']);

            if ($liveRegistrantIds) {
                $membersQuery->orWhereIn('users.id', $liveRegistrantIds);
            }

            $members = $membersQuery
                ->groupEnd()
                ->where('users.deleted_at', null)
                ->orderBy('users.created_at', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($members as $key => $member) {
                $members[$key]['graduate']                  = 0;
                $members[$key]['progress']                  = 0;
                $members[$key]['total_live_session']        = 0;
                $members[$key]['tanggal_klaim_sertifikat']  = null;
                $members[$key]['is_reference_followup']     = 0;
            }
        } else {
            $referralCode = $leader['referral_code_comentor'] ?? null;
            $members = $db->table('view_participants')
                ->select('view_participants.*')
                ->where('view_participants.reference_comentor', $referralCode)
                ->get()
                ->getResultArray();
        }

        $liveRegistrantIdSet = array_map('intval', $liveRegistrantIds ?? []);

        // Mapping occupation ke bahasa Indonesia
        $occupationMap = [
            'employee' => 'Karyawan / Profesional / PNS',
            'fresh_graduate' => 'Fresh Graduate',
            'jobseeker' => 'Job Seeker / Pencari Kerja',
            'college_student' => 'Mahasiswa',
            'freelance' => 'Freelance',
            'entrepreneur' => 'Wirausaha (UMKM)',
            'student' => 'Pelajar',
        ];

        // Source utama peserta kerjasama RAI-CAREER (dipakai juga untuk filter Source di UI)
        $raiCareerSources = ['AIforMarketer', 'RuangAIxBetterAndCo'];

        foreach ($members as $key => $member) {
            // Penanda peserta yang masuk lewat pendaftaran live webinar RAI-CAREER
            $fromLive = in_array((int) ($member['user_id'] ?? 0), $liveRegistrantIdSet, true);
            $source   = trim((string) ($member['source'] ?? ''));

            $members[$key]['from_live'] = $fromLive;
            // Peserta yang masuk lewat live tetap dikelompokkan sebagai AIforMarketer,
            // tapi keterangannya "Daftar Live" (bukan source aslinya).
            $members[$key]['source_group'] = in_array($source, $raiCareerSources, true)
                ? $source
                : ($fromLive ? 'AIforMarketer' : $source);
            $members[$key]['source_label'] = $fromLive && ! in_array($source, $raiCareerSources, true)
                ? 'Daftar Live'
                : $source;

            $members[$key]['tanggal_live']  = $liveRegisteredAt[$member['user_id']] ?? null;
            $members[$key]['live_meetings'] = isset($liveMeetingLabels[$member['user_id']])
                ? implode('; ', $liveMeetingLabels[$member['user_id']])
                : null;
            $members[$key]['live_thumb'] = $liveMeetingThumbs[$member['user_id']] ?? null;

            // tanggal_daftar = tanggal daftar akun (users.created_at); pendaftar live
            // tetap diurutkan pakai tanggal daftar live-nya.
            $members[$key]['tanggal_sort'] = $fromLive && ! in_array($source, $raiCareerSources, true)
                ? ($members[$key]['tanggal_live'] ?? $member['tanggal_daftar'])
                : $member['tanggal_daftar'];

            // Fix untuk batch 1: graduated_at hanya valid jika ada live attendance sejak 2025-08-12
            // Cek program = RuangAI2025B1 ATAU prev_chapter = RuangAI2025B1 (yang daftar ulang)
            
            // TODO: Cek ulang
            // if (($member['prev_chapter'] === 'RuangAI2025B1' || $member['prev_chapter'] === 'RuangAI2025B2') 
            //     && $member['valid_live_since_batch2'] == 0) {
            //     $members[$key]['graduated_at'] = null;
            // }
            
            $members[$key]['status'] = $member['graduate'] == 1 ? 'lulus' : 'terdaftar';
            $members[$key]['progress'] = (int) $member['progress'];
            $members[$key]['total_live_session'] = (int) $member['total_live_session'];
            
            // Prioritize user_profiles.occupation (jobs), fallback to view_participants.occupation
            $occupation = !empty($member['occupation']) ? $member['occupation'] : ($member['occupation'] ?? '');
            $members[$key]['occupation'] = $occupationMap[$occupation] ?? $occupation;

            // Flagging berdasarkan is_reference_followup
            if ($member['is_reference_followup'] == 1) {
                // Peserta dari followup/mapping
                $members[$key]['from'] = 'mapping';
            } else {
                // Peserta dari register langsung
                $members[$key]['from'] = 'register';
            }
        }


        // Filter member graduated by status completed
        $graduated = count(array_filter($members, static fn($member) => $member['status'] === 'lulus'));
        $this->data['total_graduated'] = $graduated;
        $this->data['total_member'] = count($members);
        $this->data['members'] = $members;
        $this->data['leader'] = $leader;
        $this->data['is_mentor'] = $isMentor;

        return $this->respond($this->data);
    }
}
