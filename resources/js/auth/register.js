const REGION_API_BASE = 'https://emsifa.github.io/api-wilayah-indonesia/api';

const FALLBACK_PROVINCES = [
    { id: '11', name: 'ACEH' },
    { id: '12', name: 'SUMATERA UTARA' },
    { id: '13', name: 'SUMATERA BARAT' },
    { id: '14', name: 'RIAU' },
    { id: '15', name: 'JAMBI' },
    { id: '16', name: 'SUMATERA SELATAN' },
    { id: '17', name: 'BENGKULU' },
    { id: '18', name: 'LAMPUNG' },
    { id: '19', name: 'KEPULAUAN BANGKA BELITUNG' },
    { id: '21', name: 'KEPULAUAN RIAU' },
    { id: '31', name: 'DKI JAKARTA' },
    { id: '32', name: 'JAWA BARAT' },
    { id: '33', name: 'JAWA TENGAH' },
    { id: '34', name: 'DI YOGYAKARTA' },
    { id: '35', name: 'JAWA TIMUR' },
    { id: '36', name: 'BANTEN' },
    { id: '51', name: 'BALI' },
    { id: '52', name: 'NUSA TENGGARA BARAT' },
    { id: '53', name: 'NUSA TENGGARA TIMUR' },
    { id: '61', name: 'KALIMANTAN BARAT' },
    { id: '62', name: 'KALIMANTAN TENGAH' },
    { id: '63', name: 'KALIMANTAN SELATAN' },
    { id: '64', name: 'KALIMANTAN TIMUR' },
    { id: '65', name: 'KALIMANTAN UTARA' },
    { id: '71', name: 'SULAWESI UTARA' },
    { id: '72', name: 'SULAWESI TENGAH' },
    { id: '73', name: 'SULAWESI SELATAN' },
    { id: '74', name: 'SULAWESI TENGGARA' },
    { id: '75', name: 'GORONTALO' },
    { id: '76', name: 'SULAWESI BARAT' },
    { id: '81', name: 'MALUKU' },
    { id: '82', name: 'MALUKU UTARA' },
    { id: '91', name: 'PAPUA BARAT' },
    { id: '92', name: 'PAPUA' },
    { id: '93', name: 'PAPUA SELATAN' },
    { id: '94', name: 'PAPUA TENGAH' },
    { id: '95', name: 'PAPUA PEGUNUNGAN' },
    { id: '96', name: 'PAPUA BARAT DAYA' }
];

document.addEventListener('DOMContentLoaded', () => {
    initWilayahDropdowns();
    initFileUploads();
    initEmailLiveCheck();
    initPasswordMatchCheck();
    initTermsAgreement();
    initAjaxFormSubmission();
    initInputClearErrorListeners();
});

