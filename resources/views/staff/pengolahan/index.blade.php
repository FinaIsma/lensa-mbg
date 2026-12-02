@extends('layouts.staff')

@section('title', 'Pengolahan Produksi - Staff SPPG')

@section('content')
<div class="space-y-6 pb-12">
    {{-- Header Section --}}
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
        <div class="page-title-section" style="margin-bottom: 0;">
            <h1 class="page-title">Pengolahan Produksi</h1>
            <p class="page-subtitle">Pantau dan catat setiap tahapan kerja pemasakan, pengemasan, dan persiapan bahan secara berurutan atau paralel.</p>
        </div>
        <button type="button" onclick="openAddStepModal()" class="btn-primary" style="padding: 10px 20px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tambah Tahap Kerja</span>
        </button>
    </div>

    {{-- 4 Stat Cards Grid --}}
    <div class="stat-cards-grid">
        {{-- Card 1: Siap Diolah (Confirmed) --}}
        <div class="stat-card">
            <div class="stat-icon-wrapper icon-yellow">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 14 14"></polyline>
                </svg>
            </div>
            <div class="stat-content">
                <span class="stat-label">Siap Diolah</span>
                <span class="stat-value">{{ number_format($stats['siap_diolah'], 0, ',', '.') }}</span>
                <span class="stat-subtext">Batch terkonfirmasi baru</span>
            </div>
        </div>

        {{-- Card 2: Sedang Diproses (Processing) --}}
        <div class="stat-card">
            <div class="stat-icon-wrapper icon-blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 2l4 4-10 10-4-4L18 2z"></path>
                    <path d="M14.5 5.5l4 4"></path>
                    <path d="M3 21l3-3"></path>
                    <path d="M6 18l-3 3"></path>
                    <line x1="8" y1="16" x2="4" y2="20"></line>
                </svg>
            </div>
            <div class="stat-content">
                <span class="stat-label">Sedang Diproses</span>
                <span class="stat-value">{{ number_format($stats['sedang_diproses'], 0, ',', '.') }}</span>
                <span class="stat-subtext">Tahapan sedang berjalan</span>
            </div>
        </div>

        {{-- Card 3: Tahap Selesai Hari Ini --}}
        <div class="stat-card">
            <div class="stat-icon-wrapper icon-green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <div class="stat-content">
                <span class="stat-label">Tahap Selesai Hari Ini</span>
                <span class="stat-value">{{ number_format($stats['tahap_selesai_hari_ini'], 0, ',', '.') }}</span>
                <span class="stat-subtext">Aktivitas dapur terlaksana</span>
            </div>
        </div>

        {{-- Card 4: Total Batch Aktif --}}
        <div class="stat-card">
            <div class="stat-icon-wrapper icon-purple">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                </svg>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total Batch Aktif</span>
                <span class="stat-value">{{ number_format($stats['total_aktif'], 0, ',', '.') }}</span>
                <span class="stat-subtext">Antrean produksi hari ini</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="table-card" style="padding: 16px 20px; margin-bottom: 24px;">
        <form method="GET" action="{{ route('staff.pengolahan.index') }}" style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: flex-end; gap: 12px; flex-wrap: wrap;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #64748B; margin-bottom: 6px;">Tanggal Produksi</label>
                    <input type="date" name="date" value="{{ $dateFilter }}" onchange="this.form.submit()" class="pengolahan-filter-date">
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #64748B; margin-bottom: 6px;">Status Pengolahan</label>
                    <div class="pengolahan-select-wrap">
                        <select name="status" onchange="this.form.submit()" class="pengolahan-filter-select is-status">
                            <option value="aktif" {{ ($statusFilter ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Sedang Berjalan / Siap Diolah</option>
                            <option value="selesai" {{ ($statusFilter ?? '') === 'selesai' ? 'selected' : '' }}>Sudah Selesai Diolah</option>
                            <option value="semua" {{ ($statusFilter ?? '') === 'semua' ? 'selected' : '' }}>Semua Batch</option>
                        </select>
                        <svg class="pengolahan-select-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #64748B; margin-bottom: 6px;">Pilih Batch</label>
                    <div class="pengolahan-select-wrap">
                        <select name="batch_id" onchange="this.form.submit()" class="pengolahan-filter-select is-batch">
                            <option value="">Semua Batch</option>
                            @php
                                $optAktif = $allBatchFilterOptions->whereIn('status', ['confirmed', 'processing']);
                                $optSelesai = $allBatchFilterOptions->whereIn('status', ['ready', 'distributed', 'completed']);
                            @endphp
                            @if ($optAktif->isNotEmpty())
                                <optgroup label="Sedang Berjalan / Siap Diolah">
                                    @foreach ($optAktif as $bOpt)
                                        <option value="{{ $bOpt->id }}" {{ $batchIdFilter == $bOpt->id ? 'selected' : '' }}>
                                            {{ $bOpt->batch_code }} - {{ $bOpt->menu?->nama }} ({{ $bOpt->status_label }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($optSelesai->isNotEmpty())
                                <optgroup label="Sudah Selesai Diolah">
                                    @foreach ($optSelesai as $bOpt)
                                        <option value="{{ $bOpt->id }}" {{ $batchIdFilter == $bOpt->id ? 'selected' : '' }}>
                                            {{ $bOpt->batch_code }} - {{ $bOpt->menu?->nama }} ({{ $bOpt->status_label }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        <svg class="pengolahan-select-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                @if ($dateFilter || $batchIdFilter || ($statusFilter ?? 'aktif') !== 'aktif')
                    <div style="display: flex; align-items: flex-end;">
                        <a href="{{ route('staff.pengolahan.index') }}" class="btn-reset-filter" style="height: 42px; padding: 0 14px; font-size: 13px; border-radius: 10px;" title="Reset filter">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            <span>Reset</span>
                        </a>
                    </div>
                @endif
            </div>

            <div style="font-size: 12.5px; color: #64748B; padding-bottom: 8px;">
                Menampilkan <strong>{{ $batches->count() }}</strong> batch pengolahan
            </div>
        </form>
    </div>

    {{-- Daftar Kartu Batch Pengolahan --}}
    @forelse ($batches as $batch)
        @php
            $steps = $batch->processingSteps;
            $allDone = $steps->isNotEmpty() && $steps->every(fn ($s) => $s->status === 'done');
            $hasInProgress = $steps->contains(fn ($s) => $s->status === 'in_progress');
            $essential = $batch->essential_steps_status;
            $isFinishedProcessing = in_array($batch->status, ['ready', 'distributed', 'completed'], true);
            $isExpanded = (string) $batchIdFilter === (string) $batch->id;
            $completedEssentialCount = collect(['persiapan', 'pemasakan', 'pengemasan'])
                ->filter(fn (string $key) => $essential[$key]['is_complete'])
                ->count();
            $totalStepsCount = $steps->count();
            $progressPillClass = $isFinishedProcessing || $completedEssentialCount === 3
                ? 'is-done'
                : ($totalStepsCount > 0 ? 'is-progress' : 'is-pending');
            $progressLabel = $isFinishedProcessing
                ? 'Proses Selesai'
                : ($completedEssentialCount . '/3 Tahap Wajib' . ($totalStepsCount > 0 ? ' • ' . $totalStepsCount . ' Tahap' : ''));
        @endphp
        <div class="batch-processing-card {{ $isExpanded ? 'is-expanded' : '' }}" id="batch_card_{{ $batch->id }}">
            {{-- Ringkasan Kartu Panjang Batch (Klik untuk lihat rincian proses) --}}
            <div class="batch-card-summary"
                 role="button"
                 tabindex="0"
                 aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                 aria-controls="batch_details_{{ $batch->id }}"
                 onclick="toggleBatchProcessCard({{ $batch->id }})"
                 onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleBatchProcessCard({{ $batch->id }}); }">
                <div class="batch-card-summary-main">
                    <div class="batch-card-title-row">
                        <a href="{{ route('staff.batches.show', $batch->id) }}"
                           class="batch-card-code"
                           onclick="event.stopPropagation()">
                            {{ $batch->batch_code }}
                        </a>
                        <span class="badge-status {{ $batch->status_badge_class }}">
                            <span class="status-dot"></span>
                            <span>{{ $batch->status_label }}</span>
                        </span>
                        <span class="chip-kategori">{{ $batch->menu?->kategori_label }}</span>
                        <span class="chip-porsi {{ $batch->recipe?->ukuran_porsi === 'besar' ? 'chip-porsi-besar' : 'chip-porsi-kecil' }}">
                            Porsi {{ ucfirst($batch->recipe?->ukuran_porsi) }}
                        </span>
                    </div>
                    <div class="batch-card-meta-row">
                        <span>Menu: <strong>{{ $batch->menu?->nama }}</strong></span>
                        <span>•</span>
                        <span>Target: <strong>{{ number_format($batch->target_porsi, 0, ',', '.') }} porsi</strong></span>
                        <span>•</span>
                        <span>Tanggal: <strong>{{ $batch->production_date ? $batch->production_date->format('d M Y') : '-' }}</strong></span>
                    </div>
                </div>

                {{-- Status Ringkas & Action Tombol Header Kartu --}}
                <div class="batch-card-summary-right">
                    <span class="batch-card-progress-pill {{ $progressPillClass }}">
                        {{ $progressLabel }}
                    </span>

                    @if (! $isFinishedProcessing)
                        <button type="button"
                                onclick="event.stopPropagation(); openAddStepModal({{ $batch->id }}, '{{ e(addslashes($batch->batch_code)) }}', '{{ e(addslashes($batch->menu?->nama ?? '')) }}', '{{ e(addslashes($batch->menu?->kategori ?? '')) }}')"
                                class="btn-secondary"
                                style="font-size: 13px; font-weight: 600; padding: 7px 14px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Tahap</span>
                        </button>
                    @else
                        <a href="{{ route('staff.hasil.index', ['q' => $batch->batch_code]) }}"
                           class="btn-secondary"
                           onclick="event.stopPropagation()"
                           style="font-size: 12.5px; font-weight: 600; padding: 7px 14px;">
                            <span>Lihat Hasil Produksi</span>
                        </a>
                    @endif

                    <a href="{{ route('staff.batches.show', $batch->id) }}"
                       class="btn-action-icon"
                       title="Lihat Detail Batch"
                       onclick="event.stopPropagation()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </a>

                    <span class="batch-card-chevron" aria-hidden="true" title="Rincian Proses">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </div>
            </div>

            {{-- Rincian Proses Pengolahan (Expandable) --}}
            <div class="batch-card-details" id="batch_details_{{ $batch->id }}">
                {{-- 3 Tahap Penting / Minimal Wajib Diisi (Persiapan Bahan, Pemasakan/Pengolahan, Pengemasan) --}}
                <div style="margin-top: 0; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 14px 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                    <div style="font-size: 12.5px; font-weight: 700; color: #071E49; display: flex; align-items: center; gap: 6px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2.2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                        <span>3 Tahap Wajib Pengolahan MBG (Wajib Ada Foto Dokumentasi)</span>
                    </div>
                    <span style="font-size: 11.5px; font-weight: 600; color: {{ $essential['all_complete'] ? '#16A34A' : '#D97706' }}; background: {{ $essential['all_complete'] ? '#DCFCE7' : '#FEF3C7' }}; padding: 3px 10px; border-radius: 9999px;">
                        {{ $essential['all_complete'] ? 'Lengkap 3/3 Tahap' : 'Belum Lengkap' }}
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 10px;">
                    @foreach (['persiapan' => 'Persiapan Bahan', 'pemasakan' => 'Pemasakan / Pengolahan', 'pengemasan' => 'Pengemasan'] as $key => $title)
                        @php $st = $essential[$key]; @endphp
                        <div style="background: #FFFFFF; border: 1.5px solid {{ $st['is_complete'] ? '#86EFAC' : ($st['exists'] ? '#FDE68A' : '#E2E8F0') }}; border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                    <span style="font-size: 13px; font-weight: 700; color: #071E49;">{{ $title }}</span>
                                    @if ($st['is_complete'])
                                        <span style="font-size: 10.5px; font-weight: 700; color: #166534; background: #DCFCE7; padding: 2px 7px; border-radius: 4px;">Beres</span>
                                    @elseif ($st['exists'] && $st['is_done'])
                                        <span style="font-size: 10.5px; font-weight: 700; color: #9A3412; background: #FFEDD5; padding: 2px 7px; border-radius: 4px;">Perlu Foto</span>
                                    @elseif ($st['exists'])
                                        <span style="font-size: 10.5px; font-weight: 700; color: #B45309; background: #FEF3C7; padding: 2px 7px; border-radius: 4px;">Berjalan</span>
                                    @else
                                        <span style="font-size: 10.5px; font-weight: 600; color: #64748B; background: #F1F5F9; padding: 2px 7px; border-radius: 4px;">Belum Diisi</span>
                                    @endif
                                </div>
                                <div style="font-size: 11.5px; color: #64748B; margin-top: 4px; display: flex; align-items: center; gap: 6px;">
                                    @if ($st['has_photo'])
                                        <span style="color: #16A34A; font-weight: 600;">{{ $st['photo_count'] }} foto bukti</span>
                                    @else
                                        <span style="color: #DC2626; font-weight: 600;">Wajib ada foto</span>
                                    @endif
                                </div>
                            </div>

                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                @if ($isFinishedProcessing)
                                    <div style="font-size: 11px; color: #16A34A; font-weight: 600;">
                                        {{ $st['step']?->duration_human ? 'Selesai (' . $st['step']->duration_human . ')' : 'Tercatat Selesai' }}
                                    </div>
                                @elseif (! $st['exists'])
                                    <button type="button" 
                                            onclick="openAddStepModal({{ $batch->id }}, '{{ e(addslashes($batch->batch_code)) }}', '{{ e(addslashes($batch->menu?->nama ?? '')) }}', '{{ e(addslashes($batch->menu?->kategori ?? '')) }}', '{{ e(addslashes($st['default_name'])) }}')" 
                                            class="btn-primary" 
                                            style="font-size: 11px; padding: 4px 10px; width: 100%; justify-content: center;">
                                        + Mulai {{ $st['label'] }}
                                    </button>
                                @elseif (! $st['is_done'])
                                    <button type="button" 
                                            onclick="openCompleteStepModal({{ $st['step']->id }}, '{{ e(addslashes($st['step']->step_name)) }}', '{{ $st['step']->started_at->format('Y-m-d\TH:i') }}', {{ $st['has_photo'] ? 'true' : 'false' }})" 
                                            class="btn-success" 
                                            style="font-size: 11px; padding: 4px 10px; width: 100%; justify-content: center;">
                                        Selesaikan Tahap Ini
                                    </button>
                                @elseif (! $st['has_photo'])
                                    <button type="button" 
                                            onclick="openUploadEvidenceModal({{ $st['step']->id }}, '{{ e(addslashes($st['step']->step_name)) }}')" 
                                            class="btn-secondary" 
                                            style="font-size: 11px; padding: 4px 10px; width: 100%; justify-content: center; display: inline-flex; align-items: center; gap: 5px; color: #DC2626; border-color: #FCA5A5;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                        <span>Unggah Foto (Wajib)</span>
                                    </button>
                                @else
                                    <div style="font-size: 11px; color: #16A34A; font-weight: 600;">
                                        Selesai ({{ $st['step']->duration_human ?? 'Tercatat' }})
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Linimasa Vertikal Tahap --}}
            @if ($steps->isEmpty())
                <div style="text-align: center; padding: 18px 16px; background: #F8FAFC; border-radius: 8px; margin-top: 14px; border: 1px dashed #CBD5E1;">
                    <div style="color: #64748B; font-size: 12px; font-weight: 500;">Belum ada tahap yang dicatat untuk batch ini.</div>
                    @if (! $isFinishedProcessing)
                        <div style="font-size: 11px; color: #94A3B8; margin-top: 2px;">Klik tombol "Tambah Tahap" di atas untuk memulai pencatatan alur pengolahan.</div>
                        <button type="button" 
                                onclick="openAddStepModal({{ $batch->id }}, '{{ e(addslashes($batch->batch_code)) }}', '{{ e(addslashes($batch->menu?->nama ?? '')) }}', '{{ e(addslashes($batch->menu?->kategori ?? '')) }}')" 
                                class="btn-primary" 
                                style="font-size: 11.5px; padding: 5px 12px; margin-top: 10px;">
                            Mulai Tahap Pertama
                        </button>
                    @endif
                </div>
            @else
                <div class="timeline-vertical" style="margin-top: 20px;">
                    @foreach ($steps as $step)
                        <div class="timeline-step-item">
                            <div class="timeline-step-node {{ $step->status }}">
                                @if ($step->status === 'done')
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                @endif
                            </div>
                            <div class="timeline-step-body">
                                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="font-weight: 700; font-size: 14.5px; color: #071E49;">{{ $step->step_name }}</span>
                                        <span class="badge-status {{ $step->status_badge_class }}">
                                            <span class="status-dot"></span>
                                            <span>{{ $step->status_label }}</span>
                                        </span>
                                    </div>

                                    @if ($step->status === 'in_progress' && ! $isFinishedProcessing)
                                        <button type="button" 
                                                onclick="openCompleteStepModal({{ $step->id }}, '{{ e(addslashes($step->step_name)) }}', '{{ $step->started_at->format('Y-m-d\TH:i') }}', {{ $step->evidences->isNotEmpty() ? 'true' : 'false' }})" 
                                                class="btn-success" 
                                                style="font-size: 12px; padding: 5px 12px;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <span>Selesaikan Tahap</span>
                                        </button>
                                    @endif
                                </div>

                                <div style="font-size: 12px; color: #64748B; margin-top: 6px;">
                                    Mulai: <strong>{{ $step->started_at ? $step->started_at->format('d/m/Y H:i') : '-' }}</strong>
                                    @if ($step->ended_at)
                                        • Selesai: <strong>{{ $step->ended_at->format('d/m/Y H:i') }}</strong>
                                        • Durasi: <strong style="color: #16A34A;">{{ $step->duration_human }}</strong>
                                    @else
                                        • <span style="color: #D97706; font-weight: 600;">(Sedang berlangsung...)</span>
                                    @endif
                                    • Petugas: <em>{{ $step->recorder?->nama ?? 'Staff' }}</em>
                                </div>

                                @if ($step->note)
                                    <div style="font-size: 12.5px; color: #334155; margin-top: 8px; background: #FFFFFF; padding: 8px 12px; border-radius: 6px; border: 1px solid #E2E8F0; white-space: pre-line;">
                                        {{ $step->note }}
                                    </div>
                                @endif

                                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-top: 10px;">
                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                        @foreach ($step->evidences as $ev)
                                            <div onclick="previewEvidence('{{ $ev->url }}', '{{ addslashes($step->step_name) }}')" 
                                                 style="cursor: pointer; border-radius: 6px; overflow: hidden; border: 1px solid #CBD5E1; width: 60px; height: 46px;" 
                                                 title="Klik untuk memperbesar bukti">
                                                <img src="{{ $ev->url }}" alt="Bukti" style="width: 100%; height: 100%; object-fit: cover;">
                                            </div>
                                        @endforeach
                                    </div>
                                    @if (! $isFinishedProcessing)
                                        <button type="button" 
                                                onclick="openUploadEvidenceModal({{ $step->id }}, '{{ e(addslashes($step->step_name)) }}')" 
                                                class="btn-secondary" 
                                                style="font-size: 11.5px; padding: 4px 10px; display: inline-flex; align-items: center; gap: 5px;" 
                                                title="Unggah foto dokumentasi tambahan untuk tahap ini">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                            <span>Foto Dokumentasi</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Banner Selesaikan Proses / Status Selesai --}}
            @if ($isFinishedProcessing)
                <div style="margin-top: 20px; background: #F0FDF4; border: 1.5px solid #86EFAC; border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 15px; color: #166534;">Proses Pengolahan Telah Selesai ({{ $batch->status_label }})</div>
                            <div style="font-size: 12.5px; color: #15803D;">
                                Seluruh tahapan pengolahan batch <strong>{{ $batch->batch_code }}</strong> sudah tuntas
                                @if ($batch->actual_porsi !== null)
                                    dengan hasil tercatat <strong>{{ number_format($batch->actual_porsi, 0, ',', '.') }} porsi</strong>.
                                @else
                                    dan dilanjutkan ke tahap berikutnya.
                                @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('staff.hasil.index', ['q' => $batch->batch_code]) }}" class="btn-success" style="padding: 9px 18px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; border-radius: 8px;">
                        <span>Lihat Hasil &amp; Uji Fisik</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                </div>
            @elseif ($essential['all_complete'] && ! $hasInProgress)
                <div style="margin-top: 20px; background: #F0FDF4; border: 1.5px solid #86EFAC; border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 15px; color: #166534;">3 Tahapan Penting Selesai &amp; Foto Lengkap</div>
                            <div style="font-size: 12.5px; color: #15803D;">Persiapan Bahan, Pemasakan/Pengolahan, dan Pengemasan telah lengkap dengan foto dokumentasi. Tekan tombol di samping untuk menyelesaikan proses.</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('staff.pengolahan.batch.complete', $batch->id) }}">
                        @csrf
                        <button type="submit" class="btn-success" style="padding: 9px 20px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; border-radius: 8px; box-shadow: 0 2px 4px rgba(22, 163, 74, 0.25);">
                            <span>Selesaikan Proses &amp; Catat Hasil</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </button>
                    </form>
                </div>
            @elseif ($essential['all_complete'] && $hasInProgress)
                @php
                    $unfinishedNames = $steps->where('status', '!=', 'done')->pluck('step_name')->implode(', ');
                @endphp
                <div style="margin-top: 20px; background: #FFFBEB; border: 1.5px solid #FDE68A; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 13.5px; color: #92400E;">Masih Ada Tahap Lain yang Sedang Berjalan</div>
                            <div style="font-size: 12px; color: #B45309;">
                                3 tahap wajib sudah lengkap, namun tahap <strong>{{ $unfinishedNames }}</strong> pada linimasa masih berstatus Sedang Berjalan. Selesaikan tahap tersebut terlebih dahulu sebelum melanjutkan ke pencatatan hasil.
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="showStyledAlert('Masih Ada Tahap Berjalan', @js('Selesaikan tahap ' . $unfinishedNames . ' pada linimasa sebelum menyelesaikan proses pengolahan.'))" class="btn-secondary" style="font-size: 12px; padding: 7px 14px; opacity: 0.85;">
                        <span>Selesaikan Proses</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    </button>
                </div>
            @else
                <div style="margin-top: 20px; background: #FFFBEB; border: 1.5px solid #FDE68A; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 13.5px; color: #92400E;">Tahapan Penting Belum Lengkap untuk Selesaikan Proses</div>
                            <div style="font-size: 12px; color: #B45309;">
                                Wajib mengisi &amp; menyelesaikan 3 tahap: 
                                <strong>Persiapan Bahan</strong> ({{ $essential['persiapan']['is_complete'] ? 'lengkap' : ($essential['persiapan']['exists'] ? 'belum lengkap' : 'belum diisi') }}), 
                                <strong>Pemasakan/Pengolahan</strong> ({{ $essential['pemasakan']['is_complete'] ? 'lengkap' : ($essential['pemasakan']['exists'] ? 'belum lengkap' : 'belum diisi') }}), 
                                dan <strong>Pengemasan</strong> ({{ $essential['pengemasan']['is_complete'] ? 'lengkap' : ($essential['pengemasan']['exists'] ? 'belum lengkap' : 'belum diisi') }}), beserta foto dokumentasi.
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="showStyledAlert('Tahapan Belum Lengkap', 'Lengkapi ketiga tahap wajib (Persiapan Bahan, Pemasakan/Pengolahan, Pengemasan) beserta foto dokumentasi sebelum menyelesaikan proses pengolahan.')" class="btn-secondary" style="font-size: 12px; padding: 7px 14px; opacity: 0.85;">
                        <span>Selesaikan Proses</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    </button>
                </div>
            @endif
            </div>
        </div>
    @empty
        {{-- Keadaan Kosong (Empty State) --}}
        <div class="table-card" style="text-align: center; padding: 36px 16px; color: #64748B;">
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #F1F5F9; display: flex; align-items: center; justify-content: center; color: #94A3B8;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 14 14"></polyline>
                    </svg>
                </div>
                <div style="font-weight: 700; font-size: 14px; color: #071E49;">
                    {{ ($statusFilter ?? 'aktif') === 'selesai' ? 'Belum Ada Batch yang Selesai Diolah' : 'Belum Ada Batch yang Dikonfirmasi' }}
                </div>
                <p style="font-size: 12px; color: #64748B; margin: 0; max-width: 420px; line-height: 1.45;">
                    @if (($statusFilter ?? 'aktif') === 'selesai')
                        Batch yang sudah menyelesaikan tahap pengolahan dan dicatat hasilnya akan tampil di sini.
                    @else
                        Laman pengolahan menampilkan batch yang telah dikonfirmasi dan siap diolah di dapur. Silakan konfirmasi batch di laman Batch Produksi.
                    @endif
                </p>
                <a href="{{ route('staff.batches.index') }}" class="btn-primary" style="margin-top: 6px; font-size: 12px; padding: 7px 16px;">
                    Menuju Laman Batch Produksi
                </a>
            </div>
        </div>
    @endforelse
