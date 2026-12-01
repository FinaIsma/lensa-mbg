/**
 * Hasil Produksi JavaScript - Staff SPPG
 * Mengelola form catat hasil produksi, perhitungan susut otomatis,
 * peringatan porsi melebihi target, preview bukti foto, dan modal catat susut limbah.
 */

let currentBatchTarget = 0;

function formatDateTimeLocal(date) {
    const pad = num => String(num).padStart(2, '0');
    const y = date.getFullYear();
    const m = pad(date.getMonth() + 1);
    const d = pad(date.getDate());
    const h = pad(date.getHours());
    const mi = pad(date.getMinutes());
    return `${y}-${m}-${d}T${h}:${mi}`;
}

/**
 * Sinkronisasi otomatis jam uji fisik, estimasi jam distribusi, dan waktu kritis konsumsi
 */
export function autoUpdateCriticalTimes(forceNow = false) {
    const checkedInput = document.getElementById('input_checked_at');
    const distInput = document.getElementById('input_estimated_distribution_at');
    const consumeInput = document.getElementById('input_consume_by');

    if (!checkedInput || !consumeInput) return;

    if (forceNow || !checkedInput.value) {
        const now = new Date();
        checkedInput.value = formatDateTimeLocal(now);
    }

    const checkDate = new Date(checkedInput.value);
    if (!isNaN(checkDate.getTime())) {
        if (distInput && (forceNow || !distInput.value)) {
            // Estimasi distribusi: +30 menit
            const distDate = new Date(checkDate.getTime() + 30 * 60 * 1000);
            distInput.value = formatDateTimeLocal(distDate);
        }

        // Batas maksimal dimakan (waktu kritis): +4 jam
        if (forceNow || !consumeInput.value) {
            const consumeDate = new Date(checkDate.getTime() + 4 * 60 * 60 * 1000);
            consumeInput.value = formatDateTimeLocal(consumeDate);
        }
    }
}

/**
 * Handler saat jam uji fisik (checked_at) diubah manual
 */
export function onCheckedAtChange(val) {
    if (!val) return;
    const checkDate = new Date(val);
    if (isNaN(checkDate.getTime())) return;

    const distInput = document.getElementById('input_estimated_distribution_at');
    const consumeInput = document.getElementById('input_consume_by');

    if (distInput) {
        const distDate = new Date(checkDate.getTime() + 30 * 60 * 1000);
        distInput.value = formatDateTimeLocal(distDate);
    }
    if (consumeInput) {
        const consumeDate = new Date(checkDate.getTime() + 4 * 60 * 60 * 1000);
        consumeInput.value = formatDateTimeLocal(consumeDate);
    }
}

/**
 * Handler saat opsi Tenaga Ahli Gizi dipilih
 */
export function handleNutritionistSelect(select) {
    if (!select) return;
    const nameInput = document.getElementById('hasil_nutritionist_name');
    if (!nameInput) return;

    const opt = select.options[select.selectedIndex];
    const isCustom = select.value === 'custom' || !select.value || (opt && opt.getAttribute('data-custom') === 'true');

    if (opt && opt.getAttribute('data-custom') === 'true') {
        select.value = '';
        nameInput.value = '';
        nameInput.placeholder = 'Ketik nama lengkap Tenaga Ahli Gizi...';
        nameInput.focus();
    } else if (select.value === 'custom') {
        select.value = '';
        nameInput.value = '';
        nameInput.placeholder = 'Ketik nama lengkap Tenaga Ahli Gizi...';
        nameInput.focus();
    } else if (opt && opt.getAttribute('data-nama')) {
        nameInput.value = opt.getAttribute('data-nama');
    }
}

/**
 * Atur waktu kritis konsumsi secara cepat (+N jam dari jam uji fisik)
 */
export function setConsumeByPlusHours(hours = 4) {
    const checkedInput = document.getElementById('input_checked_at');
    const consumeInput = document.getElementById('input_consume_by');
    if (!consumeInput) return;

    const baseDate = (checkedInput && checkedInput.value) ? new Date(checkedInput.value) : new Date();
    if (!isNaN(baseDate.getTime())) {
        const targetDate = new Date(baseDate.getTime() + hours * 60 * 60 * 1000);
        consumeInput.value = formatDateTimeLocal(targetDate);
    }
}

/**
 * Sinkronisasi otomatis ringkasan kondisi dan kesimpulan kelayakan dari 6 parameter matriks fisik
 */
