{{-- ==========================================================================
     1. MODAL CATAT PENGIRIMAN BARU
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalCatatPengiriman" role="dialog" aria-modal="true" aria-labelledby="modalCatatTitle">
    <div class="pengiriman-modal-dialog">
        <div class="pengiriman-modal-header">
            <h3 class="pengiriman-modal-title" id="modalCatatTitle">Catat Pengiriman Makanan</h3>
            <button type="button" class="pengiriman-modal-close" onclick="closeModalCatatPengiriman()" aria-label="Tutup modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="{{ route('staff.pengiriman.store') }}" method="POST" enctype="multipart/form-data" id="formCatatPengiriman" novalidate>
            @csrf
            <div class="pengiriman-modal-body">
                {{-- Pilih Batch Produksi --}}
                <div class="pengiriman-form-group">
                    <label for="catat_batch_id" class="pengiriman-form-label">
                        Batch Produksi <span class="required">*</span>
                    </label>
                    <select name="production_batch_id" id="catat_batch_id" class="pengiriman-form-select" required onchange="onBatchChange(this)">
                        <option value="">-- Pilih Batch Produksi Siap Kirim --</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" {{ old('production_batch_id') == $batch->id ? 'selected' : '' }}>
                                {{ $batch->batch_code }} - {{ $batch->menu?->nama ?? 'Menu' }} (Sisa: {{ number_format($batch->sisa_porsi_siap_kirim, 0, ',', '.') }} porsi)
                            </option>
                        @endforeach
                    </select>
                    <span class="pengiriman-form-help">Hanya menampilkan batch dengan status Ready/Distributed yang memiliki sisa porsi.</span>
                </div>

                {{-- Summary Kuota Batch (Dinamis AJAX) --}}
                <div class="batch-summary-box" id="catat_batch_summary" style="display: none;">
                    <div class="text-xs font-semibold text-slate-700" id="sum_batch_menu">-</div>
                    <div class="batch-summary-grid">
                        <div class="batch-summary-item">
                            <span class="batch-summary-label">Target Batch</span>
                            <span class="batch-summary-val" id="sum_target_porsi">-</span>
                        </div>
                        <div class="batch-summary-item">
                            <span class="batch-summary-label">Hasil Masak (Aktual)</span>
                            <span class="batch-summary-val" id="sum_actual_porsi">-</span>
                        </div>
                        <div class="batch-summary-item">
                            <span class="batch-summary-label">Sisa Siap Kirim</span>
                            <span class="batch-summary-val" id="sum_sisa_porsi" style="color: #10B981;">-</span>
                        </div>
                        <div class="batch-summary-item" style="background: #FEF2F2; border-radius: 6px; padding: 4px 6px;">
                            <span class="batch-summary-label" style="color: #991B1B;">Batas Maks. Dimakan</span>
                            <span class="batch-summary-val" id="sum_consume_by" style="color: #DC2626; font-weight: 700;">-</span>
                        </div>
                    </div>
                </div>

                {{-- Pilih Tujuan Distribusi --}}
                <div class="pengiriman-form-group">
                    <label for="catat_destination_id" class="pengiriman-form-label">
                        Tujuan Distribusi <span class="required">*</span>
                    </label>
                    <select name="destination_id" id="catat_destination_id" class="pengiriman-form-select" required>
                        <option value="">-- Pilih Sekolah / Lokasi Tujuan --</option>
                        @foreach ($destinations as $dest)
                            <option value="{{ $dest->id }}" {{ old('destination_id') == $dest->id ? 'selected' : '' }}>
                                {{ $dest->nama }} ({{ $dest->tipe_label }} - Target: {{ number_format($dest->jumlah_penerima, 0, ',', '.') }} Porsi)
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Jumlah Porsi & Waktu Pengiriman (2 Kolom) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="pengiriman-form-group">
                        <label for="catat_portions_sent" class="pengiriman-form-label">
                            Jumlah Porsi Dikirim <span class="required">*</span>
                        </label>
                        <input type="number" name="portions_sent" id="catat_portions_sent" class="pengiriman-form-input" min="1" placeholder="Cth: 150" required value="{{ old('portions_sent') }}">
                        <div class="text-xs text-red-600 font-medium mt-1" id="catat_quota_warning" style="display: none;"></div>
                    </div>

                    <div class="pengiriman-form-group">
                        <label for="catat_distributed_at" class="pengiriman-form-label">
                            Waktu Berangkat / Pengiriman <span class="required">*</span>
                        </label>
                        <input type="datetime-local" name="distributed_at" id="catat_distributed_at" class="pengiriman-form-input" required value="{{ old('distributed_at') }}">
                    </div>
                </div>

                {{-- Status Awal Pengiriman --}}
                <div class="pengiriman-form-group">
                    <label class="pengiriman-form-label">
                        Status Awal Pengiriman <span class="required">*</span>
                    </label>
                    <div class="pengiriman-radio-group">
                        <label class="pengiriman-radio-item">
                            <input type="radio" name="status" value="planned" checked>
                            <span>Direncanakan (Planned)</span>
                        </label>
                        <label class="pengiriman-radio-item">
                            <input type="radio" name="status" value="sent">
                            <span>Langsung Berangkat (Sent)</span>
                        </label>
                    </div>
                </div>

                {{-- Upload Bukti Foto (Wajib) --}}
                <div class="pengiriman-form-group">
                    <label class="pengiriman-form-label">
                        Foto Bukti Dokumentasi Distribusi <span class="required">*</span>
                    </label>
                    <input type="file" name="evidence_file" id="catat_evidence_file" accept="image/*" required style="display: none;" onchange="previewCatatImage(this)">
                    <div id="catat_dropzone" class="pengiriman-upload-dropzone" onclick="document.getElementById('catat_evidence_file').click()">
                        <div id="catat_upload_placeholder" class="pengiriman-upload-content">
                            <div class="pengiriman-upload-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                            </div>
                            <div style="margin-top: 8px;">
                                <span style="font-size: 13px; font-weight: 600; color: #042A70;">Pilih atau unggah foto bukti</span>
                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">Format JPG, PNG, atau WEBP · Maks. 5MB</div>
                            </div>
                        </div>
                        <div id="catat_image_preview_box" style="display: none; padding: 6px;">
                            <img id="catat_preview_img" src="" alt="Preview Bukti Distribusi" style="max-height: 150px; width: auto; max-width: 100%; border-radius: 8px; border: 1px solid #CBD5E1; object-fit: contain; margin: 0 auto; display: block;">
                            <div style="margin-top: 8px; font-size: 12px; color: #475569; display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <span id="catat_file_name_label" style="font-weight: 600; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                                <button type="button" onclick="event.stopPropagation(); clearCatatPreview();" style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px; color: #DC2626; background: none; border: none; font-size: 12px; font-weight: 600;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                    <span class="pengiriman-form-help">Muat makanan ke armada atau surat jalan. Format JPG, PNG, WEBP (maks. 5MB).</span>
                </div>

                {{-- Catatan Pengiriman --}}
                <div class="pengiriman-form-group">
                    <label for="catat_notes" class="pengiriman-form-label">Keterangan / Catatan Driver (Opsional)</label>
                    <textarea name="notes" id="catat_notes" rows="2" class="pengiriman-form-textarea" placeholder="Cth: Dikirim menggunakan armada box pendingin No. B 1234 CD">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="pengiriman-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModalCatat()">Batal</button>
                <button type="submit" class="btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>Simpan Pengiriman</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ==========================================================================
     2. MODAL UBAH PENGIRIMAN (PLANNED)
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalEditPengiriman" role="dialog" aria-modal="true" aria-labelledby="modalEditTitle">
    <div class="pengiriman-modal-dialog">
        <div class="pengiriman-modal-header">
            <h3 class="pengiriman-modal-title" id="modalEditTitle">Ubah Alokasi Pengiriman</h3>
            <button type="button" class="pengiriman-modal-close" onclick="closeModalEditPengiriman()" aria-label="Tutup modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="" method="POST" id="formEditPengiriman">
            @csrf
            @method('PUT')
            <div class="pengiriman-modal-body">
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 flex items-center justify-between">
                    <div>
                        <span class="text-slate-500">Batch Produksi:</span>
                        <strong class="text-slate-800 ml-1" id="edit_batch_code_label">-</strong>
                    </div>
                    <div class="text-emerald-600 font-semibold" id="edit_max_label">-</div>
                </div>

                {{-- Pilih Tujuan --}}
                <div class="pengiriman-form-group">
                    <label for="edit_destination_id" class="pengiriman-form-label">
                        Tujuan Distribusi <span class="required">*</span>
                    </label>
                    <select name="destination_id" id="edit_destination_id" class="pengiriman-form-select" required>
                        @foreach ($destinations as $dest)
                            <option value="{{ $dest->id }}">
                                {{ $dest->nama }} ({{ $dest->tipe_label }} - Kuota: {{ number_format($dest->jumlah_penerima, 0, ',', '.') }} Porsi)
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Porsi & Waktu --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="pengiriman-form-group">
                        <label for="edit_portions_sent" class="pengiriman-form-label">
                            Jumlah Porsi Dikirim <span class="required">*</span>
                        </label>
                        <input type="number" name="portions_sent" id="edit_portions_sent" class="pengiriman-form-input" min="1" required>
                    </div>

                    <div class="pengiriman-form-group">
                        <label for="edit_distributed_at" class="pengiriman-form-label">
                            Waktu Pengiriman <span class="required">*</span>
                        </label>
                        <input type="datetime-local" name="distributed_at" id="edit_distributed_at" class="pengiriman-form-input" required>
                    </div>
                </div>
            </div>

            <div class="pengiriman-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModalEditPengiriman()">Batal</button>
                <button type="submit" class="btn-primary">
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ==========================================================================
     3. MODAL TANDAI TERKIRIM (PLANNED -> SENT)
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalSentPengiriman" role="dialog" aria-modal="true" aria-labelledby="modalSentTitle">
    <div class="pengiriman-modal-dialog">
        <div class="pengiriman-modal-header">
            <h3 class="pengiriman-modal-title" id="modalSentTitle">Memberangkatkan Pengiriman</h3>
            <button type="button" class="pengiriman-modal-close" onclick="closeModalSentPengiriman()" aria-label="Tutup modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="" method="POST" enctype="multipart/form-data" id="formSentPengiriman">
            @csrf
            <div class="pengiriman-modal-body">
                <div class="p-3 bg-blue-50 border border-blue-100 rounded-xl flex items-center justify-between text-xs text-blue-900 gap-2">
                    <div>
                        <span class="text-blue-600">Batch:</span>
                        <strong class="ml-1" id="sent_batch_label">-</strong>
                    </div>
                    <div>
                        <span class="text-blue-600">Tujuan:</span>
                        <strong class="ml-1" id="sent_dest_label">-</strong>
                    </div>
                    <div>
                        <span class="text-blue-600">Porsi:</span>
                        <strong class="ml-1" id="sent_portions_label">-</strong>
                    </div>
                </div>

                <div class="pengiriman-form-group">
                    <label for="sent_distributed_at" class="pengiriman-form-label">
                        Waktu Keberangkatan Armada <span class="required">*</span>
                    </label>
                    <input type="datetime-local" name="distributed_at" id="sent_distributed_at" class="pengiriman-form-input" required>
                </div>

                <div class="pengiriman-form-group">
                    <label for="sent_evidence_file" class="pengiriman-form-label">
                        Foto Bukti Keberangkatan / Armada (Dokumentasi Penting)
                    </label>
                    <input type="file" name="evidence_file" id="sent_evidence_file" class="pengiriman-form-input" accept="image/*">
                    <span class="pengiriman-form-help">Dokumentasi armada sebelum jalan. Format JPG, PNG, WEBP (maks. 5MB).</span>
                </div>

                <div class="pengiriman-form-group">
                    <label for="sent_notes" class="pengiriman-form-label">Catatan (Opsional)</label>
                    <textarea name="notes" id="sent_notes" rows="2" class="pengiriman-form-textarea" placeholder="Cth: Berangkat tepat waktu dengan kendaraan box"></textarea>
                </div>
            </div>

            <div class="pengiriman-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModalSentPengiriman()">Batal</button>
                <button type="submit" class="btn-primary" style="background-color: #2563EB;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                    <span>Konfirmasi Berangkat</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ==========================================================================
     4. MODAL TANDAI DITERIMA (SENT -> RECEIVED)
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalReceivedPengiriman" role="dialog" aria-modal="true" aria-labelledby="modalRecvTitle">
    <div class="pengiriman-modal-dialog">
        <div class="pengiriman-modal-header">
            <h3 class="pengiriman-modal-title" id="modalRecvTitle">Bukti Penerimaan Makanan MBG</h3>
            <button type="button" class="pengiriman-modal-close" onclick="closeModalReceivedPengiriman()" aria-label="Tutup modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="" method="POST" enctype="multipart/form-data" id="formReceivedPengiriman">
            @csrf
            <div class="pengiriman-modal-body">
                {{-- Info Ringkasan Pengiriman (Spacious & Clean) --}}
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 14px 16px; margin-bottom: 18px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 36px; height: 36px; border-radius: 8px; background: #EFF6FF; color: #1D4ED8; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 21h18M3 7v14M21 7v14M6 11h12M6 15h12M9 21v-4h6v4M4 7l8-4 8 4"></path>
                                </svg>
                            </div>
                            <div>
                                <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #64748B; display: block;">Tujuan Distribusi</span>
                                <span id="recv_dest_label" style="font-size: 15px; font-weight: 700; color: #071E49;">-</span>
                            </div>
                        </div>
                    </div>

                    <div style="height: 1px; background: #E2E8F0; margin-bottom: 12px;"></div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <span style="font-size: 11.5px; color: #64748B; display: block; margin-bottom: 3px;">Kode Batch:</span>
                            <span id="recv_batch_label" class="batch-code-badge" style="font-size: 13px; font-weight: 700;">-</span>
                        </div>
                        <div>
                            <span style="font-size: 11.5px; color: #64748B; display: block; margin-bottom: 3px;">Jumlah Porsi:</span>
                            <span id="recv_portions_label" style="font-size: 14px; font-weight: 700; color: #16A34A;">-</span>
                        </div>
                    </div>
                </div>

                <div class="pengiriman-form-group">
                    <label for="recv_nama_penerima" class="pengiriman-form-label">
                        Nama Penerima di Lokasi MBG <span class="required text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_penerima" id="recv_nama_penerima" class="pengiriman-form-input" placeholder="Cth: Bpk. Bambang (Kepala Sekolah) / Ibu Siti" required>
                    <span class="pengiriman-form-help">Nama perwakilan / guru / petugas penerima makanan di lokasi tujuan.</span>
                </div>

                <div class="pengiriman-form-group">
                    <label class="pengiriman-form-label">
                        Foto Bukti Serah Terima / Dokumentasi <span class="required" style="color: #DC2626;">*</span>
                    </label>

                    {{-- Hidden Real File Input --}}
                    <input type="file" name="evidence_file" id="recv_evidence_file" accept="image/*" required style="display: none;" onchange="previewReceivedImage(this)">

                    {{-- Visual Upload Dropzone --}}
                    <div id="recv_dropzone" class="pengiriman-upload-dropzone" onclick="document.getElementById('recv_evidence_file').click()">
                        <div id="recv_upload_placeholder" class="pengiriman-upload-content">
                            <div class="pengiriman-upload-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                            </div>
                            <div style="margin-top: 8px;">
                                <span style="font-size: 13.5px; font-weight: 600; color: #042A70;">Pilih atau unggah foto bukti (Wajib)</span>
                                <div style="font-size: 11.5px; color: #64748B; margin-top: 2px;">Format JPG, PNG, atau WEBP · Maks. 5MB</div>
                            </div>
                        </div>

                        {{-- Preview Box saat foto dipilih --}}
                        <div id="recv_image_preview_box" style="display: none; padding: 6px;">
                            <img id="recv_preview_img" src="" alt="Preview Bukti Penerimaan" style="max-height: 160px; width: auto; max-width: 100%; border-radius: 8px; border: 1px solid #CBD5E1; object-fit: contain; margin: 0 auto; display: block;">
                            <div style="margin-top: 8px; font-size: 12px; color: #475569; display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <span id="recv_file_name_label" style="font-weight: 600; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                                <button type="button" onclick="event.stopPropagation(); clearReceivedPreview();" style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px; color: #DC2626; background: none; border: none; font-size: 12px; font-weight: 600;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                    <span class="pengiriman-form-help">Foto serah terima makanan kepada pihak sekolah/posyandu (Dokumentasi penting MBG).</span>
                </div>

                <div class="pengiriman-form-group">
                    <label for="recv_notes" class="pengiriman-form-label">Catatan Penerimaan (Opsional)</label>
                    <textarea name="notes" id="recv_notes" rows="2" class="pengiriman-form-textarea" placeholder="Cth: Diterima lengkap, kondisi hangat dan kemasan rapi"></textarea>
                </div>
            </div>

            <div class="pengiriman-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModalReceivedPengiriman()">Batal</button>
                <button type="submit" class="btn-primary" style="background-color: #16A34A;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>Simpan & Tandai Diterima</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ==========================================================================
     5. MODAL BATALKAN PENGIRIMAN (PLANNED -> CANCELLED)
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalCancelPengiriman" role="dialog" aria-modal="true" aria-labelledby="modalCancelTitle">
    <div class="pengiriman-modal-dialog">
        <div class="pengiriman-modal-header">
            <h3 class="pengiriman-modal-title text-red-600" id="modalCancelTitle">Batalkan Rencana Pengiriman</h3>
            <button type="button" class="pengiriman-modal-close" onclick="closeModalCancelPengiriman()" aria-label="Tutup modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="" method="POST" id="formCancelPengiriman">
            @csrf
            <div class="pengiriman-modal-body">
                <div class="p-3 bg-red-50 border border-red-100 rounded-xl text-xs text-red-800">
                    <div>Membatalkan alokasi pengiriman batch <strong id="cancel_batch_label">-</strong> ke <strong id="cancel_dest_label">-</strong></div>
                    <div class="mt-1 text-slate-500">Porsi dari pengiriman ini akan otomatis dikembalikan ke sisa kuota batch terkait.</div>
                </div>

                <div class="pengiriman-form-group">
                    <label for="cancellation_reason" class="pengiriman-form-label">
                        Alasan Pembatalan <span class="required">*</span>
                    </label>
                    <textarea name="cancellation_reason" id="cancellation_reason" rows="3" class="pengiriman-form-textarea" placeholder="Jelaskan alasan pembatalan (minimal 5 karakter)..." required></textarea>
                </div>
            </div>

            <div class="pengiriman-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModalCancelPengiriman()">Kembali</button>
                <button type="submit" class="btn-primary" style="background-color: #DC2626;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <span>Ya, Batalkan Pengiriman</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ==========================================================================
     6. SLIDE-OVER DRAWER DETAIL PENGIRIMAN
     ========================================================================== --}}