window.toggleRegisterPassword = function (inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = `
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
        `;
    } else {
        input.type = 'password';
        icon.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        `;
    }
};

function initWilayahDropdowns() {
    const provSelect = document.getElementById('provinsi');
    const kabSelect = document.getElementById('kabupaten_kota');
    const kecSelect = document.getElementById('kecamatan');

    if (!provSelect || !kabSelect || !kecSelect) return;

    const oldProv = provSelect.dataset.old || '';
    const oldKab = kabSelect.dataset.old || '';
    const oldKec = kecSelect.dataset.old || '';

    provSelect.innerHTML = '<option value="">Memuat data provinsi...</option>';
    
    fetch('/api/wilayah/provinces')
        .then(res => res.json())
        .then(provinces => populateProvinces(provinces))
        .catch(() => {
            fetch('https://emsifa.github.io/api-wilayah-indonesia/api/provinces.json')
                .then(res => res.json())
                .then(provinces => populateProvinces(provinces))
                .catch(() => populateProvinces(FALLBACK_PROVINCES));
        });

    function populateProvinces(provinces) {
        provSelect.innerHTML = '<option value="">Pilih Provinsi</option>';
        const list = Array.isArray(provinces) ? provinces : (provinces.value || []);
        list.forEach(p => {
            const opt = document.createElement('option');
            opt.value = formatTitleCase(p.name);
            opt.dataset.id = p.id;
            opt.textContent = formatTitleCase(p.name);
            opt.title = opt.textContent;
            if (oldProv && (p.name.toUpperCase() === oldProv.toUpperCase() || opt.value === oldProv)) {
                opt.selected = true;
            }
            provSelect.appendChild(opt);
        });

        provSelect.title = provSelect.value || 'Pilih Provinsi';
        if (provSelect.value) {
            handleProvinceChange();
        }
    }

    provSelect.addEventListener('change', () => {
        provSelect.title = provSelect.value || 'Pilih Provinsi';
        handleProvinceChange();
    });
    
    kabSelect.addEventListener('change', () => {
        kabSelect.title = kabSelect.value || 'Pilih Kab/Kota';
        handleKabupatenChange();
    });

    kecSelect.addEventListener('change', () => {
        kecSelect.title = kecSelect.value || 'Pilih Kecamatan';
    });

    function handleProvinceChange() {
        const selectedOption = provSelect.options[provSelect.selectedIndex];
        const provId = selectedOption ? selectedOption.dataset.id : null;

        kabSelect.innerHTML = '<option value="">Pilih Kab/Kota</option>';
        kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
        kabSelect.disabled = true;
        kecSelect.disabled = true;

        if (!provId) return;

        kabSelect.disabled = false;
        kabSelect.innerHTML = '<option value="">Memuat Kab/Kota...</option>';

        fetch(`/api/wilayah/regencies/${provId}`)
            .then(res => res.json())
            .then(regencies => {
                const list = Array.isArray(regencies) ? regencies : (regencies.value || []);
                if (list.length === 0) throw new Error('Empty');
                renderRegencies(list);
            })
            .catch(() => {
                fetch(`https://emsifa.github.io/api-wilayah-indonesia/api/regencies/${provId}.json`)
                    .then(res => res.json())
                    .then(regencies => {
                        const list = Array.isArray(regencies) ? regencies : (regencies.value || []);
                        renderRegencies(list);
                    })
                    .catch(err => {
                        console.error('Error fetching regencies:', err);
                        kabSelect.innerHTML = '<option value="">Gagal memuat kota</option>';
                    });
            });

        function renderRegencies(regencies) {
            kabSelect.innerHTML = '<option value="">Pilih Kab/Kota</option>';
            const list = Array.isArray(regencies) ? regencies : (regencies.value || []);
            list.forEach(r => {
                const opt = document.createElement('option');
                opt.value = formatTitleCase(r.name);
                opt.dataset.id = r.id;
                opt.textContent = formatTitleCase(r.name);
                opt.title = opt.textContent;
                if (oldKab && (r.name.toUpperCase() === oldKab.toUpperCase() || opt.value === oldKab)) {
                    opt.selected = true;
                }
                kabSelect.appendChild(opt);
            });

            kabSelect.title = kabSelect.value || 'Pilih Kab/Kota';
            if (kabSelect.value) {
                handleKabupatenChange();
            }
        }
    }

    function handleKabupatenChange() {
        const selectedOption = kabSelect.options[kabSelect.selectedIndex];
        const regencyId = selectedOption ? selectedOption.dataset.id : null;

        kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
        kecSelect.disabled = true;

        if (!regencyId) return;

        kecSelect.disabled = false;
        kecSelect.innerHTML = '<option value="">Memuat Kecamatan...</option>';

        fetch(`/api/wilayah/districts/${regencyId}`)
            .then(res => res.json())
            .then(districts => {
                const list = Array.isArray(districts) ? districts : (districts.value || []);
                if (list && list.length > 0) {
                    renderDistricts(list);
                } else {
                    throw new Error('Local API returned empty');
                }
            })
            .catch(() => {
                fetch(`https://emsifa.github.io/api-wilayah-indonesia/api/districts/${regencyId}.json`)
                    .then(res => res.json())
                    .then(districts => {
                        const list = Array.isArray(districts) ? districts : (districts.value || []);
                        if (list && list.length > 0) {
                            renderDistricts(list);
                        } else {
                            throw new Error('CDN returned empty');
                        }
                    })
                    .catch(() => {
                        fetch(`https://kanglerian.github.io/api-wilayah-indonesia/api/districts/${regencyId}.json`)
                            .then(res => res.json())
                            .then(districts => {
                                const list = Array.isArray(districts) ? districts : (districts.value || []);
                                renderDistricts(list);
                            })
                            .catch(err => {
                                console.error('Error fetching districts:', err);
                                kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                            });
                    });
            });

        function renderDistricts(districts) {
            kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
            const list = Array.isArray(districts) ? districts : (districts.value || []);
            list.forEach(d => {
                const opt = document.createElement('option');
                opt.value = formatTitleCase(d.name);
                opt.dataset.id = d.id;
                opt.textContent = formatTitleCase(d.name);
                opt.title = opt.textContent;
                if (oldKec && (d.name.toUpperCase() === oldKec.toUpperCase() || opt.value === oldKec)) {
                    opt.selected = true;
                }
                kecSelect.appendChild(opt);
            });

            kecSelect.title = kecSelect.value || 'Pilih Kecamatan';
        }
    }
}

