<div
	class="header-mobile-only rd-page"
	id="comentor"
	x-data="$heroic({
    title: `<?= $page_title ?>`,
    url: `<?= $data_url ?? '/comentor/data/' ?>`,
    // Daftar mentee berubah setiap ada pendaftar baru — jangan pakai cache SPA
    clearCachePath: `<?= $data_url ?? '/comentor/data/' ?>`,
    meta: {
        expandDesc: false,
        graduate: false,
        email: '',
        isValidEmail: false,
        loading: false,
        videoTutorial: null
    }})">

	<style>
		#comentor .mentee-head {
			display: flex;
			align-items: center;
			gap: 12px;
			padding: 18px 20px 8px;
		}
		#comentor .mentee-back {
			width: 38px;
			height: 38px;
			border-radius: 12px;
			background: var(--rd-surface);
			border: 1px solid var(--rd-border);
			color: var(--rd-text);
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}
		#comentor .mentee-heading {
			margin: 0;
			font-size: 1.7rem;
			font-weight: 700;
			line-height: 1.2;
			color: var(--rd-text);
		}
		#comentor .mentee-panel {
			background: var(--rd-surface);
			border: 1px solid var(--rd-border);
			border-radius: var(--rd-radius);
			padding: 18px;
			display: flex;
			flex-direction: column;
			gap: 14px;
		}
		#comentor .mentee-stats {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 12px;
		}
		#comentor .mentee-stat {
			display: flex;
			align-items: center;
			gap: 12px;
			background: var(--rd-surface-2);
			border: 1px solid var(--rd-border);
			border-radius: var(--rd-radius-sm);
			padding: 14px;
		}
		#comentor .mentee-stat-icon {
			width: 46px;
			height: 46px;
			border-radius: 12px;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 1.25rem;
			flex-shrink: 0;
		}
		#comentor .mentee-stat-icon.teal {
			background: var(--rd-teal-soft);
			color: var(--rd-teal);
		}
		#comentor .mentee-stat-icon.green {
			background: var(--rd-green-soft);
			color: var(--rd-green);
		}
		#comentor .mentee-stat-label {
			color: var(--rd-text-muted);
			font-size: 0.82rem;
		}
		#comentor .mentee-stat-value {
			color: var(--rd-text);
			font-weight: 700;
			font-size: 1.3rem;
			line-height: 1.1;
		}
		#comentor .mentee-ref-note {
			color: var(--rd-text-muted);
			font-size: 0.9rem;
			margin: 0;
		}
		#comentor .mentee-ref-box {
			display: flex;
			align-items: center;
			gap: 8px;
			background: var(--rd-surface-2);
			border: 1px solid var(--rd-border);
			border-radius: 999px;
			padding: 6px 6px 6px 16px;
		}
		#comentor .mentee-ref-input {
			flex: 1;
			min-width: 0;
			border: 0;
			background: transparent;
			color: var(--rd-text);
			font-size: 0.9rem;
			outline: none;
		}
		#comentor .mentee-ref-btn {
			flex-shrink: 0;
			padding: 8px 14px;
			font-size: 0.85rem;
		}
		#comentor .mentee-search {
			width: 100%;
			border: 1px solid var(--rd-border);
			background: var(--rd-surface-2);
			color: var(--rd-text);
			border-radius: 999px;
			padding: 12px 18px;
			font-size: 0.95rem;
			outline: none;
		}
		#comentor .mentee-search::placeholder {
			color: var(--rd-text-muted);
		}
		#comentor .mentee-search:focus {
			border-color: var(--rd-primary);
		}
		#comentor .mentee-toolbar {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
		}
		#comentor .mentee-chip {
			border: 1px solid var(--rd-border);
			background: transparent;
			color: var(--rd-text-muted);
			border-radius: 999px;
			padding: 7px 14px;
			font-size: 0.85rem;
			transition: background 0.15s ease, color 0.15s ease;
		}
		#comentor .mentee-chip.active {
			background: var(--rd-primary);
			border-color: var(--rd-primary);
			color: var(--rd-primary-contrast);
		}
		#comentor .mentee-source-row {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
		}
		#comentor .mentee-source-label {
			color: var(--rd-text-muted);
			font-size: 0.72rem;
			text-transform: uppercase;
			letter-spacing: 0.04em;
		}
		#comentor .mentee-chip.source.active {
			background: var(--rd-teal);
			border-color: var(--rd-teal);
			color: #04211d;
		}
		#comentor .mentee-toolbar-right {
			margin-left: auto;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		#comentor .mentee-sort {
			border: 1px solid var(--rd-border);
			background: var(--rd-surface-2);
			color: var(--rd-text);
			border-radius: 999px;
			padding: 7px 12px;
			font-size: 0.85rem;
		}
		#comentor .mentee-download {
			padding: 7px 14px;
			font-size: 0.85rem;
		}
		#comentor .mentee-total {
			color: var(--rd-text-muted);
			font-size: 0.9rem;
		}
		#comentor .mentee-total strong {
			color: var(--rd-text);
		}
		#comentor .mentee-card {
			position: relative;
			display: flex;
			flex-direction: column;
			gap: 10px;
			background: var(--rd-surface-2);
			border: 1px solid var(--rd-border);
			border-radius: var(--rd-radius-sm);
			padding: 14px 14px 14px 20px;
		}
		#comentor .mentee-flag {
			position: absolute;
			left: 0;
			top: 0;
			bottom: 0;
			width: 4px;
			border-radius: var(--rd-radius-sm) 0 0 var(--rd-radius-sm);
		}
		#comentor .mentee-flag.is-mapping {
			background: var(--rd-primary);
		}
		#comentor .mentee-flag.is-register {
			background: var(--rd-green);
		}
		#comentor .mentee-main {
			display: flex;
			gap: 12px;
			align-items: flex-start;
		}
		#comentor .mentee-avatar {
			width: 52px;
			height: 52px;
			flex-shrink: 0;
			border-radius: 50%;
			object-fit: cover;
			border: 2px solid rgba(255, 255, 255, 0.24);
			background: var(--rd-surface);
		}
		#comentor .mentee-info {
			min-width: 0;
		}
		#comentor .mentee-name {
			color: var(--rd-text);
			font-weight: 700;
			margin: 0;
		}
		#comentor .mentee-contact {
			color: var(--rd-text-muted);
			font-size: 0.85rem;
			display: flex;
			flex-wrap: wrap;
			gap: 2px 10px;
		}
		#comentor .mentee-contact a {
			color: var(--rd-teal);
			text-decoration: none;
		}
		#comentor .mentee-job {
			color: var(--rd-text-muted);
			font-size: 0.85rem;
		}
		#comentor .mentee-source {
			font-size: 0.7rem;
			color: var(--rd-text-muted);
			background: rgba(255, 255, 255, 0.06);
			border-radius: 999px;
			padding: 2px 8px;
		}
		#comentor .mentee-source.is-live {
			color: var(--rd-green);
			background: var(--rd-green-soft);
		}
		#comentor .mentee-foot {
			display: flex;
			justify-content: space-between;
			align-items: flex-end;
			gap: 10px;
			flex-wrap: wrap;
			border-top: 1px solid var(--rd-border);
			padding-top: 10px;
		}
		#comentor .mentee-dates {
			display: flex;
			gap: 18px;
		}
		#comentor .mentee-dates span {
			display: block;
			color: var(--rd-text-muted);
			font-size: 0.68rem;
			text-transform: uppercase;
			letter-spacing: 0.04em;
		}
		#comentor .mentee-dates strong {
			color: var(--rd-text);
			font-size: 0.85rem;
			font-weight: 600;
		}
		#comentor .mentee-dates strong.is-warning {
			color: #FFC107;
		}
		#comentor .mentee-dates strong.is-success {
			color: var(--rd-green);
		}
		#comentor .mentee-dates strong.has-tooltip {
			cursor: help;
		}
		/* Popover instan saat hover: thumbnail + judul live */
		#comentor .mentee-tip {
			position: relative;
			display: inline-flex;
		}
		#comentor .mentee-tip strong {
			text-transform: none;
			letter-spacing: normal;
		}
		#comentor .mentee-tip-pop {
			position: absolute;
			bottom: calc(100% + 8px);
			left: 0;
			z-index: 20;
			width: 220px;
			padding: 8px;
			display: flex;
			flex-direction: column;
			gap: 6px;
			border-radius: 10px;
			border: 1px solid var(--rd-border);
			background: #0B1626;
			box-shadow: var(--rd-shadow);
			pointer-events: none;
		}
		#comentor .mentee-tip-pop img {
			display: block;
			width: 100%;
			max-height: 120px;
			object-fit: cover;
			border-radius: 6px;
		}
		#comentor .mentee-tip-pop span {
			display: block;
			color: var(--rd-text);
			font-size: 0.75rem;
			font-weight: 500;
			line-height: 1.45;
			text-transform: none;
			letter-spacing: normal;
		}
		#comentor .mentee-metrics {
			display: flex;
			flex-direction: column;
			align-items: flex-end;
			gap: 4px;
		}
		#comentor .mentee-badges {
			display: flex;
			gap: 6px;
			flex-wrap: wrap;
			justify-content: flex-end;
		}
		#comentor .mentee-badge {
			font-size: 0.72rem;
			font-weight: 600;
			padding: 4px 10px;
			border-radius: 999px;
		}
		#comentor .mentee-badge.success {
			background: var(--rd-green-soft);
			color: var(--rd-green);
		}
		#comentor .mentee-badge.warning {
			background: var(--rd-primary-soft);
			color: var(--rd-primary-hover);
		}
		#comentor .mentee-badge.muted {
			background: rgba(255, 255, 255, 0.06);
			color: var(--rd-text-muted);
		}
		#comentor .mentee-statsline {
			color: var(--rd-text-muted);
			font-size: 0.8rem;
			display: flex;
			gap: 14px;
		}
		#comentor .mentee-statsline .bi-journal-bookmark {
			color: var(--rd-green);
		}
		#comentor .mentee-statsline .bi-broadcast {
			color: var(--rd-primary);
		}
		@media (min-width: 992px) {
			#comentor #appCapsule {
				max-width: 1100px;
			}
			#comentor .appContent {
				margin-left: 200px;
			}
		}
	</style>

	<div class="mentee-head">
		<button type="button" class="mentee-back" @click="history.back()" aria-label="Kembali">
			<i class="bi bi-arrow-left"></i>
		</button>
		<h1 class="mentee-heading"><?= $page_title ?></h1>
	</div>

	<template x-if="ui.loading === false">

		<div id="appCapsule" x-data="comentor()">
			<div class="appContent rd-dashboard" style="min-height:90vh">

				<template x-if="data?.is_mentor || data?.leader?.role_slug == 'co-mentor'">
					<div class="d-flex flex-column gap-3">

						<!-- Referral Co-Mentor -->
						<template x-if="data?.leader?.role_slug == 'co-mentor'">
							<div class="mentee-panel">
								<div class="mentee-stats">
									<div class="mentee-stat">
										<div class="mentee-stat-icon teal"><i class="bi bi-people-fill"></i></div>
										<div>
											<div class="mentee-stat-label">Total Peserta</div>
											<div class="mentee-stat-value" x-text="data?.total_member ?? 0">0</div>
										</div>
									</div>
									<div class="mentee-stat">
										<div class="mentee-stat-icon green"><i class="bi bi-person-check-fill"></i></div>
										<div>
											<div class="mentee-stat-label">Total Peserta Tuntas</div>
											<div class="mentee-stat-value" x-text="data?.total_graduated ?? 0">0</div>
										</div>
									</div>
								</div>
								<p class="mentee-ref-note">Kode Referral kamu</p>
								<div class="mentee-ref-box">
									<input
										type="text"
										class="mentee-ref-input"
										:value="`https://ruangai.id/cmref/${data?.leader?.referral_code_comentor}`"
										readonly>
									<button
										type="button"
										class="rd-btn rd-btn-primary mentee-ref-btn"
										@click="copyToClipboard(data?.leader?.referral_code_comentor)">
										<i class="bi bi-clipboard"></i> Copy Link
									</button>
								</div>
							</div>
						</template>

						<!-- Daftar Mentee -->
						<div class="mentee-panel">
							<h2 class="rd-section-title mb-0">Daftar Mentee</h2>

							<input
								type="search"
								class="mentee-search"
								placeholder="Cari nama, email, atau WhatsApp..."
								x-model="search">

							<div class="mentee-toolbar">
								<button type="button" class="mentee-chip" :class="filterType === 'all' ? 'active' : ''" @click="filterType = 'all'">
									<i class="bi bi-people-fill"></i> Semua
								</button>
								<template x-if="!data?.is_mentor">
									<div class="d-flex flex-wrap gap-2">
										<button type="button" class="mentee-chip" :class="filterType === 'followup' ? 'active' : ''" @click="filterType = 'followup'">
											Followup
										</button>
										<button type="button" class="mentee-chip" :class="filterType === 'referral' ? 'active' : ''" @click="filterType = 'referral'">
											Referral
										</button>
									</div>
								</template>

								<div class="mentee-toolbar-right">
									<select id="sort" class="mentee-sort" x-model="sortOrder" @change="sortMembers">
										<option value="desc">Terbaru</option>
										<option value="asc">Terlama</option>
									</select>
									<button type="button" class="rd-btn rd-btn-outline mentee-download" @click="downloadCSV">
										<i class="bi bi-download"></i> Unduh
									</button>
								</div>
							</div>

							<div class="mentee-source-row" x-show="sourceOptions.length">
								<span class="mentee-source-label">Source</span>
								<button type="button" class="mentee-chip source" :class="sourceFilter === 'all' ? 'active' : ''" @click="sourceFilter = 'all'">
									Semua
								</button>
								<template x-for="src in sourceOptions" :key="src">
									<button type="button" class="mentee-chip source" :class="sourceFilter === src ? 'active' : ''" @click="sourceFilter = src" x-text="src"></button>
								</template>
							</div>

							<div class="mentee-total">
								Total: <strong x-text="filteredMembers.length">0</strong> Peserta
							</div>

							<template x-for="(member, index) in filteredMembers" :key="index">
								<div class="mentee-card">
									<span class="mentee-flag" :class="member.from == 'mapping' ? 'is-mapping' : 'is-register'"></span>

									<div class="mentee-main">
										<img class="mentee-avatar"
											:src="member.avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(member.fullname)}&background=1A2840&color=FFF`"
											:alt="member.fullname" loading="lazy">
										<div class="mentee-info">
										<h3 class="mentee-name" x-text="member.fullname"></h3>
										<div class="mentee-contact">
											<span x-text="member.email"></span>
											<a :href="`https://wa.me/${member.whatsapp}`" target="_blank" x-text="member.whatsapp"></a>
										</div>
										<div class="d-flex align-items-center flex-wrap gap-2">
											<div class="mentee-job" x-show="member.occupation || !data?.is_mentor" x-text="member.occupation || '-'"></div>
											<span class="mentee-source" x-show="member.source_label && member.source_label !== 'Daftar Live'" x-text="'Source: ' + member.source_label"></span>
										</div>
										</div>
									</div>

									<div class="mentee-foot">
										<div class="mentee-dates">
											<div>
												<span x-text="data?.is_mentor ? 'Daftar Akun' : 'Bergabung'"></span>
												<strong class="text-nowrap" x-text="member.tanggal_daftar ? new Date(member.tanggal_daftar).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'}) : '-'"></strong>
											</div>
											<div x-show="data?.is_mentor">
												<span>Daftar Live</span>
												<span class="mentee-tip"
													x-data="{ open: false }"
													@mouseenter="open = true" @mouseleave="open = false"
													@focusin="open = true" @focusout="open = false">
													<strong :class="member.tanggal_live ? 'is-success has-tooltip' : 'is-warning'"
														tabindex="0"
														x-text="member.tanggal_live
															? new Date(member.tanggal_live).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'})
															: 'Peserta belum daftar live'"></strong>
													<div class="mentee-tip-pop" x-cloak x-show="open && member.live_meetings">
														<template x-if="member.live_thumb">
															<img :src="member.live_thumb" :alt="member.live_meetings" loading="lazy">
														</template>
														<span x-text="member.live_meetings"></span>
													</div>
												</span>
											</div>
											<div x-show="!data?.is_mentor">
												<span>Lulus</span>
												<strong class="text-nowrap" x-text="member.tanggal_klaim_sertifikat ? new Date(member.tanggal_klaim_sertifikat).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'}) : '-'"></strong>
											</div>
										</div>

										<div class="mentee-metrics" x-show="!data?.is_mentor">
											<div class="mentee-badges">
												<template x-if="member.graduate == 1">
													<span class="mentee-badge success">Tuntas</span>
												</template>
												<template x-if="member.progress == 100 && member.total_live_session >= 1 && member.graduate != 1">
													<span class="mentee-badge muted">Belum Klaim Sertifikat</span>
												</template>
												<template x-if="member.progress == 100 && member.total_live_session == 0 && member.graduate != 1">
													<span class="mentee-badge warning">Belum Live</span>
												</template>
												<template x-if="member.progress != 100 && member.total_live_session >= 1 && member.graduate != 1">
													<span class="mentee-badge warning">Belum Course</span>
												</template>
												<template x-if="member.progress < 100 && member.total_live_session == 0 && member.graduate != 1">
													<span class="mentee-badge muted">Masih Belajar</span>
												</template>
											</div>
											<div class="mentee-statsline">
												<span><i class="bi bi-journal-bookmark"></i> <span x-text="member.progress + '%'"></span></span>
												<span><i class="bi bi-broadcast"></i> <span x-text="member.total_live_session + 'x'"></span></span>
											</div>
										</div>
									</div>
								</div>
							</template>
						</div>

					</div>
				</template>

			</div>
		</div>

	</template>

	<!-- Show loading state -->
	<div x-show="ui.loading === true">
		<div class="appContent py-4" style="min-height:90vh">
			<div class="d-flex justify-content-center align-items-center" style="height: 80vh;">
				<div class="spinner-border" style="color: var(--rd-primary);" role="status">
					<span class="visually-hidden">Loading...</span>
				</div>
			</div>
		</div>
	</div>

	<?= $this->include('_bottommenu') ?>
	<?= $this->include('comentor/script') ?>
</div>