<div class="pengiriman-drawer-backdrop" id="drawerDetailPengiriman" onclick="if(event.target === this) closeDrawerDetailPengiriman()">
    <div class="pengiriman-drawer-dialog">
        <div class="pengiriman-drawer-header">
            <div class="drawer-header-info">
                <h3 class="pengiriman-drawer-title">Detail Pengiriman</h3>
                <span class="drawer-shipment-id" id="drawer_shipment_id">#KRM-0000</span>
            </div>
            <div class="drawer-header-actions">
                <span id="drawer_status_badge" class="badge-status badge-planned">
                    <span class="status-dot"></span>
                    <span id="drawer_status_text">Direncanakan</span>
                </span>
                <button type="button" class="pengiriman-drawer-close" onclick="closeDrawerDetailPengiriman()" aria-label="Tutup drawer">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Loading Indicator --}}
        <div id="drawer_loading" class="drawer-loading-state">
            <svg class="animate-spin h-8 w-8 text-[#071E49]" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="drawer-loading-text">Memuat data pengiriman...</span>
        </div>

        {{-- Drawer Content --}}
        <div class="pengiriman-drawer-body" id="drawer_content" style="display: none;">
            {{-- Timeline 3 Tahap --}}
            <div class="pengiriman-timeline">
                <div class="timeline-step" id="timeline_step_1">
                    <div class="timeline-node">1</div>
                    <span class="timeline-label">Direncanakan</span>
                </div>
                <div class="timeline-step" id="timeline_step_2">
                    <div class="timeline-node">2</div>
                    <span class="timeline-label">Dalam Kirim</span>
                </div>
                <div class="timeline-step" id="timeline_step_3">
                    <div class="timeline-node">3</div>
                    <span class="timeline-label">Diterima</span>
                </div>
            </div>

            {{-- Card Info Tujuan --}}
            <div class="drawer-detail-card">
                <div class="drawer-card-header-row">
                    <span class="drawer-card-eyebrow">Lokasi Tujuan</span>
                    <span class="drawer-type-badge" id="drawer_dest_type">-</span>
                </div>
                <div class="drawer-card-title" id="drawer_dest_name">-</div>
                <div class="drawer-address-row">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="drawer-address-icon">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span id="drawer_dest_address">-</span>
                </div>
                <div class="drawer-target-row" id="drawer_dest_target">- Porsi Target</div>
            </div>

            {{-- Card Info Batch & Porsi --}}
            <div class="drawer-detail-card">
                <div class="drawer-card-header-row">
                    <span class="drawer-card-eyebrow">Batch Produksi</span>
                    <span class="drawer-batch-code-pill" id="drawer_batch_code">-</span>
                </div>
                <div class="drawer-card-subtitle" id="drawer_menu_name">-</div>

                <div class="drawer-porsi-highlight">
                    <span class="drawer-porsi-label">Porsi Dikirimkan</span>
                    <strong class="drawer-porsi-value" id="drawer_portions_sent">- Porsi</strong>
                </div>

                {{-- Progress Bar Kuota Batch --}}
                <div class="drawer-progress-section">
                    <div class="drawer-progress-header">
                        <span>Alokasi Batch</span>
                        <span id="drawer_batch_pct" class="drawer-progress-pct">0%</span>
                    </div>
                    <div class="drawer-progress-track">
                        <div id="drawer_batch_progress_bar" class="drawer-progress-fill" style="width: 0%;"></div>
                    </div>
                    <div class="drawer-batch-stats-grid">
                        <div class="drawer-batch-stat-pill">
                            <span>Target</span>
                            <b id="drawer_batch_target">-</b>
                        </div>
                        <div class="drawer-batch-stat-pill">
                            <span>Hasil</span>
                            <b id="drawer_batch_actual">-</b>
                        </div>
                        <div class="drawer-batch-stat-pill">
                            <span>Teralokasi</span>
                            <b id="drawer_batch_allocated">-</b>
                        </div>
                        <div class="drawer-batch-stat-pill">
                            <span>Sisa</span>
                            <b id="drawer_batch_sisa" class="is-emerald">-</b>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Info Petugas & Waktu --}}
            <div class="drawer-meta-grid">
                <div class="drawer-meta-card">
                    <span class="drawer-meta-label">Petugas Pencatat</span>
                    <strong class="drawer-meta-value" id="drawer_recorder_name">-</strong>
                </div>
                <div class="drawer-meta-card">
                    <span class="drawer-meta-label">Waktu Berangkat</span>
                    <strong class="drawer-meta-value" id="drawer_distributed_at">-</strong>
                </div>
                <div class="drawer-meta-card">
                    <span class="drawer-meta-label">Waktu Dibuat</span>
                    <strong class="drawer-meta-value" id="drawer_created_at">-</strong>
                </div>
            </div>

            {{-- Galeri Foto Bukti --}}
            <div class="drawer-evidence-section">
                <span class="drawer-card-eyebrow">Foto Bukti Pengiriman</span>
                <div id="drawer_evidences_list" class="evidence-gallery-grid"></div>
                <div id="drawer_no_evidence" class="drawer-no-evidence" style="display: none;">
                    Belum ada bukti foto yang diunggah untuk pengiriman ini.
                </div>
            </div>
        </div>

        {{-- Drawer Footer Actions --}}
        <div class="pengiriman-drawer-footer">
            <button type="button" class="btn-act btn-act-detail" onclick="closeDrawerDetailPengiriman()">Tutup</button>
            <div id="drawer_footer_actions" class="drawer-footer-actions-group"></div>
        </div>
    </div>
</div>

{{-- ==========================================================================
     7. MODAL WARNING VALIDASI FORM PENGIRIMAN
     ========================================================================== --}}
<div class="pengiriman-modal-backdrop" id="modalPengirimanWarning" style="z-index: 10090;" onclick="if(event.target === this) closePengirimanWarning()">
    <div class="pengiriman-modal-dialog" style="max-width: 440px; text-align: center;">
        <div style="padding: 24px 22px 20px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; background: #FEF3C7; color: #D97706;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <h3 id="pengirimanWarningTitle" style="margin: 0 0 6px; font-size: 16px; font-weight: 700; color: #071E49;">Data Belum Lengkap</h3>
            <p id="pengirimanWarningMessage" style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;"></p>
            <div id="pengirimanWarningDetails" style="display: none; margin-top: 12px; text-align: left; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #92400E; max-height: 160px; overflow-y: auto;"></div>
        </div>
        <div style="padding: 12px 20px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: center;">
            <button type="button" class="btn-primary" style="padding: 8px 24px; font-size: 13px;" onclick="closePengirimanWarning()">Mengerti</button>
        </div>
    </div>
</div>