function initFileUploads() {
    const uploadCards = [
        { id: 'foto_ktp', dropzoneId: 'dropzone_ktp', previewId: 'preview_ktp' },
        { id: 'foto_kantor_sppg', dropzoneId: 'dropzone_kantor', previewId: 'preview_kantor' },
        { id: 'foto_surat_resmi', dropzoneId: 'dropzone_surat', previewId: 'preview_surat' }
    ];

    uploadCards.forEach(item => {
        const fileInput = document.getElementById(item.id);
        const dropzone = document.getElementById(item.dropzoneId);
        const preview = document.getElementById(item.previewId);

        if (!fileInput || !dropzone) return;

        dropzone.addEventListener('click', () => fileInput.click());

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropzone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropzone.classList.remove('dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                updateFileDisplay(fileInput, dropzone, preview);
                clearFieldError(item.id);
            }
        });

        fileInput.addEventListener('change', () => {
            updateFileDisplay(fileInput, dropzone, preview);
            clearFieldError(item.id);
        });
    });

    function updateFileDisplay(input, dropzone, preview) {
        if (!input.files || !input.files[0]) {
            input.value = '';
            dropzone.classList.remove('has-file');
            if (preview) preview.innerHTML = '';
            return;
        }

        const file = input.files[0];
        const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);

        if (file.size > 5 * 1024 * 1024) {
            alert(`Ukuran file ${file.name} melebihi 5 MB (${sizeInMB} MB). Harap pilih file yang lebih kecil.`);
            input.value = '';
            dropzone.classList.remove('has-file');
            if (preview) preview.innerHTML = '';
            return;
        }

        const isImage = file.type.startsWith('image/') || /\.(jpe?g|png)$/i.test(file.name);
        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

        if (isImage) {
            const reader = new FileReader();
            reader.onload = (e) => {
                renderPreview(e.target.result, true);
            };
            reader.readAsDataURL(file);
        } else {
            renderPreview(null, false);
        }

        function renderPreview(imageSrc, isImg) {
            dropzone.classList.add('has-file');
            if (!preview) return;

            let mediaHtml = '';
            if (isImg && imageSrc) {
                mediaHtml = `<img src="${imageSrc}" alt="Preview" class="preview-thumb-img">`;
            } else if (isPdf) {
                mediaHtml = `
                    <div class="preview-pdf-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </div>
                `;
            }

            preview.innerHTML = `
                <div class="preview-container">
                    <button type="button" class="preview-remove-btn" title="Hapus file" aria-label="Hapus file">&times;</button>
                    ${mediaHtml}
                    <div class="preview-info">
                        <span class="preview-filename" title="${file.name}">${file.name}</span>
                        <span class="preview-filesize">${sizeInMB} MB</span>
                        <span class="preview-change-btn">Ganti File</span>
                    </div>
                </div>
            `;

            const removeBtn = preview.querySelector('.preview-remove-btn');
            if (removeBtn) {
                removeBtn.addEventListener('click', (ev) => {
                    ev.stopPropagation();
                    input.value = '';
                    dropzone.classList.remove('has-file');
                    preview.innerHTML = '';
                });
            }
        }
    }
}