export function syncReportedConditionFromMatrix() {
    const statusSelects = document.querySelectorAll('[name^="physical_test_matrix"][name$="[status]"]');
    const conditionInput = document.getElementById('input_condition');
    const overallStatus = document.getElementById('physical_test_status');

    let hasIssue = false;
    let hasWarning = false;

    statusSelects.forEach(sel => {
        const val = sel.value;
        if (val.includes('tidak') || val.includes('mentah') || val.includes('bocor') || val.includes('kusam') || val.includes('apek')) {
            hasIssue = true;
        } else if (val.includes('kurang') || val.includes('agak') || val.includes('cukup') || val.includes('dingin')) {
            hasWarning = true;
        }
    });

    if (overallStatus) {
        if (hasIssue) {
            overallStatus.value = 'failed';
            overallStatus.style.borderColor = '#EF4444';
            overallStatus.style.color = '#B91C1C';
            overallStatus.style.background = '#FEF2F2';
        } else if (hasWarning) {
            overallStatus.value = 'warning';
            overallStatus.style.borderColor = '#F59E0B';
            overallStatus.style.color = '#92400E';
            overallStatus.style.background = '#FFFBEB';
        } else {
            overallStatus.value = 'passed';
            overallStatus.style.borderColor = '#10B981';
            overallStatus.style.color = '#065F46';
            overallStatus.style.background = '#ECFDF5';
        }
    }

    if (conditionInput && (!conditionInput.value || conditionInput.value.startsWith('Lolos Uji Fisik:'))) {
        if (hasIssue) {
            conditionInput.value = 'Tidak Lolos Uji Fisik: Ditemukan parameter fisik yang tidak memenuhi standar kelayakan saji.';
        } else if (hasWarning) {
            conditionInput.value = 'Lolos Bersyarat: Terdapat catatan minor pada parameter uji fisik sebelum distribusi.';
        } else {
            conditionInput.value = 'Lolos Uji Fisik: Matang sempurna, aroma segar, rasa sesuai resep, higienis siap distribusi';
        }
    }
}

/**
 * Buka modal Catat Hasil Baru
 */