</div>

{{-- Modal Tambah Tahap --}}
<div id="modalAddStep" class="modal-backdrop-custom">
    <div class="modal-content-custom">
        <div class="modal-header-custom">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #071E49;">Tambah Tahap Pengolahan</h3>
                <p style="margin: 2px 0 0; font-size: 12px; color: #64748B;" id="addStepSubtitle">Batch</p>
            </div>
            <button type="button" onclick="closeAddStepModal()" style="border: none; background: transparent; cursor: pointer; color: #64748B;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <form id="formAddStep" method="POST" action="{{ route('staff.pengolahan.step.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="production_batch_id" id="addStepBatchId">

            <div class="modal-body-custom">
                {{-- Dropdown Batch (jika dibuka dari header utama) --}}
                <div id="batchSelectContainer" style="margin-bottom: 16px; display: none;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Pilih Batch Produksi <span style="color: #DC2626;">*</span>
                    </label>
                    <select id="modalBatchSelector" onchange="onModalBatchChange(this)" class="form-select" style="height: 42px; font-size: 13.5px; border-radius: 8px; border: 1px solid #CBD5E1; width: 100%; padding: 0 12px;">
                        <option value="">-- Pilih Batch --</option>
                        @foreach ($activeBatchOptions as $b)
                            <option value="{{ $b->id }}" data-code="{{ $b->batch_code }}" data-menu="{{ $b->menu?->nama }}" data-kategori="{{ $b->menu?->kategori }}">
                                {{ $b->batch_code }} - {{ $b->menu?->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Saran Tahap Sesuai Kategori --}}
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Nama Tahap Kerja <span style="color: #DC2626;">*</span>
                    </label>
                    <div style="margin-bottom: 8px;">
                        <span style="font-size: 11.5px; color: #64748B; display: block; margin-bottom: 4px;">Saran tahap (klik untuk memilih):</span>
                        <div id="stepSuggestionsPills" style="display: flex; flex-wrap: wrap; gap: 6px;">
                            {{-- Diisi secara dinamis via JS --}}
                        </div>
                    </div>
                    <input type="text" name="step_name" id="stepNameInput" required class="form-input" placeholder="Ketik nama tahap atau klik saran di atas..." style="height: 42px; font-size: 13.5px; border-radius: 8px; border: 1px solid #CBD5E1; width: 100%; padding: 0 12px;">
                </div>

                {{-- Waktu Mulai --}}
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Waktu Mulai <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="datetime-local" name="started_at" id="startedAtInput" required class="form-input" style="height: 42px; font-size: 13.5px; border-radius: 8px; border: 1px solid #CBD5E1; width: 100%; padding: 0 12px;">
                </div>

                {{-- Catatan (Opsional) --}}
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Catatan Pengerjaan (Opsional)
                    </label>
                    <textarea name="note" rows="2" class="form-input" placeholder="Contoh: Suhu air 100°C, menggunakan kuali no. 2..." style="width: 100%; font-size: 13px; padding: 10px; border-radius: 8px; border: 1px solid #CBD5E1;"></textarea>
                </div>

                {{-- Upload Bukti Foto (Wajib, Multiple) --}}
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Foto Bukti Aktivitas <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="file" name="evidence_files[]" multiple required accept="image/*" id="addStepFileInput" onchange="handlePengolahanFileSelect(this, 'addStepPreviewBox', 'addStepPreviewGrid', 'addStepPlaceholder', 'addStepCountLabel')" style="display: none;">
                    <div id="addStepDropzone" class="pengolahan-upload-dropzone" onclick="document.getElementById('addStepFileInput').click()">
                        <div id="addStepPlaceholder" class="pengolahan-upload-placeholder">
                            <div class="pengolahan-upload-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </div>
                            <div>
                                <span style="font-size: 13px; font-weight: 600; color: #042A70;">Pilih atau seret foto aktivitas</span>
                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">Format JPG, PNG, WEBP · Maks. 10MB per foto</div>
                            </div>
                        </div>
                        <div id="addStepPreviewBox" class="pengolahan-preview-box">
                            <div id="addStepPreviewGrid" class="pengolahan-preview-grid"></div>
                            <div class="pengolahan-preview-meta">
                                <span id="addStepCountLabel" class="pengolahan-preview-count"></span>
                                <button type="button" class="pengolahan-preview-add" onclick="event.stopPropagation(); triggerAddMorePengolahanFiles('addStepFileInput');">
                                    + Tambah Foto
                                </button>
                                <button type="button" class="pengolahan-preview-clear" onclick="event.stopPropagation(); clearPengolahanFiles('addStepFileInput', 'addStepPreviewBox', 'addStepPreviewGrid', 'addStepPlaceholder');">
                                    &times; Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer-custom">
                <button type="button" onclick="closeAddStepModal()" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Mulai Tahap Ini</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Selesaikan Tahap --}}
<div id="modalCompleteStep" class="modal-backdrop-custom">
    <div class="modal-content-custom">
        <div class="modal-header-custom">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #071E49;">Selesaikan Tahap Kerja</h3>
                <p style="margin: 2px 0 0; font-size: 12px; color: #64748B;" id="completeStepSubtitle">Nama Tahap</p>
            </div>
            <button type="button" onclick="closeCompleteStepModal()" style="border: none; background: transparent; cursor: pointer; color: #64748B;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <form id="formCompleteStep" method="POST" action="" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="modal-body-custom">
                {{-- Waktu Selesai --}}
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Waktu Selesai <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="datetime-local" name="ended_at" id="endedAtInput" required class="form-input" style="height: 42px; font-size: 13.5px; border-radius: 8px; border: 1px solid #CBD5E1; width: 100%; padding: 0 12px;">
                    <small id="minStartedNote" style="color: #64748B; font-size: 11.5px; margin-top: 3px; display: block;"></small>
                </div>

                {{-- Catatan Tambahan --}}
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Catatan Hasil / Selesai (Opsional)
                    </label>
                    <textarea name="note" rows="2" class="form-input" placeholder="Contoh: Tahap selesai tepat waktu, tingkat kematangan pas..." style="width: 100%; font-size: 13px; padding: 10px; border-radius: 8px; border: 1px solid #CBD5E1;"></textarea>
                </div>

                {{-- Upload Bukti Selesai (Wajib jika belum ada foto pada tahap ini) --}}
                <div>
                    <label id="completeStepPhotoLabel" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Foto Bukti Selesai <span id="completeStepPhotoRequired" style="color: #DC2626;">*</span>
                    </label>
                    <input type="file" name="evidence_files[]" multiple accept="image/*" id="completeStepFileInput" onchange="handlePengolahanFileSelect(this, 'completeStepPreviewBox', 'completeStepPreviewGrid', 'completeStepPlaceholder', 'completeStepCountLabel')" style="display: none;">
                    <div id="completeStepDropzone" class="pengolahan-upload-dropzone" onclick="document.getElementById('completeStepFileInput').click()">
                        <div id="completeStepPlaceholder" class="pengolahan-upload-placeholder">
                            <div class="pengolahan-upload-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </div>
                            <div>
                                <span style="font-size: 13px; font-weight: 600; color: #042A70;">Pilih atau seret foto bukti selesai</span>
                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">Format JPG, PNG, WEBP · Maks. 10MB per foto</div>
                            </div>
                        </div>
                        <div id="completeStepPreviewBox" class="pengolahan-preview-box">
                            <div id="completeStepPreviewGrid" class="pengolahan-preview-grid"></div>
                            <div class="pengolahan-preview-meta">
                                <span id="completeStepCountLabel" class="pengolahan-preview-count"></span>
                                <button type="button" class="pengolahan-preview-add" onclick="event.stopPropagation(); triggerAddMorePengolahanFiles('completeStepFileInput');">
                                    + Tambah Foto
                                </button>
                                <button type="button" class="pengolahan-preview-clear" onclick="event.stopPropagation(); clearPengolahanFiles('completeStepFileInput', 'completeStepPreviewBox', 'completeStepPreviewGrid', 'completeStepPlaceholder');">
                                    &times; Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                    <small id="completeStepPhotoNote" style="color: #64748B; font-size: 11px; margin-top: 6px; display: block;">Format: JPG, PNG, WEBP. Maks 10 MB per foto. Anda dapat memilih beberapa foto sekaligus.</small>
                </div>
            </div>

            <div class="modal-footer-custom">
                <button type="button" onclick="closeCompleteStepModal()" class="btn-secondary">Kembali</button>
                <button type="submit" class="btn-success">Simpan & Tandai Selesai</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Foto Bukti Tambahan --}}