function initEmailLiveCheck() {
    setupEmailCheck('email', 'error_email', 'staff_email');
    setupEmailCheck('staff_email', 'error_staff_email', 'email');

    function setupEmailCheck(inputId, errorId, otherInputId) {
        const input = document.getElementById(inputId);
        const error = document.getElementById(errorId);
        const otherInput = document.getElementById(otherInputId);
        if (!input) return;

        let debounceTimer;

        input.addEventListener('blur', () => {
            validateEmail(input.value.trim());
        });

        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            input.classList.remove('is-invalid');
            if (error && (error.textContent.includes('terdaftar') || error.textContent.includes('tidak boleh sama'))) {
                error.textContent = '';
            }

            const val = input.value.trim();
            if (val.length > 5 && val.includes('@') && val.includes('.')) {
                debounceTimer = setTimeout(() => {
                    validateEmail(val);
                }, 600);
            }
        });

        async function validateEmail(email) {
            if (!email || !email.includes('@') || !email.includes('.')) return;

            if (otherInput && otherInput.value.trim().toLowerCase() === email.toLowerCase()) {
                input.classList.add('is-invalid');
                if (error) {
                    error.textContent = 'Email tidak boleh sama antara Kepala SPPG dan Staff SPPG.';
                }
                return;
            }

            try {
                const res = await fetch(`/api/check-email?email=${encodeURIComponent(email)}`);
                const data = await res.json();
                if (!data.available) {
                    input.classList.add('is-invalid');
                    if (error) {
                        error.textContent = data.message || 'Email sudah terdaftar dalam sistem.';
                    }
                } else {
                    input.classList.remove('is-invalid');
                    if (error && error.textContent.includes('terdaftar')) {
                        error.textContent = '';
                    }
                }
            } catch (err) {
                console.warn('Could not verify email:', err);
            }
        }
    }
}

function initPasswordMatchCheck() {
    setupMatchCheck('password', 'password_confirmation', 'error_password_confirmation');
    setupMatchCheck('staff_password', 'staff_password_confirmation', 'error_staff_password_confirmation');

    function setupMatchCheck(pwId, confirmId, errorId) {
        const pwInput = document.getElementById(pwId);
        const confirmInput = document.getElementById(confirmId);
        const errorEl = document.getElementById(errorId);
        if (!pwInput || !confirmInput) return;

        const checkMatch = () => {
            const pwVal = pwInput.value;
            const confirmVal = confirmInput.value;

            if (!confirmVal) {
                if (errorEl) errorEl.textContent = '';
                confirmInput.classList.remove('is-invalid');
                return;
            }

            if (pwVal !== confirmVal) {
                confirmInput.classList.add('is-invalid');
                if (errorEl) {
                    errorEl.textContent = 'Konfirmasi password tidak cocok.';
                }
            } else {
                confirmInput.classList.remove('is-invalid');
                if (errorEl) {
                    errorEl.textContent = '';
                }
            }
        };

        confirmInput.addEventListener('input', checkMatch);
        confirmInput.addEventListener('blur', checkMatch);
        pwInput.addEventListener('input', () => {
            if (confirmInput.value) {
                checkMatch();
            }
        });
    }
}