export function openAddHasilModal() {
    autoUpdateCriticalTimes(false);
    const modal = document.getElementById('modalAddHasil');
    if (modal) {
        modal.classList.add('open', 'show');
        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Tutup modal Catat Hasil Baru
 */
export function closeAddHasilModal() {
    const modal = document.getElementById('modalAddHasil');
    if (modal) {
        modal.classList.remove('open', 'show');
        modal.style.setProperty('display', 'none', 'important');
        document.body.style.overflow = '';
    }
}

/**
 * Handler saat batch dipilih pada dropdown
 */
export function handleHasilBatchChange(select) {
    if (!select) return;
    const selectedOpt = select.options[select.selectedIndex];
    const infoBox = document.getElementById('batch_info_box');

    if (!selectedOpt || !selectedOpt.value) {
        currentBatchTarget = 0;
        if (infoBox) infoBox.style.display = 'none';
        calculateHasilSusut();
        return;
    }

    currentBatchTarget = parseInt(selectedOpt.getAttribute('data-target') || '0', 10);

    const menuEl = document.getElementById('info_menu');
    const targetEl = document.getElementById('info_target');
    const tglEl = document.getElementById('info_tgl');
    const porsiEl = document.getElementById('info_porsi');

    if (menuEl) menuEl.innerText = selectedOpt.getAttribute('data-menu') || '-';
    if (targetEl) targetEl.innerText = currentBatchTarget.toLocaleString('id-ID') + ' Porsi';
    if (tglEl) tglEl.innerText = selectedOpt.getAttribute('data-tgl') || '-';
    if (porsiEl) porsiEl.innerText = selectedOpt.getAttribute('data-porsi') || '-';

    // Otomatis sesuaikan kategori form sesuai jenis menu batch
    const batchKat = selectedOpt.getAttribute('data-kategori');
    const formTypeSelect = document.getElementById('hasil_form_type');
    if (formTypeSelect && batchKat) {
        if ([...formTypeSelect.options].some(o => o.value === batchKat)) {
            formTypeSelect.value = batchKat;
        }
    }

    if (infoBox) infoBox.style.display = 'block';

    calculateHasilSusut();
}

/**
 * Hitung susut secara otomatis & tampilkan peringatan bila melebihi target
 * Aturan:
 * - portions_ready melebihi target -> Tampilkan peringatan (bukan blokir). Susut dihitung tidak boleh negatif, tampilkan 0 dan catatan.
 * - portions_ready < target -> Tampil info Susut: X porsi (dihitung otomatis, nilai minimal 0).
 */
export function calculateHasilSusut() {
    const portionsInput = document.getElementById('input_portions_ready');
    const warnExcess = document.getElementById('warning_excess');
    const infoSusut = document.getElementById('info_susut_box');
    const warnTargetVal = document.getElementById('warn_target_val');
    const warnReadyVal = document.getElementById('warn_ready_val');
    const warnExcessDiff = document.getElementById('warn_excess_diff');
    const susutMsgText = document.getElementById('susut_message_text');

    if (!portionsInput || currentBatchTarget <= 0) {
        if (warnExcess) warnExcess.style.display = 'none';
        if (infoSusut) infoSusut.style.display = 'none';
        return;
    }

    const valStr = portionsInput.value.trim();
    if (valStr === '') {
        if (warnExcess) warnExcess.style.display = 'none';
        if (infoSusut) infoSusut.style.display = 'none';
        portionsInput.style.borderColor = '#CBD5E1';
        return;
    }

    const portionsReady = parseInt(valStr, 10);
    if (Number.isNaN(portionsReady) || portionsReady < 0) {
        if (warnExcess) warnExcess.style.display = 'none';
        if (infoSusut) infoSusut.style.display = 'none';
        portionsInput.style.borderColor = '#CBD5E1';
        return;
    }

    if (warnTargetVal) warnTargetVal.innerText = currentBatchTarget.toLocaleString('id-ID');
    if (warnReadyVal) warnReadyVal.innerText = portionsReady.toLocaleString('id-ID');

    // Kasus 1: Melebihi target [BARU: Peringatan, bukan blokir. Susut tampil 0]
    if (portionsReady > currentBatchTarget) {
        const excess = portionsReady - currentBatchTarget;
        if (warnExcess) warnExcess.style.display = 'block';
        if (warnExcessDiff) warnExcessDiff.innerText = excess.toLocaleString('id-ID');
        if (infoSusut) infoSusut.style.display = 'none';
        portionsInput.style.borderColor = '#F59E0B';
    }
    // Kasus 2: Kurang dari target (Ada susut dihitung otomatis)
    else if (portionsReady < currentBatchTarget) {
        const susut = currentBatchTarget - portionsReady;
        if (warnExcess) warnExcess.style.display = 'none';
        if (infoSusut) infoSusut.style.display = 'block';
        if (susutMsgText) {
            susutMsgText.innerHTML = `Susut: <strong style="color: #DC2626;">${susut.toLocaleString('id-ID')} porsi</strong> (bisa dicatat ke Limbah).`;
        }
        portionsInput.style.borderColor = '#CBD5E1';
    }
    // Kasus 3: Tepat sama dengan target
    else {
        if (warnExcess) warnExcess.style.display = 'none';
        if (infoSusut) infoSusut.style.display = 'block';
        if (susutMsgText) {
            susutMsgText.innerHTML = `Susut: <strong>0 porsi</strong> (sesuai target).`;
        }
        portionsInput.style.borderColor = '#10B981';
    }
}

/**
 * Isi cepat template kondisi makanan siap saji
 */
export function setConditionText(text) {
    const input = document.getElementById('input_condition');
    if (input) {
        input.value = text;
        input.focus();
    }
}

let hasilEvidenceDataTransfer = new DataTransfer();

function renderHasilPreviewGrid() {
    const input = document.getElementById('evidence_file_input');
    const grid = document.getElementById('preview_img_grid');
    const box = document.getElementById('image_preview_box');
    const dropzone = document.getElementById('dropzone_hasil');
    if (dropzone) dropzone.style.borderColor = '#CBD5E1';

    if (!grid || !box || !input) return;
    if (!input.files || input.files.length === 0) {
        grid.innerHTML = '';
        box.style.display = 'none';
        return;
    }

    grid.innerHTML = '';
    Array.from(input.files).forEach((file, idx) => {
        const reader = new FileReader();
        reader.onload = function (e) {
            const item = document.createElement('div');
            item.style.cssText = 'position: relative; border-radius: 8px; overflow: hidden; border: 1px solid #CBD5E1; background: #FFFFFF;';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = file.name || 'Preview Bukti';
            img.style.cssText = 'height: 110px; width: 130px; object-fit: cover; display: block;';
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.innerHTML = '&times;';
            rm.title = 'Hapus foto ini';
            rm.style.cssText = 'position: absolute; top: 4px; right: 4px; width: 20px; height: 20px; border-radius: 50%; border: none; background: rgba(15, 23, 42, 0.75); color: #FFFFFF; font-size: 13px; line-height: 1; display: flex; align-items: center; justify-content: center; cursor: pointer;';
            rm.onclick = function (ev) {
                ev.stopPropagation();
                const dt = new DataTransfer();
                Array.from(input.files || []).forEach((f, i) => {
                    if (i !== idx) dt.items.add(f);
                });
                hasilEvidenceDataTransfer = dt;
                input.files = dt.files;
                renderHasilPreviewGrid();
            };
            item.appendChild(img);
            item.appendChild(rm);
            grid.appendChild(item);
        };
        reader.readAsDataURL(file);
    });

    box.style.display = 'block';
}

/**
 * Preview bukti foto yang diunggah (Hasil & Susut)
 */
export function previewEvidenceImage(input) {
    if (!input || !input.files || input.files.length === 0) return;

    const isSusut = input.id === 'susut_evidence_file_input';
    if (isSusut) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('susut_preview_img');
            const box = document.getElementById('susut_image_preview_box');
            if (img && box) {
                img.src = e.target.result;
                box.style.display = 'block';
            }
        };
        reader.readAsDataURL(file);
        return;
    }

    const existingKeys = new Set(Array.from(hasilEvidenceDataTransfer.files).map(f => `${f.name}_${f.size}_${f.lastModified}`));
    Array.from(input.files).forEach((file) => {
        const key = `${file.name}_${file.size}_${file.lastModified}`;
        if (!existingKeys.has(key)) {
            hasilEvidenceDataTransfer.items.add(file);
            existingKeys.add(key);
        }
    });
    input.files = hasilEvidenceDataTransfer.files;
    renderHasilPreviewGrid();
}