<div id="modalAddStepEvidences" class="modal-backdrop-custom">
    <div class="modal-content-custom">
        <div class="modal-header-custom">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #071E49;">Tambah Foto Dokumentasi Proses</h3>
                <p style="margin: 2px 0 0; font-size: 12px; color: #64748B;" id="uploadEvidenceSubtitle">Tahap Pengolahan</p>
            </div>
            <button type="button" onclick="closeUploadEvidenceModal()" style="border: none; background: transparent; cursor: pointer; color: #64748B;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <form id="formUploadStepEvidences" method="POST" action="" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="modal-body-custom" style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Pilih Foto Dokumentasi <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="file" name="evidence_files[]" multiple required accept="image/*" id="uploadExtraFileInput" onchange="handlePengolahanFileSelect(this, 'uploadExtraPreviewBox', 'uploadExtraPreviewGrid', 'uploadExtraPlaceholder', 'uploadExtraCountLabel')" style="display: none;">
                    <div id="uploadExtraDropzone" class="pengolahan-upload-dropzone" onclick="document.getElementById('uploadExtraFileInput').click()">
                        <div id="uploadExtraPlaceholder" class="pengolahan-upload-placeholder">
                            <div class="pengolahan-upload-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </div>
                            <div>
                                <span style="font-size: 13px; font-weight: 600; color: #042A70;">Pilih atau seret foto dokumentasi</span>
                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">Format JPG, PNG, WEBP · Bisa lebih dari 1 foto</div>
                            </div>
                        </div>
                        <div id="uploadExtraPreviewBox" class="pengolahan-preview-box">
                            <div id="uploadExtraPreviewGrid" class="pengolahan-preview-grid"></div>
                            <div class="pengolahan-preview-meta">
                                <span id="uploadExtraCountLabel" class="pengolahan-preview-count"></span>
                                <button type="button" class="pengolahan-preview-add" onclick="event.stopPropagation(); triggerAddMorePengolahanFiles('uploadExtraFileInput');">
                                    + Tambah Foto
                                </button>
                                <button type="button" class="pengolahan-preview-clear" onclick="event.stopPropagation(); clearPengolahanFiles('uploadExtraFileInput', 'uploadExtraPreviewBox', 'uploadExtraPreviewGrid', 'uploadExtraPlaceholder');">
                                    &times; Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Keterangan Foto <span style="font-size: 11.5px; font-weight: 400; color: #94A3B8;">(Opsional)</span>
                    </label>
                    <input type="text" name="description" id="uploadExtraDescription" class="form-input" placeholder="Contoh: Proses pencucian sayur, pemotongan bahan, pengecekan bumbu..." style="width: 100%; height: 40px; font-size: 13px; padding: 0 12px; border-radius: 8px; border: 1px solid #CBD5E1; box-sizing: border-box;">
                </div>
            </div>

            <div class="modal-footer-custom">
                <button type="button" onclick="closeUploadEvidenceModal()" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Unggah Foto Dokumentasi</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Preview Foto Bukti --}}
<div id="modalPreviewEvidence" class="modal-backdrop-custom" onclick="closePreviewEvidence()">
    <div style="max-width: 90vw; max-height: 90vh; position: relative;">
        <img id="previewEvidenceImg" src="" alt="Bukti Foto" style="max-width: 100%; max-height: 85vh; border-radius: 12px; box-shadow: 0 20px 40px rgba(0,0,0,0.4);">
        <div id="previewEvidenceCaption" style="color: #FFFFFF; text-align: center; margin-top: 10px; font-weight: 600; font-size: 14px;"></div>
    </div>
</div>

{{-- MODAL CUSTOM ALERT DI TENGAH (GAYA MODERN, BUKAN DEFAULT BROWSER) --}}
<div id="modalCustomAlert" class="modal-backdrop-custom" style="z-index: 10005;" onclick="if(event.target === this) closeCustomAlert()">
    <div class="modal-content-custom" style="max-width: 440px; text-align: center; border-radius: 14px; overflow: hidden;">
        <div style="padding: 24px 20px;">
            <div id="customAlertIconBox" style="width: 48px; height: 48px; border-radius: 50%; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; background: #FEF3C7; color: #D97706;">
                <svg id="customAlertIconWarning" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <svg id="customAlertIconSuccess" style="display: none;" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            <h3 id="customAlertTitle" style="margin: 0 0 6px; font-size: 16px; font-weight: 700; color: #071E49;">Peringatan</h3>
            <p id="customAlertMessage" style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;"></p>
            <div id="customAlertDetails" style="display: none; margin-top: 12px; text-align: left; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #92400E; max-height: 140px; overflow-y: auto;"></div>
        </div>
        <div style="padding: 12px 20px; background: #FAFAFA; border-top: 1px solid #F1F5F9; display: flex; align-items: center; justify-content: center;">
            <button type="button" onclick="closeCustomAlert()" class="btn-primary" style="font-size: 12.5px; padding: 7px 24px;">
                Mengerti
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const categorySuggestions = {
        'makanan_siap_santap': ['Persiapan bahan', 'Pemasakan/Pengolahan', 'Pengemasan', 'Pencucian'],
        'paket_siap_konsumsi': ['Persiapan bahan', 'Pemeriksaan produk', 'Pengemasan'],
        'pangan_siap_olah': ['Persiapan bahan', 'Pemasakan/Pengolahan', 'Pengemasan'],
    };
    const defaultSuggestions = ['Persiapan bahan', 'Pemasakan/Pengolahan', 'Pengemasan', 'Pencucian'];

    function formatDateTimeLocal(d) {
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    const completeStepUrlTemplate = @json(route('staff.pengolahan.step.complete', ['id' => '__STEP_ID__']));
    const uploadEvidencesUrlTemplate = @json(route('staff.pengolahan.step.evidences', ['id' => '__STEP_ID__']));

    function openAddStepModal(batchId = null, batchCode = '', menuName = '', kategori = '', prefilledStepName = '') {
        const batchIdInput = document.getElementById('addStepBatchId');
        const batchSelectDiv = document.getElementById('batchSelectContainer');
        const batchSelector = document.getElementById('modalBatchSelector');
        const subtitle = document.getElementById('addStepSubtitle');
        const startedInput = document.getElementById('startedAtInput');
        const addFileInput = document.getElementById('addStepFileInput');
        const addCountText = document.getElementById('addStepCountText');
        const addNoteInput = document.querySelector('#modalAddStep textarea[name="note"]');

        startedInput.value = formatDateTimeLocal(new Date());
        clearPengolahanFiles('addStepFileInput', 'addStepPreviewBox', 'addStepPreviewGrid', 'addStepPlaceholder');
        if (addNoteInput) addNoteInput.value = '';

        if (batchId) {
            batchIdInput.value = batchId;
            batchSelectDiv.style.display = 'none';
            if (batchSelector) batchSelector.required = false;
            subtitle.textContent = `Batch: ${batchCode} • ${menuName}`;
            populateSuggestions(kategori);
        } else {
            batchIdInput.value = '';
            batchSelectDiv.style.display = 'block';
            if (batchSelector) {
                batchSelector.value = '';
                batchSelector.required = true;
            }
            subtitle.textContent = 'Pilih batch yang akan ditambahkan tahapan kerja';
            populateSuggestions('');
        }

        document.getElementById('stepNameInput').value = prefilledStepName || '';
        document.getElementById('modalAddStep').classList.add('show');
    }

    function onModalBatchChange(select) {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) {
            document.getElementById('addStepBatchId').value = '';
            populateSuggestions('');
            return;
        }

        document.getElementById('addStepBatchId').value = opt.value;
        const kategori = opt.getAttribute('data-kategori') || '';
        populateSuggestions(kategori);
    }

    function populateSuggestions(kategori) {
        const container = document.getElementById('stepSuggestionsPills');
        container.innerHTML = '';

        const list = categorySuggestions[kategori] || defaultSuggestions;
        list.forEach(item => {
            const pill = document.createElement('button');
            pill.type = 'button';
            pill.style.cssText = 'padding: 3px 10px; border-radius: 9999px; background: #EFF6FF; color: #1D4ED8; font-size: 11.5px; font-weight: 600; border: 1px solid #DBEAFE; cursor: pointer; transition: all 0.15s ease;';
            pill.textContent = item;
            pill.onclick = () => {
                document.getElementById('stepNameInput').value = item;
            };
            container.appendChild(pill);
        });
    }

    function closeAddStepModal() {
        document.getElementById('modalAddStep').classList.remove('show');
    }

    function openCompleteStepModal(stepId, stepName, startedAtStr, alreadyHasPhoto = false) {
        const form = document.getElementById('formCompleteStep');
        form.action = completeStepUrlTemplate.replace('__STEP_ID__', stepId);

        document.getElementById('completeStepSubtitle').textContent = `Tahap: ${stepName}`;
        const endedInput = document.getElementById('endedAtInput');
        const nowLocal = formatDateTimeLocal(new Date());
        endedInput.min = startedAtStr;
        endedInput.value = nowLocal < startedAtStr ? startedAtStr : nowLocal;

        document.getElementById('minStartedNote').textContent = `Waktu mulai: ${startedAtStr.replace('T', ' ')}. Waktu selesai tidak boleh lebih awal.`;

        const fileInput = document.getElementById('completeStepFileInput');
        const reqStar = document.getElementById('completeStepPhotoRequired');
        const photoNote = document.getElementById('completeStepPhotoNote');
        const noteInput = form.querySelector('textarea[name="note"]');

        clearPengolahanFiles('completeStepFileInput', 'completeStepPreviewBox', 'completeStepPreviewGrid', 'completeStepPlaceholder');
        if (noteInput) noteInput.value = '';

        if (alreadyHasPhoto) {
            if (fileInput) fileInput.required = false;
            if (reqStar) reqStar.style.display = 'none';
            if (photoNote) photoNote.textContent = 'Tahap ini sudah memiliki foto bukti. Anda dapat menambahkan foto selesai tambahan jika diperlukan.';
        } else {
            if (fileInput) fileInput.required = true;
            if (reqStar) reqStar.style.display = 'inline';
            if (photoNote) photoNote.textContent = 'Tahap ini belum memiliki foto bukti. Wajib unggah minimal 1 foto dokumentasi agar dapat diselesaikan.';
        }

        document.getElementById('modalCompleteStep').classList.add('show');
    }

    function closeCompleteStepModal() {
        document.getElementById('modalCompleteStep').classList.remove('show');
    }

    const pengolahanFileStores = {};

    function triggerAddMorePengolahanFiles(inputId) {
        const input = document.getElementById(inputId);
        if (input) input.click();
    }

    function renderPengolahanFilePreview(input, previewBoxId, previewGridId, placeholderId, countLabelId) {
        const previewBox = document.getElementById(previewBoxId);
        const previewGrid = document.getElementById(previewGridId);
        const placeholder = document.getElementById(placeholderId);
        const countLabel = document.getElementById(countLabelId);
        if (!previewBox || !previewGrid || !placeholder) return;

        if (!input || !input.files || input.files.length === 0) {
            previewGrid.innerHTML = '';
            previewBox.style.display = 'none';
            placeholder.style.display = 'flex';
            return;
        }

        previewGrid.innerHTML = '';
        Array.from(input.files).forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'pengolahan-preview-item';

            const img = document.createElement('img');
            img.alt = file.name || 'Preview Foto';
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);

            const rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'pengolahan-preview-remove-one';
            rmBtn.title = 'Hapus foto ini';
            rmBtn.innerHTML = '&times;';
            rmBtn.onclick = function (ev) {
                ev.stopPropagation();
                removePengolahanFileAt(input.id, idx, previewBoxId, previewGridId, placeholderId, countLabelId);
            };

            card.appendChild(img);
            card.appendChild(rmBtn);
            previewGrid.appendChild(card);
        });

        if (countLabel) {
            countLabel.textContent = `${input.files.length} foto dipilih`;
        }
        placeholder.style.display = 'none';
        previewBox.style.display = 'block';
    }

    function appendFilesToPengolahanInput(input, incomingFiles, previewBoxId, previewGridId, placeholderId, countLabelId) {
        if (!input) return;
        if (!pengolahanFileStores[input.id]) {
            pengolahanFileStores[input.id] = new DataTransfer();
        }
        const dt = pengolahanFileStores[input.id];
        const existingKeys = new Set(Array.from(dt.files).map(f => `${f.name}_${f.size}_${f.lastModified}`));

        Array.from(incomingFiles || []).forEach((file) => {
            const key = `${file.name}_${file.size}_${file.lastModified}`;
            if (!existingKeys.has(key)) {
                dt.items.add(file);
                existingKeys.add(key);
            }
        });

        input.files = dt.files;
        renderPengolahanFilePreview(input, previewBoxId, previewGridId, placeholderId, countLabelId);
    }

    function handlePengolahanFileSelect(input, previewBoxId, previewGridId, placeholderId, countLabelId) {
        if (!input || !input.files || input.files.length === 0) return;
        appendFilesToPengolahanInput(input, input.files, previewBoxId, previewGridId, placeholderId, countLabelId);
    }

    function removePengolahanFileAt(inputId, removeIdx, previewBoxId, previewGridId, placeholderId, countLabelId) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const dt = new DataTransfer();
        Array.from(input.files || []).forEach((file, idx) => {
            if (idx !== removeIdx) dt.items.add(file);
        });
        pengolahanFileStores[inputId] = dt;
        input.files = dt.files;
        renderPengolahanFilePreview(input, previewBoxId, previewGridId, placeholderId, countLabelId);
    }

    function clearPengolahanFiles(inputId, previewBoxId, previewGridId, placeholderId) {
        const input = document.getElementById(inputId);
        const previewBox = document.getElementById(previewBoxId);
        const previewGrid = document.getElementById(previewGridId);
        const placeholder = document.getElementById(placeholderId);
        pengolahanFileStores[inputId] = new DataTransfer();
        if (input) input.value = '';
        if (previewGrid) previewGrid.innerHTML = '';
        if (previewBox) previewBox.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
    }

    function initPengolahanDropzone(dropzoneId, inputId, previewBoxId, previewGridId, placeholderId, countLabelId) {
        const dropzone = document.getElementById(dropzoneId);
        const input = document.getElementById(inputId);
        if (!dropzone || !input) return;

        ['dragenter', 'dragover'].forEach(evt => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(evt => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                appendFilesToPengolahanInput(input, e.dataTransfer.files, previewBoxId, previewGridId, placeholderId, countLabelId);
            }
        });
    }

    function openUploadEvidenceModal(stepId, stepName) {
        const modal = document.getElementById('modalAddStepEvidences');
        const form = document.getElementById('formUploadStepEvidences');
        const subtitle = document.getElementById('uploadEvidenceSubtitle');
        if (!modal || !form) return;
        form.action = uploadEvidencesUrlTemplate.replace('__STEP_ID__', stepId);
        subtitle.textContent = `Tahap: ${stepName}`;
        const descInput = document.getElementById('uploadExtraDescription');
        if (descInput) descInput.value = '';
        clearPengolahanFiles('uploadExtraFileInput', 'uploadExtraPreviewBox', 'uploadExtraPreviewGrid', 'uploadExtraPlaceholder');
        modal.classList.add('show');
    }

    function closeUploadEvidenceModal() {
        const modal = document.getElementById('modalAddStepEvidences');
        if (modal) modal.classList.remove('show');
    }

    function previewEvidence(url, caption) {
        const modal = document.getElementById('modalPreviewEvidence');
        document.getElementById('previewEvidenceImg').src = url;
        document.getElementById('previewEvidenceCaption').textContent = caption;
        modal.classList.add('show');
    }

    function closePreviewEvidence() {
        document.getElementById('modalPreviewEvidence').classList.remove('show');
    }

    function showStyledAlert(title, message, details = null, type = 'warning') {
        const modal = document.getElementById('modalCustomAlert');
        const iconBox = document.getElementById('customAlertIconBox');
        const iconWarning = document.getElementById('customAlertIconWarning');
        const iconSuccess = document.getElementById('customAlertIconSuccess');
        const detailsEl = document.getElementById('customAlertDetails');

        document.getElementById('customAlertTitle').textContent = title;
        document.getElementById('customAlertMessage').textContent = message;

        if (details && Array.isArray(details) && details.length > 0) {
            detailsEl.style.display = 'block';
            detailsEl.innerHTML = `<ul style="margin: 0; padding-left: 18px; line-height: 1.6;">${details.map(d => `<li>${d}</li>`).join('')}</ul>`;
        } else if (details && typeof details === 'string') {
            detailsEl.style.display = 'block';
            detailsEl.textContent = details;
        } else {
            detailsEl.style.display = 'none';
            detailsEl.innerHTML = '';
        }

        if (type === 'success') {
            iconBox.style.background = '#F0FDF4';
            iconBox.style.color = '#16A34A';
            iconWarning.style.display = 'none';
            iconSuccess.style.display = 'block';
        } else if (type === 'error') {
            iconBox.style.background = '#FEF2F2';
            iconBox.style.color = '#DC2626';
            iconWarning.style.display = 'block';
            iconSuccess.style.display = 'none';
        } else {
            iconBox.style.background = '#FEF3C7';
            iconBox.style.color = '#D97706';
            iconWarning.style.display = 'block';
            iconSuccess.style.display = 'none';
        }

        modal.classList.add('show');
    }

    function closeCustomAlert() {
        document.getElementById('modalCustomAlert').classList.remove('show');
    }

    function toggleBatchProcessCard(batchId) {
        const card = document.getElementById(`batch_card_${batchId}`);
        if (!card) return;

        const isExpanded = card.classList.toggle('is-expanded');
        const summary = card.querySelector('.batch-card-summary');
        if (summary) {
            summary.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        }
    }

    function notifyHasil(batchCode, batchId) {
        showStyledAlert(
            `Batch ${batchCode} Siap Dicatat Hasilnya`,
            `Seluruh tahapan pengolahan telah selesai dicatat. Alur kerja berikutnya adalah pengujian mutu & pencatatan porsi jadi pada formulir Hasil Produksi (Pre-Distribution Check).`,
            null,
            'success'
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        initPengolahanDropzone('addStepDropzone', 'addStepFileInput', 'addStepPreviewBox', 'addStepPreviewGrid', 'addStepPlaceholder', 'addStepCountLabel');
        initPengolahanDropzone('completeStepDropzone', 'completeStepFileInput', 'completeStepPreviewBox', 'completeStepPreviewGrid', 'completeStepPlaceholder', 'completeStepCountLabel');
        initPengolahanDropzone('uploadExtraDropzone', 'uploadExtraFileInput', 'uploadExtraPreviewBox', 'uploadExtraPreviewGrid', 'uploadExtraPlaceholder', 'uploadExtraCountLabel');

        const formAddStep = document.getElementById('formAddStep');
        if (formAddStep) {
            formAddStep.addEventListener('submit', function (e) {
                const missing = [];
                const batchIdVal = (document.getElementById('addStepBatchId')?.value || '').trim();
                const stepNameVal = (document.getElementById('stepNameInput')?.value || '').trim();
                const startedAtVal = (document.getElementById('startedAtInput')?.value || '').trim();
                const addFileEl = document.getElementById('addStepFileInput');

                if (!batchIdVal) missing.push('Batch produksi belum dipilih.');
                if (!stepNameVal) missing.push('Nama tahap kerja wajib diisi.');
                if (!startedAtVal) missing.push('Waktu mulai tahap wajib diisi.');
                if (!addFileEl || !addFileEl.files || addFileEl.files.length === 0) {
                    missing.push('Foto bukti aktivitas wajib diunggah (minimal 1 foto).');
                }

                if (missing.length > 0) {
                    e.preventDefault();
                    showStyledAlert('Data Tahap Belum Lengkap', 'Mohon lengkapi bagian berikut sebelum memulai tahap:', missing, 'warning');
                }
            });
        }

        const formCompleteStep = document.getElementById('formCompleteStep');
        if (formCompleteStep) {
            formCompleteStep.addEventListener('submit', function (e) {
                const missing = [];
                const endedInput = document.getElementById('endedAtInput');
                const fileInput = document.getElementById('completeStepFileInput');
                const endedVal = (endedInput?.value || '').trim();
                const minVal = (endedInput?.min || '').trim();

                if (!endedVal) {
                    missing.push('Waktu selesai tahap wajib diisi.');
                } else if (minVal && endedVal < minVal) {
                    missing.push('Waktu selesai tidak boleh lebih awal dari waktu mulai.');
                }

                if (fileInput && fileInput.required && (!fileInput.files || fileInput.files.length === 0)) {
                    missing.push('Foto bukti selesai wajib diunggah (minimal 1 foto).');
                }

                if (missing.length > 0) {
                    e.preventDefault();
                    showStyledAlert('Penyelesaian Tahap Belum Lengkap', 'Mohon lengkapi persyaratan berikut sebelum menandai tahap selesai:', missing, 'warning');
                }
            });
        }

        const formUploadStepEvidences = document.getElementById('formUploadStepEvidences');
        if (formUploadStepEvidences) {
            formUploadStepEvidences.addEventListener('submit', function (e) {
                const fileInput = document.getElementById('uploadExtraFileInput');
                if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    showStyledAlert('Foto Belum Dipilih', 'Silakan pilih minimal 1 foto dokumentasi untuk diunggah.', null, 'warning');
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeCustomAlert();
            }
        });
    });
</script>
@endpush
@endsection
