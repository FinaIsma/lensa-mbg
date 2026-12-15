{{-- ==========================================================================
     MODAL AJUKAN KOREKSI EDIT PENERIMAAN (UNTUK DOKUMEN TERKONFIRMASI)
     ========================================================================== --}}
<div class="modal-backdrop" id="koreksiReceivingModal">
    <div class="modal-dialog modal-purchase-dialog" style="max-width: 600px; position: relative; text-align: left;">
        <div class="modal-header" style="position: relative; padding: 20px 24px 14px; border-bottom: 1px solid #F1F5F9;">
            <div style="text-align: left;">
                <h3 class="modal-title" style="font-size: 18px; font-weight: 700; color: #071E49; margin: 0;">Ajukan Koreksi Penerimaan</h3>
                <p id="koreksiModalSubtitle" class="modal-subtitle" style="font-size: 12.5px; color: #64748B; margin-top: 4px; text-align: left;">
                    Dokumen terkonfirmasi tidak dapat diubah langsung. Ajukan permintaan edit ke Kepala SPPG.
                </p>
            </div>
            <button type="button" class="modal-close-corner" onclick="closeKoreksiReceivingModal()" title="Tutup" aria-label="Tutup">
                &times;
            </button>
        </div>

        <form id="koreksiReceivingForm" method="POST" action="" enctype="multipart/form-data" onsubmit="submitKoreksiReceivingForm(event)">
            @csrf
            <input type="hidden" name="target_table" id="koreksiTargetTable" value="receiving_items">
            <input type="hidden" name="target_id" id="koreksiTargetId" value="">

            <div class="modal-body" style="padding: 20px 24px; max-height: calc(85vh - 150px); overflow-y: auto; display: flex; flex-direction: column; gap: 15px;">
                <div id="koreksiFormError" style="display: none; background-color: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; border-radius: 8px; padding: 10px 14px; font-size: 13px;"></div>

                <div>
                    <label for="koreksiTargetSelect" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Item / Bagian Data <span style="color: #DC2626;">*</span>
                    </label>
                    <select id="koreksiTargetSelect" class="form-input-mockup" style="width: 100%; height: 40px;" onchange="onKoreksiTargetChanged()" required></select>
                </div>

                <div>
                    <label for="koreksiFieldSelect" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Kolom yang Ingin Diubah <span style="color: #DC2626;">*</span>
                    </label>
                    <select name="field_name" id="koreksiFieldSelect" class="form-input-mockup" style="width: 100%; height: 40px;" onchange="onKoreksiFieldChanged()" required></select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label for="koreksiOldValueDisplay" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                            Nilai Saat Ini
                        </label>
                        <input type="text" id="koreksiOldValueDisplay" class="form-input-mockup" readonly style="width: 100%; height: 40px; background-color: #F8FAFC; color: #475569;">
                    </div>

                    <div>
                        <label for="koreksiNewValueInput" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                            Nilai Baru Diajukan <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="text" name="new_value" id="koreksiNewValueInput" class="form-input-mockup" style="width: 100%; height: 40px;" required>
                    </div>
                </div>

                <div id="koreksiFieldHint" style="display: none; background-color: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; border-radius: 8px; padding: 9px 12px; font-size: 12px;"></div>

                <div>
                    <label for="koreksiReasonInput" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Alasan Koreksi <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="reason" id="koreksiReasonInput" rows="3" minlength="5" maxlength="1000" required placeholder="Jelaskan alasan perubahan data (mis. hasil timbang ulang, salah ketik tanggal kadaluwarsa kemasan)..." class="form-input-mockup" style="width: 100%; height: auto; padding: 10px 12px; resize: vertical;"></textarea>
                </div>

                <div>
                    <label for="koreksiEvidenceInput" style="display: block; font-size: 13px; font-weight: 600; color: #071E49; margin-bottom: 6px;">
                        Lampiran Bukti Pendukung <span style="font-size: 11.5px; font-weight: 400; color: #64748B;">(Opsional, JPG/PNG/PDF maks. 5MB)</span>
                    </label>
                    <input type="file" name="evidence_file" id="koreksiEvidenceInput" accept="image/jpeg,image/png,image/webp,application/pdf" class="form-input-mockup" style="width: 100%; height: auto; padding: 8px 10px;">
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding: 14px 24px; border-top: 1px solid #E2E8F0; background-color: #FFFFFF;">
                <button type="button" class="btn-cancel-action" style="padding: 8px 18px;" onclick="closeKoreksiReceivingModal()">
                    Batal
                </button>
                <button type="submit" id="koreksiSubmitBtn" class="btn-pesan-action" style="background-color: #D97706; border-color: #D97706; padding: 8px 20px;">
                    Kirim Pengajuan Koreksi
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let koreksiContext = null;
    let isSubmittingKoreksi = false;

    window.openKoreksiReceivingModal = function(context) {
        if (!context || !context.receiving) return;
        koreksiContext = context;

        const form = document.getElementById('koreksiReceivingForm');
        form.action = `/staff/penerimaan/${context.receiving.id}/koreksi`;
        document.getElementById('koreksiModalSubtitle').innerText =
            `Pengajuan edit untuk ${context.receiving.receiving_no} akan ditinjau oleh Kepala SPPG sebelum diterapkan.`;

        const errBox = document.getElementById('koreksiFormError');
        errBox.style.display = 'none';
        errBox.innerText = '';

        document.getElementById('koreksiReasonInput').value = '';
        document.getElementById('koreksiEvidenceInput').value = '';

        const targetSelect = document.getElementById('koreksiTargetSelect');
        targetSelect.innerHTML = '';

        (context.items || []).forEach(item => {
            const opt = document.createElement('option');
            opt.value = `receiving_items:${item.id}`;
            opt.textContent = `Item: ${item.material_name} (${item.qty_received} ${item.satuan})`;
            targetSelect.appendChild(opt);
        });

        const docOpt = document.createElement('option');
        docOpt.value = `receivings:${context.receiving.id}`;
        docOpt.textContent = `Dokumen: ${context.receiving.receiving_no} (Waktu Terima)`;
        targetSelect.appendChild(docOpt);

        onKoreksiTargetChanged();

        document.getElementById('koreksiReceivingModal').classList.add('open');
        document.body.style.overflow = 'hidden';
    };

    window.closeKoreksiReceivingModal = function() {
        const modal = document.getElementById('koreksiReceivingModal');
        if (modal) modal.classList.remove('open');
        const hasOpen = document.querySelector('.modal-backdrop.open, .purchase-drawer.open');
        if (!hasOpen) document.body.style.overflow = '';
    };

    function onKoreksiTargetChanged() {
        const targetSelect = document.getElementById('koreksiTargetSelect');
        const fieldSelect = document.getElementById('koreksiFieldSelect');
        const [table, id] = (targetSelect.value || '').split(':');

        document.getElementById('koreksiTargetTable').value = table || 'receiving_items';
        document.getElementById('koreksiTargetId').value = id || '';

        fieldSelect.innerHTML = '';

        if (table === 'receivings') {
            fieldSelect.innerHTML = `<option value="received_at">Waktu Terima</option>`;
        } else {
            fieldSelect.innerHTML = `
                <option value="qty_received">Jumlah Diterima</option>
                <option value="expiry_date_input">Tanggal Kedaluwarsa</option>
                <option value="lot_number_input">Nomor Lot Kemasan</option>
                <option value="kondisi_dilaporkan">Kondisi Fisik</option>
            `;
        }

        onKoreksiFieldChanged();
    }

    function onKoreksiFieldChanged() {
        if (!koreksiContext) return;
        const table = document.getElementById('koreksiTargetTable').value;
        const id = Number(document.getElementById('koreksiTargetId').value);
        const field = document.getElementById('koreksiFieldSelect').value;

        const oldDisplay = document.getElementById('koreksiOldValueDisplay');
        const newInput = document.getElementById('koreksiNewValueInput');
        const hintBox = document.getElementById('koreksiFieldHint');

        newInput.removeAttribute('min');
        newInput.removeAttribute('max');
        newInput.removeAttribute('step');
        hintBox.style.display = 'none';

        if (table === 'receivings') {
            const rcv = koreksiContext.receiving;
            oldDisplay.value = rcv.received_at || '-';
            newInput.type = 'datetime-local';
            newInput.value = rcv.received_at_raw || '';
            return;
        }

        const item = (koreksiContext.items || []).find(i => Number(i.id) === id);
        if (!item) return;

        if (field === 'qty_received') {
            oldDisplay.value = `${item.qty_received} ${item.satuan}`;
            newInput.type = 'number';
            newInput.step = 'any';
            const minQty = item.lot_used_qty > 0 ? item.lot_used_qty : 0.001;
            newInput.min = String(minQty);
            if (item.qty_max_allowed > 0) {
                newInput.max = String(item.qty_max_allowed);
            }
            newInput.value = String(item.qty_received);
            hintBox.innerText = `Batas qty: minimal ${item.lot_used_qty || 0} ${item.satuan} (sudah terpakai), maksimal ${item.qty_max_allowed} ${item.satuan} (batas PO).`;
            hintBox.style.display = 'block';
        } else if (field === 'expiry_date_input') {
            oldDisplay.value = item.expiry_date || '-';
            newInput.type = 'date';
            newInput.value = item.expiry_date_raw || '';
            hintBox.innerText = 'Perubahan tanggal kedaluwarsa juga akan memperbarui data lot stok terkait setelah disetujui.';
            hintBox.style.display = 'block';
        } else if (field === 'lot_number_input') {
            oldDisplay.value = item.lot_number_input || item.lot_number || '-';
            newInput.type = 'text';
            newInput.value = item.lot_number_input || item.lot_number || '';
        } else {
            oldDisplay.value = item.kondisi_fisik || '-';
            newInput.type = 'text';
            newInput.value = item.kondisi_fisik || '';
        }
    }

    function submitKoreksiReceivingForm(e) {
        e.preventDefault();
        if (isSubmittingKoreksi) return;

        const form = document.getElementById('koreksiReceivingForm');
        const errBox = document.getElementById('koreksiFormError');
        const submitBtn = document.getElementById('koreksiSubmitBtn');
        errBox.style.display = 'none';

        isSubmittingKoreksi = true;
        submitBtn.disabled = true;
        submitBtn.innerText = 'Mengirim...';

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
        })
        .then(async res => {
            const payload = await res.json().catch(() => ({}));
            if (!res.ok || !payload.success) {
                const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                throw new Error(firstErr || payload.message || 'Gagal mengajukan koreksi.');
            }
            window.location.reload();
        })
        .catch(err => {
            errBox.innerText = err.message || 'Terjadi kendala saat mengirim pengajuan koreksi.';
            errBox.style.display = 'block';
        })
        .finally(() => {
            isSubmittingKoreksi = false;
            submitBtn.disabled = false;
            submitBtn.innerText = 'Kirim Pengajuan Koreksi';
        });
    }
</script>
@endpush