/**
 * Hapus pilihan bukti foto hasil produksi
 */
export function clearEvidencePreview() {
    const input = document.getElementById('evidence_file_input');
    const box = document.getElementById('image_preview_box');
    const grid = document.getElementById('preview_img_grid');
    hasilEvidenceDataTransfer = new DataTransfer();
    if (input) input.value = '';
    if (grid) grid.innerHTML = '';
    if (box) box.style.display = 'none';
}

/**
 * Hapus pilihan bukti foto susut limbah
 */
export function clearSusutEvidencePreview() {
    const input = document.getElementById('susut_evidence_file_input');
    const box = document.getElementById('susut_image_preview_box');
    const img = document.getElementById('susut_preview_img');
    if (input) input.value = '';
    if (img) img.src = '';
    if (box) box.style.display = 'none';
}

/**
 * Buka modal Catat Susut (Limbah tipe PRODUCTION_LOSS)
 */
export function openCatatSusutModal(batchId, batchCode, defaultQty) {
    const modal = document.getElementById('modalCatatSusut');
    const idInput = document.getElementById('susut_batch_id_input');
    const codeDisplay = document.getElementById('susut_batch_code_display');
    const qtyInput = document.getElementById('susut_qty_input');

    if (idInput) idInput.value = batchId;
    if (codeDisplay) codeDisplay.innerText = batchCode;
    if (qtyInput) qtyInput.value = defaultQty || '';

    clearSusutEvidencePreview();

    if (modal) {
        modal.classList.add('open', 'show');
        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Tutup modal Catat Susut
 */
export function closeCatatSusutModal() {
    const modal = document.getElementById('modalCatatSusut');
    clearSusutEvidencePreview();

    if (modal) {
        modal.classList.remove('open', 'show');
        modal.style.setProperty('display', 'none', 'important');
        document.body.style.overflow = '';
    }
}

let hasilCarouselImages = [];
let hasilCarouselIndex = 0;

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

function renderHasilCarousel() {
    const imgWrapper = document.getElementById('preview_img_wrapper');
    const noImgBox = document.getElementById('preview_no_img_box');
    const img = document.getElementById('preview_modal_img');
    const prevBtn = document.getElementById('preview_prev_btn');
    const nextBtn = document.getElementById('preview_next_btn');
    const counter = document.getElementById('preview_slide_counter');
    const dotsEl = document.getElementById('preview_dots');
    const thumbsEl = document.getElementById('preview_thumbs');
    const badge = document.getElementById('preview_modal_public_badge');

    const total = hasilCarouselImages.length;

    if (total === 0) {
        if (imgWrapper) imgWrapper.style.display = 'none';
        if (noImgBox) noImgBox.style.display = 'block';
        if (badge) {
            badge.innerHTML = '<span style="background: #F1F5F9; color: #64748B; padding: 3px 10px; border-radius: 6px; font-weight: 600; font-size: 11px;">Internal SPPG</span>';
        }
        return;
    }

    if (imgWrapper) imgWrapper.style.display = 'block';
    if (noImgBox) noImgBox.style.display = 'none';

    if (hasilCarouselIndex < 0) hasilCarouselIndex = total - 1;
    if (hasilCarouselIndex >= total) hasilCarouselIndex = 0;

    const current = hasilCarouselImages[hasilCarouselIndex];
    if (img) {
        img.src = current.url || '';
        img.alt = current.description || 'Bukti Porsi Siap Saji';
    }

    if (badge) {
        badge.innerHTML = current.is_public
            ? '<span style="background: #DCFCE7; color: #15803D; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">Publik / QR</span>'
            : '<span style="background: #F1F5F9; color: #64748B; padding: 3px 10px; border-radius: 6px; font-weight: 600; font-size: 11px;">Internal SPPG</span>';
    }

    const isMulti = total > 1;
    if (prevBtn) prevBtn.style.display = isMulti ? 'flex' : 'none';
    if (nextBtn) nextBtn.style.display = isMulti ? 'flex' : 'none';

    if (counter) {
        counter.style.display = isMulti ? 'inline-flex' : 'none';
        counter.textContent = `${hasilCarouselIndex + 1} / ${total}`;
    }

    if (dotsEl) {
        if (isMulti) {
            dotsEl.style.display = 'flex';
            dotsEl.innerHTML = hasilCarouselImages.map((_, idx) => `
                <button type="button"
                        class="hasil-carousel-dot ${idx === hasilCarouselIndex ? 'is-active' : ''}"
                        onclick="goToHasilSlide(${idx})"
                        aria-label="Lihat foto ${idx + 1}"></button>
            `).join('');
        } else {
            dotsEl.style.display = 'none';
            dotsEl.innerHTML = '';
        }
    }

    if (thumbsEl) {
        if (isMulti) {
            thumbsEl.style.display = 'flex';
            thumbsEl.innerHTML = hasilCarouselImages.map((item, idx) => `
                <button type="button"
                        class="hasil-carousel-thumb ${idx === hasilCarouselIndex ? 'is-active' : ''}"
                        onclick="goToHasilSlide(${idx})"
                        aria-label="Pilih foto ${idx + 1}">
                    <img src="${escapeHtml(item.url)}" alt="Thumb ${idx + 1}">
                </button>
            `).join('');
        } else {
            thumbsEl.style.display = 'none';
            thumbsEl.innerHTML = '';
        }
    }
}

export function prevHasilSlide() {
    if (hasilCarouselImages.length <= 1) return;
    hasilCarouselIndex -= 1;
    renderHasilCarousel();
}

export function nextHasilSlide() {
    if (hasilCarouselImages.length <= 1) return;
    hasilCarouselIndex += 1;
    renderHasilCarousel();
}

export function goToHasilSlide(idx) {
    if (hasilCarouselImages.length === 0) return;
    hasilCarouselIndex = idx;
    renderHasilCarousel();
}

function populateDetailModal(record) {
    const modal = document.getElementById('modalPreviewFoto');
    const title = document.getElementById('preview_modal_title');
    const subtitle = document.getElementById('preview_modal_subtitle');
    const statusBadge = document.getElementById('preview_batch_status_badge');
    const statusText = document.getElementById('preview_batch_status_text');

    const consumeByEl = document.getElementById('preview_consume_by_text');
    const targetEl = document.getElementById('preview_target_porsi_text');
    const readyEl = document.getElementById('preview_ready_porsi_text');
    const surplusEl = document.getElementById('preview_surplus_text');
    const susutEl = document.getElementById('preview_susut_porsi_text');
    const physicalBadge = document.getElementById('preview_physical_status_badge');

    const checkedAtEl = document.getElementById('preview_checked_at_text');
    const estimatedDistEl = document.getElementById('preview_estimated_dist_text');
    const nutritionistEl = document.getElementById('preview_nutritionist_text');
    const checkerEl = document.getElementById('preview_checker_text');

    const matrixSection = document.getElementById('preview_matrix_section');
    const matrixGrid = document.getElementById('preview_matrix_grid');

    const formTypeBadge = document.getElementById('preview_form_type_badge');
    const desc = document.getElementById('preview_modal_desc');
    const noteBox = document.getElementById('preview_modal_note_box');
    const noteEl = document.getElementById('preview_modal_note');

    if (title) title.textContent = `Detail Hasil QC & Kelayakan - ${record.batch_code || '-'}`;
    if (subtitle) {
        const parts = [record.menu_nama, record.ukuran_porsi, record.production_date ? `Tgl: ${record.production_date}` : null].filter(Boolean);
        subtitle.textContent = parts.join(' · ') || 'Pemeriksaan Kelayakan Saji Makanan MBG';
    }

    if (statusBadge && statusText) {
        if (record.status_label) {
            statusBadge.className = `badge-status ${record.status_badge_class || 'badge-ordered'}`;
            statusText.textContent = record.status_label;
            statusBadge.style.display = 'inline-flex';
        } else {
            statusBadge.style.display = 'none';
        }
    }

    if (consumeByEl) consumeByEl.textContent = record.consume_by || 'Maks. 4 Jam Pasca Masak';

    if (targetEl) targetEl.textContent = `${Number(record.target_porsi || 0).toLocaleString('id-ID')} porsi`;
    if (readyEl) readyEl.textContent = `${Number(record.portions_ready || 0).toLocaleString('id-ID')} porsi`;
    if (surplusEl) {
        if ((record.surplus || 0) > 0) {
            surplusEl.textContent = `+${Number(record.surplus).toLocaleString('id-ID')} surplus`;
            surplusEl.style.display = 'block';
        } else {
            surplusEl.style.display = 'none';
        }
    }
    if (susutEl) {
        const susutVal = Number(record.susut || 0);
        susutEl.textContent = `${susutVal.toLocaleString('id-ID')} porsi`;
        susutEl.style.color = susutVal > 0 ? '#DC2626' : '#15803D';
    }

    if (physicalBadge) {
        const pStatus = record.physical_test_status || 'passed';
        if (pStatus === 'failed') {
            physicalBadge.className = 'hasil-qc-status-badge is-failed';
            physicalBadge.textContent = 'Tidak Lolos';
        } else if (pStatus === 'warning') {
            physicalBadge.className = 'hasil-qc-status-badge is-warning';
            physicalBadge.textContent = 'Bersyarat';
        } else {
            physicalBadge.className = 'hasil-qc-status-badge is-passed';
            physicalBadge.textContent = 'Lolos Uji Fisik';
        }
    }

    if (checkedAtEl) checkedAtEl.textContent = record.checked_at || '-';
    if (estimatedDistEl) estimatedDistEl.textContent = record.estimated_distribution_at || '-';
    if (nutritionistEl) nutritionistEl.textContent = record.nutritionist_name || 'Tenaga Ahli Gizi';
    if (checkerEl) checkerEl.textContent = record.checker_name || '-';

    if (matrixSection && matrixGrid) {
        const matrix = record.physical_test_matrix;
        if (matrix && typeof matrix === 'object' && Object.keys(matrix).length > 0) {
            matrixGrid.innerHTML = Object.entries(matrix).map(([key, param]) => {
                const label = (param && param.label) ? param.label : key;
                const statusRaw = (param && param.status) ? String(param.status).replace(/_/g, ' ') : 'Sesuai';
                const statusCap = statusRaw.charAt(0).toUpperCase() + statusRaw.slice(1);
                const ket = (param && param.keterangan) ? param.keterangan : '-';
                return `
                    <div class="hasil-detail-matrix-card">
                        <div class="hasil-detail-matrix-head">
                            <strong>${escapeHtml(label)}</strong>
                            <span>${escapeHtml(statusCap)}</span>
                        </div>
                        <div class="hasil-detail-matrix-desc">${escapeHtml(ket)}</div>
                    </div>
                `;
            }).join('');
            matrixSection.style.display = 'block';
        } else {
            matrixSection.style.display = 'none';
            matrixGrid.innerHTML = '';
        }
    }

    if (formTypeBadge) formTypeBadge.textContent = record.form_type_label || 'Makanan Siap Santap';
    if (desc) desc.textContent = record.reported_condition || 'Lolos Uji Fisik & Siap Distribusi';

    if (noteBox && noteEl) {
        if (record.note && String(record.note).trim() !== '') {
            noteEl.textContent = record.note;
            noteBox.style.display = 'block';
        } else {
            noteBox.style.display = 'none';
        }
    }

    hasilCarouselImages = Array.isArray(record.evidences)
        ? record.evidences.filter(ev => ev && ev.url)
        : [];
    hasilCarouselIndex = 0;
    renderHasilCarousel();

    if (modal) {
        modal.classList.add('open', 'show');
        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }
}

export function openHasilDetailModal(batchId) {
    const records = window.hasilDetailRecords || {};
    const record = records[batchId] || records[String(batchId)];
    if (!record) return;
    populateDetailModal(record);
}

/**
 * Modal Preview Bukti Foto & Detail Pemeriksaan QC (Kompatibilitas Mundur)
 */
export function showEvidencePreview(
    imgUrl,
    batchCode,
    description,
    isPublic,
    checkedAt,
    estimatedDist,
    consumeBy,
    nutritionist,
    formType,
    note
) {
    populateDetailModal({
        batch_code: batchCode,
        reported_condition: description,
        checked_at: checkedAt,
        estimated_distribution_at: estimatedDist,
        consume_by: consumeBy,
        nutritionist_name: nutritionist,
        form_type_label: formType,
        note: note,
        evidences: imgUrl ? [{ url: imgUrl, description: '', is_public: Boolean(isPublic) }] : [],
    });
}

export function showHasilWarningModal(title, message, missingList = []) {
    const modal = document.getElementById('modalHasilWarning');
    const titleEl = document.getElementById('hasilWarningTitle');
    const msgEl = document.getElementById('hasilWarningMessage');
    const detailsEl = document.getElementById('hasilWarningDetails');

    if (titleEl) titleEl.textContent = title || 'Data Form Belum Lengkap';
    if (msgEl) msgEl.textContent = message || 'Mohon lengkapi bagian berikut sebelum menyimpan hasil produksi:';

    if (detailsEl) {
        if (Array.isArray(missingList) && missingList.length > 0) {
            detailsEl.innerHTML = `<ul style="margin: 0; padding-left: 18px; line-height: 1.6;">${missingList.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`;
            detailsEl.style.display = 'block';
        } else {
            detailsEl.style.display = 'none';
            detailsEl.innerHTML = '';
        }
    }

    if (modal) {
        modal.classList.add('open', 'show');
        modal.style.setProperty('display', 'flex', 'important');
    }
}

export function closeHasilWarningModal() {
    const modal = document.getElementById('modalHasilWarning');
    if (modal) {
        modal.classList.remove('open', 'show');
        modal.style.setProperty('display', 'none', 'important');
    }
}

/**
 * Tutup modal Preview Foto
 */
export function closePreviewModal(event) {
    if (event && event.target && event.target.id !== 'modalPreviewFoto') {
        return;
    }
    const modal = document.getElementById('modalPreviewFoto');
    if (modal) {
        modal.classList.remove('open', 'show');
        modal.style.setProperty('display', 'none', 'important');
        document.body.style.overflow = '';
    }
}

// Attach to window object for inline HTML event handlers (onclick, onchange, oninput)
window.openAddHasilModal = openAddHasilModal;
window.closeAddHasilModal = closeAddHasilModal;
window.autoUpdateCriticalTimes = autoUpdateCriticalTimes;
window.setConsumeByPlusHours = setConsumeByPlusHours;
window.onCheckedAtChange = onCheckedAtChange;
window.handleNutritionistSelect = handleNutritionistSelect;
window.syncReportedConditionFromMatrix = syncReportedConditionFromMatrix;
window.handleHasilBatchChange = handleHasilBatchChange;
window.calculateHasilSusut = calculateHasilSusut;
window.setConditionText = setConditionText;
window.previewEvidenceImage = previewEvidenceImage;
window.clearEvidencePreview = clearEvidencePreview;
window.clearSusutEvidencePreview = clearSusutEvidencePreview;
window.openCatatSusutModal = openCatatSusutModal;
window.closeCatatSusutModal = closeCatatSusutModal;
window.openHasilDetailModal = openHasilDetailModal;
window.showEvidencePreview = showEvidencePreview;
window.closePreviewModal = closePreviewModal;
window.prevHasilSlide = prevHasilSlide;
window.nextHasilSlide = nextHasilSlide;
window.goToHasilSlide = goToHasilSlide;
window.showHasilWarningModal = showHasilWarningModal;
window.closeHasilWarningModal = closeHasilWarningModal;

function initDropzoneEvents(dropzoneId, inputId) {
    const dropzone = document.getElementById(dropzoneId);
    const input = document.getElementById(inputId);
    if (!dropzone || !input) return;

    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = '#042A70';
            dropzone.style.backgroundColor = '#EFF6FF';
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = '#CBD5E1';
            dropzone.style.backgroundColor = '#F8FAFC';
        });
    });

    dropzone.addEventListener('drop', function (e) {
        const dt = e.dataTransfer;
        if (dt && dt.files && dt.files.length > 0) {
            input.files = dt.files;
            previewEvidenceImage(input);
        }
    });
}

