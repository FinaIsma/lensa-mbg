<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Daftar Akun SPPG - Lensa MBG</title>
        @vite(['resources/css/auth/register.css', 'resources/js/auth/register.js'])
    </head>

    <body style="background-image: url('{{ asset('images/Background.png') }}');">
        <header class="header">
            <div class="logo-left">
                <a href="{{ route('login') }}" title="Kembali ke Login" style="display: inline-flex; align-items: center; gap: 12px; text-decoration: none;">
                    <img src="{{ asset('images/logo-trimmed.png') }}" alt="Logo Lensa MBG" style="height: 48px; width: auto; object-fit: contain;">
                    <div style="display: flex; flex-direction: column; text-align: left;">
                        <span style="font-size: 20px; font-weight: 700; color: #071E49; line-height: 1.15; letter-spacing: -0.02em;">Lensa MBG</span>
                        <span style="font-size: 11.5px; font-weight: 500; color: #475569; line-height: 1.3; margin-top: 2px;">Sistem Transparansi &amp; Keterlacakan MBG</span>
                    </div>
                </a>
            </div>
            <div class="logo-right">
                <img src="{{ asset('images/LogoBGN.png') }}" alt="Logo Badan Gizi Nasional">
            </div>
        </header>

        <main class="register-wrapper">
            <div class="register-card">
                <a href="{{ route('login') }}" class="btn-back-login" aria-label="Kembali ke halaman login" title="Kembali ke Login">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </a>

                <h1 class="register-title">Daftar Akun</h1>
                <p class="register-subtitle">Lengkapi data untuk membuat akun SPPG.</p>

                <div id="alert_general" class="alert-error" style="{{ $errors->has('general') ? '' : 'display: none;' }}">
                    {{ $errors->first('general') }}
                </div>

                <form id="registerForm" action="{{ route('register.process') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <h2 class="form-section-title">Data Akun Kepala SPPG</h2>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Masukkan Nama Lengkap" required>
                            </div>
                            <div class="error" id="error_nama_lengkap">@error('nama_lengkap') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                    <polyline points="3,7 12,13 21,7"></polyline>
                                </svg>
                                <input type="email" id="email" name="email" value="{{ $errors->has('email') ? '' : old('email') }}" placeholder="Masukkan Email" autocomplete="email" required>
                            </div>
                            <div class="error" id="error_email">@error('email') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="no_telepon">No Telepon <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                <input type="tel" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxx" required>
                            </div>
                            <div class="error" id="error_no_telepon">@error('no_telepon') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                                </svg>
                                <input type="password" id="password" name="password" placeholder="Masukkan Password" required>
                                <button type="button" class="password-toggle" onclick="toggleRegisterPassword('password', 'eyeIconPassword')" aria-label="Tampilkan password">
                                    <svg id="eyeIconPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <div class="error" id="error_password">@error('password') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Konfirmasi Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                                <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                            </svg>
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Masukkan Konfirmasi Password" required>
                            <button type="button" class="password-toggle" onclick="toggleRegisterPassword('password_confirmation', 'eyeIconConfirm')" aria-label="Tampilkan password">
                                <svg id="eyeIconConfirm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="error" id="error_password_confirmation">@error('password_confirmation') {{ $message }} @enderror</div>
                    </div>

                    <h2 class="form-section-title">Data Akun Staff SPPG</h2>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="staff_nama_lengkap">Nama Lengkap <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <input type="text" id="staff_nama_lengkap" name="staff_nama_lengkap" value="{{ old('staff_nama_lengkap') }}" placeholder="Masukkan Nama Lengkap" required>
                            </div>
                            <div class="error" id="error_staff_nama_lengkap">@error('staff_nama_lengkap') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="staff_email">Email <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                    <polyline points="3,7 12,13 21,7"></polyline>
                                </svg>
                                <input type="email" id="staff_email" name="staff_email" value="{{ $errors->has('staff_email') ? '' : old('staff_email') }}" placeholder="Masukkan Email" autocomplete="email" required>
                            </div>
                            <div class="error" id="error_staff_email">@error('staff_email') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="staff_no_telepon">No Telepon <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                <input type="tel" id="staff_no_telepon" name="staff_no_telepon" value="{{ old('staff_no_telepon') }}" placeholder="08xxxxxxxxx" required>
                            </div>
                            <div class="error" id="error_staff_no_telepon">@error('staff_no_telepon') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="staff_password">Password <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                                </svg>
                                <input type="password" id="staff_password" name="staff_password" placeholder="Masukkan Password" required>
                                <button type="button" class="password-toggle" onclick="toggleRegisterPassword('staff_password', 'eyeIconStaffPassword')" aria-label="Tampilkan password">
                                    <svg id="eyeIconStaffPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <div class="error" id="error_staff_password">@error('staff_password') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="staff_password_confirmation">Konfirmasi Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                                <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                            </svg>
                            <input type="password" id="staff_password_confirmation" name="staff_password_confirmation" placeholder="Masukkan Konfirmasi Password" required>
                            <button type="button" class="password-toggle" onclick="toggleRegisterPassword('staff_password_confirmation', 'eyeIconStaffConfirm')" aria-label="Tampilkan password">
                                <svg id="eyeIconStaffConfirm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="error" id="error_staff_password_confirmation">@error('staff_password_confirmation') {{ $message }} @enderror</div>
                    </div>

                    <h2 class="form-section-title">Data SPPG</h2>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="nama_sppg">Nama SPPG <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                                    <line x1="9" y1="22" x2="9" y2="2"></line>
                                    <line x1="15" y1="22" x2="15" y2="2"></line>
                                </svg>
                                <input type="text" id="nama_sppg" name="nama_sppg" value="{{ old('nama_sppg') }}" placeholder="Masukkan Nama SPPG" required>
                            </div>
                            <div class="error" id="error_nama_sppg">@error('nama_sppg') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="alamat_sppg">Alamat SPPG <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <input type="text" id="alamat_sppg" name="alamat_sppg" value="{{ old('alamat_sppg') }}" placeholder="Masukkan Alamat SPPG" required>
                            </div>
                            <div class="error" id="error_alamat_sppg">@error('alamat_sppg') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="grid-3">
                        <div class="form-group">
                            <label for="provinsi">Provinsi <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <select id="provinsi" name="provinsi" data-old="{{ old('provinsi') }}" required>
                                    <option value="">Pilih Provinsi</option>
                                </select>
                                <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                            <div class="error" id="error_provinsi">@error('provinsi') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="kabupaten_kota">Kabupaten / Kota <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <select id="kabupaten_kota" name="kabupaten_kota" data-old="{{ old('kabupaten_kota') }}" disabled required>
                                    <option value="">Pilih Kabupaten/Kota</option>
                                </select>
                                <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                            <div class="error" id="error_kabupaten_kota">@error('kabupaten_kota') {{ $message }} @enderror</div>
                        </div>

                        <div class="form-group">
                            <label for="kecamatan">Kecamatan <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <select id="kecamatan" name="kecamatan" data-old="{{ old('kecamatan') }}" disabled required>
                                    <option value="">Pilih Kecamatan</option>
                                </select>
                                <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                            <div class="error" id="error_kecamatan">@error('kecamatan') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <h2 class="form-section-title">Upload Dokumen</h2>

                    <div class="upload-grid">

                        <div class="upload-card">
                            <div class="upload-card-header">
                                <div class="upload-title">KTP Penanggung Jawab <span class="required">*</span></div>
                                <div class="upload-desc">e-KTP asli penanggung jawab</div>
                            </div>
                            <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg,image/png" style="display: none;" required>
                            <div class="upload-dropzone" id="dropzone_ktp">
                                <div class="dropzone-default">
                                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="12" y2="12"></line>
                                        <line x1="15" y1="15" x2="12" y2="12"></line>
                                    </svg>
                                    <div class="upload-action-text">Klik untuk unggah</div>
                                    <div class="upload-format-text">Format: JPG,PNG • Maks. 5 MB</div>
                                </div>
                                <div class="file-preview-area" id="preview_ktp"></div>
                            </div>
                            <div class="error" id="error_foto_ktp">@error('foto_ktp') {{ $message }} @enderror</div>
                        </div>

                        <div class="upload-card">
                            <div class="upload-card-header">
                                <div class="upload-title">Foto Kantor SPPG <span class="required">*</span></div>
                                <div class="upload-desc">Foto tampak depan kantor SPPG</div>
                            </div>
                            <input type="file" id="foto_kantor_sppg" name="foto_kantor_sppg" accept="image/jpeg,image/png" style="display: none;" required>
                            <div class="upload-dropzone" id="dropzone_kantor">
                                <div class="dropzone-default">
                                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                    <div class="upload-action-text">Klik untuk unggah</div>
                                    <div class="upload-format-text">Format: JPG,PNG • Maks. 5 MB</div>
                                </div>
                                <div class="file-preview-area" id="preview_kantor"></div>
                            </div>
                            <div class="error" id="error_foto_kantor_sppg">@error('foto_kantor_sppg') {{ $message }} @enderror</div>
                        </div>

                        <div class="upload-card">
                            <div class="upload-card-header">
                                <div class="upload-title">Surat Resmi / SK <span class="required">*</span></div>
                                <div class="upload-desc">Surat resmi instansi terkait</div>
                            </div>
                            <input type="file" id="foto_surat_resmi" name="foto_surat_resmi" accept=".pdf,image/jpeg,image/png" style="display: none;" required>
                            <div class="upload-dropzone" id="dropzone_surat">
                                <div class="dropzone-default">
                                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="12" y2="12"></line>
                                        <line x1="15" y1="15" x2="12" y2="12"></line>
                                    </svg>
                                    <div class="upload-action-text">Klik untuk unggah</div>
                                    <div class="upload-format-text">Format: PDF,JPG • Maks. 5 MB</div>
                                </div>
                                <div class="file-preview-area" id="preview_surat"></div>
                            </div>
                            <div class="error" id="error_foto_surat_resmi">@error('foto_surat_resmi') {{ $message }} @enderror</div>
                        </div>
                    </div>

                    <div class="terms-wrapper">
                        <input type="checkbox" id="syarat_ketentuan" name="syarat_ketentuan" class="terms-checkbox" value="1" {{ old('syarat_ketentuan') ? 'checked' : '' }} required>
                        <label for="syarat_ketentuan" class="terms-label">
                            Saya menyetujui <a href="javascript:void(0)" id="btnOpenTerms" class="terms-link">syarat dan ketentuan</a> yang berlaku
                        </label>
                    </div>
                    <div class="error" id="error_syarat_ketentuan" style="margin-top: -16px; margin-bottom: 16px;">@error('syarat_ketentuan') {{ $message }} @enderror</div>

                    <button type="submit" id="submitBtn" class="register-button" {{ old('syarat_ketentuan') ? '' : 'disabled' }}>Daftar</button>

                    <div class="bottom-link">
                        Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
                    </div>
                </form>
            </div>
        </main>

        <!-- Pop-up Modal Syarat & Ketentuan Layanan Dapur SPPG -->
        <div id="termsModal" class="modal-overlay" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="termsModalTitle">
            <div class="modal-container">
                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <div class="modal-badge">Badan Gizi Nasional RI</div>
                        <h3 id="termsModalTitle" class="modal-title">Syarat & Ketentuan Pendaftaran Dapur SPPG</h3>
                        <p class="modal-subtitle">Harap baca dan pahami seluruh komitmen kepatuhan sebelum mendaftar.</p>
                    </div>
                    <button type="button" class="modal-close-btn" id="btnCloseTerms" aria-label="Tutup Modal">&times;</button>
                </div>

                <div class="modal-body custom-scrollbar">
                    <div class="terms-section">
                        <h4>1. Keabsahan Data & Dokumen Legalitas</h4>
                        <p>Pendaftar menyatakan dengan sesungguhnya bahwa seluruh data profil, identitas e-KTP Penanggung Jawab, kontak aktif, alamat fasilitas dapur, dan dokumen legalitas/SK yang diunggah adalah sah, asli, mutakhir, serta dapat dipertanggungjawabkan di hadapan hukum Republik Indonesia.</p>
                    </div>

                    <div class="terms-section">
                        <h4>2. Standar Higienitas & Keamanan Pangan (Food Safety)</h4>
                        <p>Dapur SPPG berkewajiban mematuhi standar sanitasi ketat yang ditetapkan Badan Gizi Nasional (BGN), mencakup:</p>
                        <ul>
                            <li>Penggunaan wadah dan baki saji bersertifikasi <em>food-grade 304 (stainless steel)</em>.</li>
                            <li>Penyaringan air bersih pengolahan dan sanitasi menggunakan membran filter higienis.</li>
                            <li>Pemasakan matang sempurna dengan suhu inti masakan minimal 75&deg;C untuk eliminasi cemaran mikroba.</li>
                            <li>Pemeriksaan uji sensoris harian (organoleptik rasa, aroma, warna, dan tekstur) sebelum makanan didistribusikan.</li>
                        </ul>
                    </div>

                    <div class="terms-section">
                        <h4>3. Penyerapan Bahan Baku dari Produsen Pangan Lokal</h4>
                        <p>SPPG berkomitmen memprioritaskan penyerapan bahan pangan bergizi (beras, sayuran segar, protein hewani/nabati, dan buah lokal) dari kelompok tani, koperasi, serta UMKM daerah sekitar dengan tata kelola penyimpanan <em>First Expired, First Out (FEFO)</em>.</p>
                    </div>

                    <div class="terms-section">
                        <h4>4. Keterbukaan Informasi & Audit Digital Publik (Lensa MBG)</h4>
                        <p>SPPG menyetujui bahwa seluruh catatan nomor batch produksi, takaran gizi teruji, waktu keberangkatan distribusi armada, dan bukti foto serah terima di sekolah sasaran akan dipublikasikan secara transparan kepada masyarakat melalui portal publik <strong>Lensa MBG</strong>.</p>
                    </div>

                    <div class="terms-section">
                        <h4>5. Integritas Akun & Tanggung Jawab Petugas</h4>
                        <p>Kepala SPPG dan Staf Operasional bertanggung jawab penuh menjaga kerahasiaan kredensial akses akun masing-masing, serta tidak memindahtangankan otorisasi pencatatan data kepada pihak ketiga yang tidak berwenang.</p>
                    </div>

                    <div class="terms-section">
                        <h4>6. Penonaktifan & Sanksi Operasional</h4>
                        <p>Badan Gizi Nasional berhak melakukan verifikasi lapangan sewaktu-waktu, membekukan akun, hingga mencabut izin operasional penyaluran makanan bilamana ditemukan indikasi manipulasi data, kelalaian mutu gizi, atau pelanggaran ketentuan hukum yang berlaku.</p>
                    </div>
                </div>

                <div class="modal-footer">
                    <div class="modal-footer-note">
                        Dengan menekan tombol setuju, Anda menyatakan tunduk pada seluruh ketentuan di atas.
                    </div>
                    <div class="modal-footer-actions">
                        <button type="button" class="btn-modal-cancel" id="btnCancelTerms">Batal</button>
                        <button type="button" class="btn-modal-agree" id="btnAgreeTerms">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>Saya Mengerti & Setujui</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
