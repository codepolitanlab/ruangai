
<?php
/**
 * Kartu kelas di Beranda.
 *
 * Daftar "Kelas Terbaru" diambil realtime dari tabel `cls_classes` (status active)
 * lewat PageController::getData() → `data.latest_classes`:
 *  - anggota kelas → link ke /bootcamp/classes/{id}/learn
 *  - pengunjung lain → link ke /bootcamp/classes/{id}/intro
 */
?>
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

    <!-- ===== Live session terdekat ===== -->
    <section class="rd-live-card" x-cloak x-show="data?.live_meeting">
        <div class="rd-live-body">
            <div class="rd-live-head">
                <span class="rd-live-tag">
                    <span class="rd-live-dot" x-show="data?.live_meeting?.status_date === 'ongoing'"></span>
                    <i class="bi bi-camera-video"></i>
                    <span x-text="data?.live_meeting?.status_date === 'ongoing'
                        ? 'Sedang Berlangsung'
                        : (data?.live_meeting?.status_date === 'ended' ? 'Sesi Selesai' : 'Live Session')"></span>
                </span>
                <span class="rd-badge rd-badge-outline" x-show="data?.live_meeting?.batch_name" x-text="data?.live_meeting?.batch_name"></span>
            </div>
            <h3 class="rd-live-title" x-text="data?.live_meeting?.title"></h3>
            <p class="rd-live-meta">
                <span x-show="data?.live_meeting?.mentor_name"><i class="bi bi-person-video3"></i><span x-text="data?.live_meeting?.mentor_name"></span></span>
                <span><i class="bi bi-calendar"></i><span x-text="$heroicHelper.formatDate(data?.live_meeting?.meeting_date)"></span></span>
                <span><i class="bi bi-clock"></i><span x-text="(data?.live_meeting?.meeting_time || '').substring(0, 5) + ' WIB'"></span></span>
            </p>
            <div class="rd-live-actions">
                <a class="rd-btn rd-btn-primary" x-show="data?.live_meeting?.zoom_join_link"
                   :href="data?.live_meeting?.zoom_join_link" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right"></i> Gabung Zoom
                </a>
                <a class="rd-btn rd-btn-whatsapp" x-show="data?.live_meeting?.zoom_join_link && data?.live_meeting?.whatsapp_group"
                   :href="data?.live_meeting?.whatsapp_group" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp"></i> Gabung Grup WhatsApp
                </a>
                <button type="button" class="rd-btn rd-btn-primary"
                        x-show="!data?.live_meeting?.zoom_join_link && !data?.live_meeting?.is_ended"
                        :disabled="registeringZoom || !data?.live_meeting?.can_register"
                        @click="registerZoom()">
                    <span x-show="registeringZoom" class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <i class="bi bi-camera-video" x-show="!registeringZoom"></i>
                    <span x-text="data?.live_meeting?.can_register ? 'Daftar Zoom' : 'Zoom belum tersedia'"></span>
                </button>
                <span class="rd-btn rd-btn-muted"
                      x-show="!data?.live_meeting?.zoom_join_link && data?.live_meeting?.is_ended">
                    <i class="bi bi-clock-history"></i> Pendaftaran ditutup
                </span>
            </div>
        </div>
        <img class="rd-live-thumb" x-show="data?.live_meeting?.thumbnail"
             :src="data?.live_meeting?.thumbnail" :alt="data?.live_meeting?.title" loading="lazy"
             role="button" title="Lihat gambar"
             @click="previewThumb(data?.live_meeting?.thumbnail)">
    </section>

    <!-- ===== Terakhir dipelajari ===== -->
    <a class="rd-resume" x-cloak x-show="data?.last_studied"
       :href="data?.last_studied?.url"
       @click.prevent="data?.last_studied?.url && $router.navigate(data.last_studied.url)">
        <div class="rd-resume-thumb"
            :style="data?.last_studied?.thumbnail ? `background-image:url('${data.last_studied.thumbnail}')` : ''">
            <i class="bi bi-play-circle-fill" x-show="!data?.last_studied?.thumbnail"></i>
        </div>
        <div class="rd-resume-body">
            <div class="rd-resume-label">Terakhir Dipelajari</div>
            <div class="rd-resume-cta"><i class="bi bi-play-fill"></i> Lanjutkan Belajar</div>
            <div class="rd-resume-title" x-text="data?.last_studied?.title"></div>
            <div class="rd-resume-progress">
                <div class="rd-resume-progress-fill" :style="`width:${data?.last_studied?.progress || 0}%`"></div>
            </div>
            <div class="rd-resume-percent" x-text="(data?.last_studied?.progress || 0) + '% selesai'"></div>
        </div>
    </a>

    <!-- ===== Bootcamp aktif yang diikuti ===== -->
    <section class="rd-section-card" x-cloak x-show="(data?.my_bootcamps?.length ?? 0) > 0">
        <h3 class="rd-section-title">Bootcamp Aktif</h3>
        <div class="rd-course-grid">
            <template x-for="(bootcamp, i) in data.my_bootcamps" :key="'home-bootcamp-' + bootcamp.id">
                <a class="rd-course rd-course-live" :class="i === 0 ? 'rd-course-wide' : ''"
                   :href="bootcamp.url"
                   @click.prevent="bootcamp.url && $router.navigate(bootcamp.url)">
                    <div class="rd-course-star"><i class="bi bi-mortarboard"></i></div>
                    <div class="rd-course-body">
                        <div class="rd-course-badges">
                            <span class="rd-badge rd-badge-solid"><i class="bi bi-camera-video"></i> Live Class</span>
                            <span class="rd-badge rd-badge-outline" x-show="bootcamp.batch_name" x-text="bootcamp.batch_name"></span>
                        </div>
                        <h4 class="rd-course-title" x-text="bootcamp.course_title"></h4>
                        <div class="rd-course-meta">
                            <i class="bi bi-play-fill"></i>
                            <span x-text="(bootcamp.total_materials || 0) + ' Pertemuan'"></span>
                        </div>
                    </div>
                </a>
            </template>
        </div>
    </section>

    <!-- ===== Kelas Terbaru + kartu promo ===== -->
    <section class="rd-section-card">
        <!-- ===== Kartu promo ===== -->
        <section class="rd-promo">
            <div class="rd-promo-content">
                <h3 class="rd-promo-title"><span class="text-white">Mastery Class</span><br>Generative AI</h3>
                <p class="rd-promo-sub">Bangun website portfolio personal yang profesional</p>
                <div>
                    <a href="https://ruangai.id" target="_blank" class="rd-btn rd-btn-primary">Daftar Sekarang <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </section>
        <div x-cloak x-show="(data?.latest_classes?.length ?? 0) > 0">
            <h3 class="rd-section-title mt-4">Kelas Terbaru</h3>
            <div class="rd-course-grid">
                <template x-for="(kelas, i) in data.latest_classes" :key="'home-latest-' + kelas.id">
                    <a class="rd-course" :class="[i === 0 && !kelas.is_static ? 'rd-course-wide' : '', 'rd-course-' + ((i % 3) + 1)]"
                       :href="kelas.url || '#'"
                       :target="kelas.url && kelas.url.startsWith('http') ? '_blank' : null"
                       :rel="kelas.url && kelas.url.startsWith('http') ? 'noopener' : null"
                       @click.prevent="openClass(kelas.url)">
                        <div class="rd-course-star"><i class="bi bi-stars"></i></div>
                        <div class="rd-course-body">
                            <div class="rd-course-badges">
                                <span class="rd-badge rd-badge-solid"><i class="bi bi-camera-video"></i> Live Class</span>
                                <span class="rd-badge rd-badge-outline" x-show="kelas.batch_name" x-text="kelas.batch_name"></span>
                            </div>
                            <h4 class="rd-course-title" x-text="kelas.course_title"></h4>
                            <div class="rd-course-meta">
                                <i class="bi bi-play-fill"></i>
                                <span x-text="(kelas.total_materials || 0) + ' Pertemuan'"></span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    </section>

    <!-- ===== Voucher ===== -->
    <section class="rd-voucher">
        <p class="rd-voucher-text">Sudah punya voucher kelas?</p>
        <a href="/voucher" class="rd-btn rd-btn-primary">Klaim Voucher Disini</a>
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

    <!-- ===== Tutorial ===== -->
    <!-- <section class="rd-verify d-flex flex-column flex-md-row gap-2 justify-content-between align-items-center">
        <span>Butuh bantuan memulai? Tonton tutorial singkat berikut.</span>
        <button @click="setVideoTutorial(videoTutorial)" type="button" class="rd-btn rd-btn-primary" data-bs-toggle="modal" data-bs-target="#modalTutorial">Lihat Tutorial <i class="bi bi-camera-video ms-2"></i></button>
    </section> -->

</div>