// Keyboard & Backdrop Listener
document.addEventListener('DOMContentLoaded', function () {
    initDropzoneEvents('dropzone_hasil', 'evidence_file_input');
    initDropzoneEvents('dropzone_susut', 'susut_evidence_file_input');

    // Touch swipe support pada carousel detail hasil
    const carouselStage = document.getElementById('preview_carousel_stage');
    if (carouselStage) {
        let touchStartX = 0;
        carouselStage.addEventListener('touchstart', function (e) {
            if (e.changedTouches && e.changedTouches.length > 0) {
                touchStartX = e.changedTouches[0].clientX;
            }
        }, { passive: true });
        carouselStage.addEventListener('touchend', function (e) {
            if (e.changedTouches && e.changedTouches.length > 0) {
                const diff = e.changedTouches[0].clientX - touchStartX;
                if (Math.abs(diff) > 40) {
                    if (diff < 0) nextHasilSlide();
                    else prevHasilSlide();
                }
            }
        }, { passive: true });
    }

    // Escape & arrow keys listener
    document.addEventListener('keydown', function (e) {
        const warningModal = document.getElementById('modalHasilWarning');
        if (e.key === 'Escape') {
            if (warningModal && warningModal.classList.contains('show')) {
                closeHasilWarningModal();
                return;
            }
            closeAddHasilModal();
            closeCatatSusutModal();
            closePreviewModal();
            return;
        }
        const previewModal = document.getElementById('modalPreviewFoto');
        if (previewModal && previewModal.classList.contains('show')) {
            if (e.key === 'ArrowLeft') prevHasilSlide();
            if (e.key === 'ArrowRight') nextHasilSlide();
        }
    });

    // Validasi form sebelum submit & sanitasi nutritionist_id
    const formAddHasil = document.getElementById('formAddHasil');
    if (formAddHasil) {
        const watchedFields = [
            'hasil_batch_select',
            'hasil_form_type',
            'hasil_nutritionist_name',
            'input_checked_at',
            'input_consume_by',
            'input_portions_ready',
            'input_condition',
        ];
        watchedFields.forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            ['input', 'change'].forEach((evt) => {
                el.addEventListener(evt, () => {
                    if (el.value && el.value.trim() !== '') {
                        el.style.borderColor = id === 'input_consume_by' ? '#EF4444' : '#CBD5E1';
                    }
                });
            });
        });

        formAddHasil.addEventListener('submit', function (e) {
            const select = document.getElementById('hasil_nutritionist_select');
            if (select) {
                const val = (select.value || '').trim();
                if (val === 'custom' || (val !== '' && isNaN(parseInt(val, 10)))) {
                    select.value = '';
                }
            }

            const missing = [];
            const batchEl = document.getElementById('hasil_batch_select');
            const formTypeEl = document.getElementById('hasil_form_type');
            const nutritionistEl = document.getElementById('hasil_nutritionist_name');
            const checkedAtEl = document.getElementById('input_checked_at');
            const consumeByEl = document.getElementById('input_consume_by');
            const portionsEl = document.getElementById('input_portions_ready');
            const conditionEl = document.getElementById('input_condition');
            const fileEl = document.getElementById('evidence_file_input');
            const dropzone = document.getElementById('dropzone_hasil');

            let firstInvalidEl = null;
            const markInvalid = (el, msg) => {
                missing.push(msg);
                if (el) {
                    el.style.borderColor = '#EF4444';
                    if (!firstInvalidEl) firstInvalidEl = el;
                }
            };

            if (!batchEl || !batchEl.value.trim()) {
                markInvalid(batchEl, 'Batch Produksi wajib dipilih.');
            }
            if (!formTypeEl || !formTypeEl.value.trim()) {
                markInvalid(formTypeEl, 'Kategori Jenis Form QC wajib dipilih.');
            }
            if (!nutritionistEl || !nutritionistEl.value.trim()) {
                markInvalid(nutritionistEl, 'Nama Lengkap & Gelar Penanggung Jawab wajib diisi.');
            }
            if (!checkedAtEl || !checkedAtEl.value.trim()) {
                markInvalid(checkedAtEl, 'Jam Uji Fisik (QC / Selesai Masak) wajib diisi.');
            }
            if (!consumeByEl || !consumeByEl.value.trim()) {
                markInvalid(consumeByEl, 'Waktu Kritis: Batas Maksimal Dimakan (Consume By) wajib diisi.');
            } else if (checkedAtEl && checkedAtEl.value.trim()) {
                const dCheck = new Date(checkedAtEl.value);
                const dConsume = new Date(consumeByEl.value);
                if (!isNaN(dCheck.getTime()) && !isNaN(dConsume.getTime()) && dConsume <= dCheck) {
                    markInvalid(consumeByEl, 'Batas Maksimal Dimakan harus lebih lambat dari Jam Uji Fisik.');
                }
            }
            if (!portionsEl || portionsEl.value.trim() === '' || parseInt(portionsEl.value, 10) < 0 || Number.isNaN(parseInt(portionsEl.value, 10))) {
                markInvalid(portionsEl, 'Jumlah Porsi Siap Kirim wajib diisi (minimal 0).');
            }
            if (!conditionEl || !conditionEl.value.trim()) {
                markInvalid(conditionEl, 'Ringkasan Kondisi Hasil Uji Kelayakan wajib diisi.');
            }

            if (!fileEl || !fileEl.files || fileEl.files.length === 0) {
                markInvalid(dropzone, 'Foto Bukti Porsi Siap Saji wajib diunggah (minimal 1 foto).');
            } else {
                const oversized = Array.from(fileEl.files).find(f => f.size > 5 * 1024 * 1024);
                if (oversized) {
                    markInvalid(dropzone, `Ukuran foto "${oversized.name}" melebihi batas maksimal 5MB.`);
                }
            }

            if (missing.length > 0) {
                e.preventDefault();
                if (firstInvalidEl && typeof firstInvalidEl.scrollIntoView === 'function') {
                    firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                showHasilWarningModal(
                    'Form Belum Lengkap',
                    'Masih ada data yang belum terisi atau tidak valid. Mohon lengkapi bagian berikut sebelum mengirim:',
                    missing
                );
            }
        });
    }

    // Close on backdrop click
    const backdropAdd = document.getElementById('modalAddHasil');
    if (backdropAdd) {
        backdropAdd.addEventListener('click', function (e) {
            if (e.target === backdropAdd) {
                closeAddHasilModal();
            }
        });
    }

    const backdropSusut = document.getElementById('modalCatatSusut');
    if (backdropSusut) {
        backdropSusut.addEventListener('click', function (e) {
            if (e.target === backdropSusut) {
                closeCatatSusutModal();
            }
        });
    }
});