function initAjaxFormSubmission() {
    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');
    const termsCheckbox = document.getElementById('syarat_ketentuan');
    const emailInput = document.getElementById('email');
    const staffEmailInput = document.getElementById('staff_email');
    const alertGeneral = document.getElementById('alert_general');

    if (!form || !submitBtn) return;

    form.addEventListener('submit', async (e) => {
        if (termsCheckbox && !termsCheckbox.checked) {
            e.preventDefault();
            return;
        }

        e.preventDefault();

        document.querySelectorAll('.error').forEach(el => el.textContent = '');
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        if (alertGeneral) {
            alertGeneral.style.display = 'none';
            alertGeneral.textContent = '';
        }

        const originalBtnText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <span class="btn-spinner"></span>
            <span>Mendaftarkan Akun...</span>
        `;

        const formData = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (!response.ok) {
                if (response.status === 422 && data.errors) {
                    let firstErrorElement = null;

                    for (const [field, messages] of Object.entries(data.errors)) {
                        const errorEl = document.getElementById(`error_${field}`);
                        if (errorEl) {
                            errorEl.textContent = messages[0];
                        }

                        const inputEl = document.getElementById(field);
                        if (inputEl) {
                            inputEl.classList.add('is-invalid');
                            if (!firstErrorElement) firstErrorElement = inputEl;
                        }

                        if (field === 'password' && messages[0].toLowerCase().includes('cocok')) {
                            const confirmInput = document.getElementById('password_confirmation');
                            const confirmError = document.getElementById('error_password_confirmation');
                            if (confirmInput) confirmInput.classList.add('is-invalid');
                            if (confirmError) confirmError.textContent = messages[0];
                        }

                        if (field === 'staff_password' && messages[0].toLowerCase().includes('cocok')) {
                            const staffConfirmInput = document.getElementById('staff_password_confirmation');
                            const staffConfirmError = document.getElementById('error_staff_password_confirmation');
                            if (staffConfirmInput) staffConfirmInput.classList.add('is-invalid');
                            if (staffConfirmError) staffConfirmError.textContent = messages[0];
                        }

                        if (field === 'email' && emailInput && messages[0].includes('terdaftar')) {
                            emailInput.value = '';
                            emailInput.classList.add('is-invalid');
                            emailInput.focus();
                            firstErrorElement = emailInput;
                        }
                        if (field === 'staff_email' && staffEmailInput && messages[0].includes('terdaftar')) {
                            staffEmailInput.value = '';
                            staffEmailInput.classList.add('is-invalid');
                            staffEmailInput.focus();
                            firstErrorElement = staffEmailInput;
                        }
                    }

                    if (firstErrorElement) {
                        firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                } else {
                    if (alertGeneral) {
                        alertGeneral.textContent = data.message || (data.errors && data.errors.general ? data.errors.general[0] : 'Terjadi kesalahan sistem saat pendaftaran.');
                        alertGeneral.style.display = 'block';
                        alertGeneral.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }

                submitBtn.disabled = termsCheckbox ? !termsCheckbox.checked : false;
                submitBtn.innerHTML = originalBtnText;
                return;
            }

            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                window.location.href = '/login';
            }

        } catch (error) {
            console.error('Submission error:', error);
            if (alertGeneral) {
                alertGeneral.textContent = 'Koneksi terputus atau terjadi kesalahan jaringan. Silakan periksa koneksi dan coba lagi.';
                alertGeneral.style.display = 'block';
                alertGeneral.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            submitBtn.disabled = termsCheckbox ? !termsCheckbox.checked : false;
            submitBtn.innerHTML = originalBtnText;
        }
    });
}

function initTermsAgreement() {
    const termsCheckbox = document.getElementById('syarat_ketentuan');
    const submitBtn = document.getElementById('submitBtn');
    const btnOpenTerms = document.getElementById('btnOpenTerms');
    const termsModal = document.getElementById('termsModal');
    const btnCloseTerms = document.getElementById('btnCloseTerms');
    const btnCancelTerms = document.getElementById('btnCancelTerms');
    const btnAgreeTerms = document.getElementById('btnAgreeTerms');

    if (!termsCheckbox || !submitBtn) return;

    const updateSubmitState = () => {
        submitBtn.disabled = !termsCheckbox.checked;
    };

    const openTermsModal = () => {
        if (!termsModal) return;
        termsModal.style.display = 'flex';
        // Trigger reflow agar animasi transisi CSS berjalan mulus
        void termsModal.offsetWidth;
        termsModal.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    };

    const closeTermsModal = () => {
        if (!termsModal) return;
        termsModal.classList.remove('is-active');
        setTimeout(() => {
            if (!termsModal.classList.contains('is-active')) {
                termsModal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }, 250);
    };

    // 1. Klik tautan teks "syarat dan ketentuan" -> Buka Pop-up Modal
    if (btnOpenTerms) {
        btnOpenTerms.addEventListener('click', (e) => {
            e.preventDefault();
            openTermsModal();
        });
    }

    // 2. Klik langsung pada kotak checkbox: jika belum centang, wajibkan buka modal dulu
    termsCheckbox.addEventListener('click', (e) => {
        if (termsCheckbox.checked) {
            // Pengguna mencoba mencentang langsung -> tahan & buka pop-up dulu
            termsCheckbox.checked = false;
            updateSubmitState();
            openTermsModal();
        } else {
            // Jika pengguna sengaja uncheck centang yang sudah ada -> izinkan
            updateSubmitState();
        }
    });

    // 3. Tombol Tutup & Batal pada Modal
    if (btnCloseTerms) btnCloseTerms.addEventListener('click', closeTermsModal);
    if (btnCancelTerms) btnCancelTerms.addEventListener('click', closeTermsModal);

    // Tutup jika klik area latar belakang (overlay) di luar kartu
    if (termsModal) {
        termsModal.addEventListener('click', (e) => {
            if (e.target === termsModal) {
                closeTermsModal();
            }
        });
    }

    // Tutup jika tekan tombol ESC pada keyboard
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && termsModal && termsModal.classList.contains('is-active')) {
            closeTermsModal();
        }
    });

    // 4. Tombol "Saya Mengerti & Setujui" pada Modal -> Otomatis Centang & Aktifkan Daftar
    if (btnAgreeTerms) {
        btnAgreeTerms.addEventListener('click', () => {
            termsCheckbox.checked = true;
            updateSubmitState();
            clearFieldError('syarat_ketentuan');
            closeTermsModal();
        });
    }

    termsCheckbox.addEventListener('change', updateSubmitState);
    updateSubmitState();
}

function initInputClearErrorListeners() {
    const fields = [
        'nama_lengkap', 'email', 'no_telepon', 'password',
        'staff_nama_lengkap', 'staff_email', 'staff_no_telepon', 'staff_password',
        'nama_sppg', 'alamat_sppg', 'provinsi', 'kabupaten_kota', 'kecamatan', 'syarat_ketentuan'
    ];

    fields.forEach(fieldId => {
        const el = document.getElementById(fieldId);
        if (!el) return;

        const eventType = (el.tagName === 'SELECT' || el.type === 'checkbox') ? 'change' : 'input';
        el.addEventListener(eventType, () => {
            clearFieldError(fieldId);
        });
    });
}

function clearFieldError(fieldId) {
    const errorEl = document.getElementById(`error_${fieldId}`);
    if (errorEl) errorEl.textContent = '';
    const inputEl = document.getElementById(fieldId);
    if (inputEl) inputEl.classList.remove('is-invalid');
}

function formatTitleCase(str) {
    if (!str) return '';
    return str.toLowerCase().replace(/\b\w/g, s => s.toUpperCase());
}
