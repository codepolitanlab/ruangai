<div class="appContent py-4 rd-dashboard" style="min-height:90vh">

    <!-- ===== Hero sambutan ===== -->
    <section class="rd-hero">
        <img
            class="rd-hero-avatar"
            :src="data?.user?.avatar && data?.user?.avatar != '' ? data?.user?.avatar : `https://ui-avatars.com/api/?name=${data?.name ?? 'El'}&background=1A2840&color=FFF`"
            alt="avatar">
        <div>
            <p class="rd-hero-greet">Selamat Belajar,</p>
            <h2 class="rd-hero-name" x-text="data?.name"></h2>
        </div>
    </section>

    <!-- ===== Show Expire Alert ===== -->
    <template x-if="data.is_expire">
        <section class="rd-verify">
            <div class="d-flex gap-3 align-items-start w-100">
                <div class="rd-verify-icon"><i class="bi bi-stopwatch-fill"></i></div>
                <div style="min-width:0">
                    <h5 class="m-0">Program Belajar Chapter 4 Sudah Ditutup</h5>
                    <p class="mb-0">Pendaftaran untuk Chapter 4 telah ditutup. Nantikan informasi untuk chapter berikutnya.</p>
                </div>
            </div>
        </section>
    </template>

    <!-- ===== Menu Mentor / Co-Mentor ===== -->
    <section class="rd-section-card">
        <h3 class="rd-section-title" x-text="data?.is_mentor ? 'Mentor' : 'CO-Mentor'"></h3>
        <div class="rd-course-grid">
            <a class="rd-course rd-course-2 rd-course-wide"
               :href="data?.is_mentor ? '/mentor' : '/comentor'"
               @click.prevent="$router.navigate(data?.is_mentor ? '/mentor' : '/comentor')">
                <div class="rd-course-star"><i class="bi bi-people-fill"></i></div>
                <div class="rd-course-body">
                    <div class="rd-course-badges">
                        <span class="rd-badge rd-badge-solid"><i class="bi bi-people"></i> <span x-text="data?.is_mentor ? 'Mentor' : 'CO-Mentor'"></span></span>
                    </div>
                    <h4 class="rd-course-title">Lihat Mentee Kamu</h4>
                    <div class="rd-course-meta">
                        <i class="bi bi-arrow-right"></i>
                        <span>Lihat Daftar Mentee</span>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- ===== Lanjutkan belajar ===== -->
    <a class="rd-resume" x-cloak x-show="data?.last_course?.id"
       :href="`/courses/intro/${data?.last_course?.id}/${data?.last_course?.slug}/lessons`"
       @click.prevent="data?.last_course?.id && $router.navigate(`/courses/intro/${data.last_course.id}/${data.last_course.slug}/lessons`)">
        <div class="rd-resume-thumb">
            <i class="bi bi-play-circle-fill"></i>
        </div>
        <div class="rd-resume-body">
            <div class="rd-resume-label">Terakhir Dipelajari</div>
            <div class="rd-resume-cta"><i class="bi bi-play-fill"></i> Lanjutkan Belajar</div>
            <div class="rd-resume-title" x-text="data?.last_course?.title"></div>
            <div class="rd-resume-progress">
                <div class="rd-resume-progress-fill" :style="`width:${data?.last_course?.total_lessons ? Math.round((data?.last_course?.lesson_completed || 0) / data.last_course.total_lessons * 100) : 0}%`"></div>
            </div>
            <div class="rd-resume-percent" x-text="(data?.last_course?.total_lessons ? Math.round((data?.last_course?.lesson_completed || 0) / data.last_course.total_lessons * 100) : 0) + '% selesai'"></div>
        </div>
    </a>

    <!-- ===== Tutorial ===== -->
    <section class="rd-verify d-flex flex-column flex-md-row gap-2 justify-content-between align-items-md-center">
        <span>Tutorial Belajar dan misi Beasiswa Ruang AI</span>
        <button @click="setVideoTutorial(videoTutorial)" type="button" class="rd-btn rd-btn-primary" data-bs-toggle="modal" data-bs-target="#modalTutorial">
            Lihat Tutorial <i class="bi bi-camera-video ms-2"></i>
        </button>
    </section>

    <!-- ===== Verifikasi email ===== -->
    <section x-show="!meta.isValidEmail" class="rd-verify my-1">
        <div class="d-flex gap-3 align-items-start w-100">
            <div class="rd-verify-icon"><i class="bi bi-envelope-exclamation"></i></div>
            <div style="min-width:0">
                <h5 class="m-0">Kamu belum memverifikasi email nih!</h5>
                <p class="mb-0">Segera lakukan verifikasi email agar semua fitur bisa diakses.</p>
            </div>
        </div>
        <button x-show="!meta.loading" type="button" x-on:click="showPopupVerification()" class="rd-btn rd-btn-primary my-3">Verifikasi Email Sekarang</button>
        <button x-show="meta.loading" type="button" disabled class="rd-btn rd-btn-primary my-3">
            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            Sedang mengirim OTP...
        </button>
    </section>

    <!-- ===== Join Grup ===== -->
    <section class="rd-voucher">
        <p class="rd-voucher-text">Belum gabung Komunitas RuangAI?</p>
        <a href="https://t.me/codepolitan/102492" target="_blank" class="rd-btn rd-btn-primary">
            <i class="bi bi-telegram"></i> Gabung Grup
        </a>
    </section>

</div>
