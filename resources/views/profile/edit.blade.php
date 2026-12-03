@extends('layouts.app')

@section('title', 'Pengaturan Profil Saya')

@section('content')
<div class="flex flex-col gap-6 max-w-4xl mx-auto" x-data="profilePageComponent()">

    <!-- Header Page -->
    <div class="p-6 bg-surface-container rounded-2xl border border-[#282a2e]/60 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                <span class="font-mono text-[10px] text-tertiary uppercase tracking-wider">Account Settings</span>
            </div>
            <h1 class="font-headline font-bold text-2xl text-on-surface tracking-tight">Pengaturan Profil & Akun</h1>
            <p class="font-mono text-xs text-tertiary">Kelola data pribadi, foto identitas profil, email login, dan kata sandi Anda</p>
        </div>

        <div class="flex items-center gap-2">
            <span class="px-2.5 py-1 rounded-lg font-mono text-xs font-bold uppercase {{ $user->isDirektur() ? 'bg-amber-950/60 text-amber-400 border border-amber-500/30' : ($user->isManager() ? 'bg-red-950/60 text-primary-fixed border border-red-500/30' : 'bg-emerald-950/60 text-emerald-400 border border-emerald-500/30') }}">
                {{ $user->role }}
            </span>
            @if($user->department)
                <span class="px-2.5 py-1 rounded-lg font-mono text-xs bg-surface-container-high border border-[#333539] text-tertiary">
                    Divisi {{ $user->department }}
                </span>
            @endif
        </div>
    </div>

    <!-- Form Pengaturan Profil -->
    <form action="{{ route('profile.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PATCH')
        <input type="hidden" name="live_avatar_photo" :value="capturedPhotoData || ''">

        <!-- Section 1: Foto Profil Acuan Face ID (Wajib Kamera Langsung) -->
        <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#282a2e]/60">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary-container text-xl">face_retouching_natural</span>
                    <h2 class="font-headline font-semibold text-base text-on-surface">Foto Profil &amp; Acuan Face ID</h2>
                </div>
                <span x-show="hasFaceReference" class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-mono text-emerald-400 font-semibold w-fit">
                    Acuan Face ID Terverifikasi Kamera
                </span>
                <span x-show="!hasFaceReference" class="px-2.5 py-1 rounded-full bg-rose-500/15 border border-rose-500/30 text-[10px] font-mono text-rose-400 font-semibold w-fit">
                    Wajib Ambil Foto Kamera Sebelum Absen Face ID
                </span>
            </div>

            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <!-- Avatar Preview -->
                <div class="relative group shrink-0">
                    <img src="{{ $employee?->face_reference_url ?? ($employee?->avatar_url ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200') }}"
                         :src="avatarPreview"
                         x-on:error="if (fallbackAvatar && avatarPreview !== fallbackAvatar) avatarPreview = fallbackAvatar"
                         alt="{{ $user->name }}"
                         class="w-28 h-28 rounded-2xl object-cover ring-4 ring-primary-container/30 shadow-xl bg-surface-container"/>
                    <button type="button"
                            @click="openFaceCameraModal()"
                            class="absolute inset-0 flex flex-col items-center justify-center bg-black/65 rounded-2xl opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer text-white">
                        <span class="material-symbols-outlined text-xl">photo_camera</span>
                        <span class="text-[10px] font-mono mt-0.5">Ambil Kamera</span>
                    </button>
                </div>

                <!-- Live Camera Trigger & Policy Info -->
                <div class="flex-1 space-y-3 text-center sm:text-left">
                    <div>
                        <h4 class="font-headline font-medium text-sm text-on-surface">Ambil Foto Profil Langsung via Kamera</h4>
                        <p class="text-xs text-tertiary font-mono mt-1 leading-relaxed">
                            Demi keamanan verifikasi Face ID, pemasangan foto profil <strong>wajib diambil langsung menggunakan kamera saat itu juga</strong> dan tidak diperbolehkan mengunggah dari galeri/file perangkat.
                        </p>
                        @if($employee?->face_reference_captured_at)
                            <p class="text-[11px] font-mono text-emerald-400 mt-1">
                                Diambil pada: {{ $employee->face_reference_captured_at->translatedFormat('d M Y, H:i') }} WIB
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3">
                        <button type="button"
                                @click="openFaceCameraModal()"
                                class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white keep-white rounded-xl text-xs font-bold flex items-center gap-2 transition-colors shadow-sm">
                            <span class="material-symbols-outlined text-base">photo_camera</span>
                            <span x-text="hasFaceReference ? 'Perbarui Foto Profil via Kamera' : 'Pasang Foto Profil via Kamera'"></span>
                        </button>
                    </div>

                    <template x-if="cameraStatusMsg">
                        <p class="text-xs font-mono text-emerald-400" x-text="cameraStatusMsg"></p>
                    </template>
                    @error('live_avatar_photo')
                        <p class="text-xs font-mono text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Section 2: Data Informasi Pribadi -->
        <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-4">
            <div class="flex items-center gap-2 pb-3 border-b border-[#282a2e]/60">
                <span class="material-symbols-outlined text-primary-container text-xl">badge</span>
                <h2 class="font-headline font-semibold text-base text-on-surface">Informasi Akun & Data Pribadi</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Nama Lengkap</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-2.5 text-tertiary text-base">person</span>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full pl-9 pr-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary-container"/>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Email Akun (Login)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-2.5 text-tertiary text-base">mail</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full pl-9 pr-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs font-mono text-on-surface focus:outline-none focus:border-primary-container"/>
                    </div>
                    <p class="text-[10px] text-tertiary mt-1">*Digunakan untuk masuk ke sistem HRIS.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Nomor WhatsApp / HP</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-2.5 text-tertiary text-base">call</span>
                        <input type="text" name="phone" value="{{ old('phone', $employee?->phone) }}" placeholder="+62 812-XXXX-XXXX" class="w-full pl-9 pr-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary-container"/>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">NIP (Nomor Induk Pegawai)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-2.5 text-tertiary text-base">fingerprint</span>
                        <input type="text" disabled value="{{ $employee?->nip ?? 'NEX-DIRECTOR' }}" class="w-full pl-9 pr-3 py-2 bg-surface-container/50 border border-[#333539] rounded-lg text-xs font-mono text-tertiary cursor-not-allowed"/>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Jabatan / Posisi</label>
                    <input type="text" disabled value="{{ $employee?->role_title ?? ($user->isDirektur() ? 'Direktur Utama' : 'Staff') }}" class="w-full px-3 py-2 bg-surface-container/50 border border-[#333539] rounded-lg text-xs text-tertiary cursor-not-allowed"/>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Departemen / Divisi</label>
                    <input type="text" disabled value="{{ $user->department ?? 'Direksi' }}" class="w-full px-3 py-2 bg-surface-container/50 border border-[#333539] rounded-lg text-xs text-tertiary cursor-not-allowed"/>
                </div>
            </div>
        </div>

        <!-- Section 3: Keamanan & Ganti Kata Sandi (Dilindungi Verifikasi 2 Langkah Email OTP) -->
        <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-4"
             x-data="{
                 otpSending: false,
                 otpStatusMsg: '',
                 otpStatusOk: false,
                 otpCooldown: 0,
                 async requestPasswordOtp() {
                     const currentPwd = document.getElementById('current_password_input')?.value || '';
                     if (!currentPwd) {
                         this.otpStatusOk = false;
                         this.otpStatusMsg = 'Masukkan Password Saat Ini terlebih dahulu sebelum meminta kode OTP.';
                         return;
                     }
                     this.otpSending = true;
                     this.otpStatusMsg = '';
                     try {
                         const res = await fetch('{{ route('profile.password.sendOtp') }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
                             },
                             body: JSON.stringify({ current_password: currentPwd })
                         });
                         const data = await res.json();
                         this.otpStatusOk = !!data.success;
                         this.otpStatusMsg = data.message || (data.success ? 'Kode OTP terkirim ke email Anda.' : 'Gagal mengirim OTP.');
                         if (data.success) {
                             this.otpCooldown = 45;
                             const timer = setInterval(() => {
                                 if (this.otpCooldown > 0) this.otpCooldown--;
                                 else clearInterval(timer);
                             }, 1000);
                         }
                     } catch (e) {
                         this.otpStatusOk = false;
                         this.otpStatusMsg = 'Terjadi gangguan jaringan saat mengirim OTP.';
                     } finally {
                         this.otpSending = false;
                     }
                 }
             }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#282a2e]/60">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary-container text-xl">lock_reset</span>
                    <h2 class="font-headline font-semibold text-base text-on-surface">Keamanan & Ubah Password (2FA Email OTP)</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-mono text-emerald-400 font-semibold w-fit">
                    Dilindungi Verifikasi 2 Langkah
                </span>
            </div>

            <p class="text-xs text-tertiary">Kosongkan kolom di bawah ini jika Anda tidak ingin mengubah password akun. Untuk mengganti password mandiri, verifikasi kode OTP yang dikirim ke <strong class="font-mono text-on-surface">{{ $user->email }}</strong>.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Password Saat Ini</label>
                    <div class="flex gap-2">
                        <input type="password" id="current_password_input" name="current_password" placeholder="••••••••" class="flex-1 px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary-container"/>
                        <button type="button"
                                @click="requestPasswordOtp()"
                                :disabled="otpSending || otpCooldown > 0"
                                class="px-3 py-2 bg-amber-600 hover:bg-amber-500 disabled:opacity-50 text-white text-xs font-bold rounded-lg shrink-0 transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">mark_email_unread</span>
                            <span x-show="!otpSending && otpCooldown === 0">Kirim OTP</span>
                            <span x-show="otpSending">Mengirim...</span>
                            <span x-show="!otpSending && otpCooldown > 0" x-text="otpCooldown + 's'"></span>
                        </button>
                    </div>
                    <template x-if="otpStatusMsg">
                        <p class="text-[11px] font-mono mt-1.5" :class="otpStatusOk ? 'text-emerald-400' : 'text-rose-400'" x-text="otpStatusMsg"></p>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Kode OTP Email (6 Digit)</label>
                    <input type="text" name="password_otp" inputmode="numeric" maxlength="6" placeholder="Masukkan 6 digit kode OTP" class="w-full px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs font-mono tracking-widest text-on-surface focus:outline-none focus:border-emerald-500"/>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Password Baru</label>
                    <input type="password" name="new_password" placeholder="Minimal 6 karakter" class="w-full px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary-container"/>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="new_password_confirmation" placeholder="Ulangi password baru" class="w-full px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary-container"/>
                </div>
            </div>
        </div>

        <!-- Save Button -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard') }}" class="px-4 py-2.5 bg-surface-container-high hover:bg-surface-bright text-xs text-on-surface rounded-lg transition-colors">
                Batal
            </a>
            <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-primary-container hover:bg-red-700 text-on-primary-container text-xs font-semibold rounded-lg shadow-lg shadow-primary-container/20 transition-all">
                <span class="material-symbols-outlined text-base">save</span>
                <span>Simpan Perubahan Profil</span>
            </button>
        </div>
    </form>

    <!-- ============================================================== -->
    <!-- SECTION 3B: BERKAS PENDUKUNG & SERTIFIKAT (DISIMPAN DI DB)    -->
    <!-- ============================================================== -->
    <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#282a2e]/60">
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">folder_shared</span>
                </span>
                <div>
                    <h2 class="font-headline font-semibold text-base text-on-surface">Berkas Pendukung &amp; Sertifikat</h2>
                    <p class="text-xs text-tertiary">Tersimpan aman di database &amp; hanya dapat diakses oleh Anda dan Manager HR</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-mono text-emerald-400 font-semibold w-fit">
                {{ $userDocuments->count() }} Berkas Tersimpan
            </span>
        </div>

        <form action="{{ route('profile.documents.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-[#151922] border border-slate-800">
            @csrf
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Judul Berkas / Sertifikat</label>
                <input type="text" name="title" required placeholder="Contoh: Sertifikat JLPT N3 / Ijazah S1" class="w-full px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-emerald-500"/>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Kategori Berkas</label>
                <select name="category" required class="w-full px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-emerald-500">
                    @foreach($documentCategories as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Pilih Berkas (PDF, JPG, PNG, DOC/DOCX &le; 10MB)</label>
                <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full px-3 py-1.5 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface"/>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-tertiary mb-1">Catatan (Opsional)</label>
                <div class="flex gap-2">
                    <input type="text" name="notes" placeholder="Nomor sertifikat / tahun terbit..." class="flex-1 px-3 py-2 bg-surface-container border border-[#333539] rounded-lg text-xs text-on-surface focus:outline-none focus:border-emerald-500"/>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold shrink-0 flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-sm">upload_file</span>
                        <span>Unggah</span>
                    </button>
                </div>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-800">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#121620] text-slate-400 font-mono uppercase text-[10px] border-b border-slate-800">
                    <tr>
                        <th class="p-3">Nama Berkas &amp; Catatan</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">File &amp; Ukuran</th>
                        <th class="p-3">Diunggah</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 bg-[#161a25]">
                    @forelse($userDocuments as $doc)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="p-3">
                                <div class="font-semibold text-white">{{ $doc->title }}</div>
                                @if($doc->notes)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $doc->notes }}</div>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                    {{ $doc->category_label }}
                                </span>
                            </td>
                            <td class="p-3 font-mono text-[11px] text-slate-300">
                                <div>{{ $doc->original_filename }}</div>
                                <div class="text-[10px] text-slate-500">{{ $doc->formatted_size }}</div>
                            </td>
                            <td class="p-3 font-mono text-[11px] text-slate-400 whitespace-nowrap">
                                {{ $doc->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('profile.documents.view', $doc->id) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-semibold inline-flex items-center gap-1 transition-colors">
                                        <span class="material-symbols-outlined text-xs">visibility</span>
                                        <span>Lihat</span>
                                    </a>
                                    <form action="{{ route('profile.documents.destroy', $doc->id) }}" method="POST" onsubmit="return confirm('Hapus berkas {{ $doc->title }} dari database?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[11px] inline-flex items-center transition-colors" title="Hapus Berkas">
                                            <span class="material-symbols-outlined text-xs">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-500 font-mono">
                                Belum ada berkas pendukung / sertifikat yang diunggah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Kamera Langsung untuk Foto Profil Acuan Face ID (Tanpa backdrop-blur) -->
    <div x-cloak x-show="cameraModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85">
        <div class="bg-[#151922] border border-slate-700 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl" @click.away="if(!cameraSaving) closeFaceCameraModal()">
            <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between bg-slate-900/90">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-rose-500">photo_camera</span>
                    <h3 class="font-headline font-bold text-sm text-white">Ambil Foto Profil Face ID (Kamera Langsung)</h3>
                </div>
                <button type="button" @click="closeFaceCameraModal()" :disabled="cameraSaving" class="text-slate-400 hover:text-white p-1">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>

            <div class="p-4 space-y-3.5">
                <div class="relative w-full rounded-xl overflow-hidden bg-black border border-slate-700 flex items-center justify-center" style="height: 290px;">
                    <video x-ref="profileVideo" autoplay playsinline muted x-show="!capturedPhotoData" style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>
                    <img x-show="capturedPhotoData" :src="capturedPhotoData" alt="Pratinjau Foto Kamera" style="width: 100%; height: 100%; object-fit: cover;" />
                    <canvas x-ref="profileCanvas" class="hidden"></canvas>

                    <div x-show="!cameraActive && !capturedPhotoData" class="absolute inset-0 bg-slate-950 flex flex-col items-center justify-center p-5 text-center space-y-2">
                        <template x-if="cameraLoading">
                            <div class="space-y-1">
                                <span class="material-symbols-outlined text-3xl text-rose-500 animate-spin">sync</span>
                                <p class="text-xs font-mono text-white">Menghubungkan kamera perangkat...</p>
                            </div>
                        </template>
                        <template x-if="cameraError && !cameraLoading">
                            <div class="space-y-2">
                                <span class="material-symbols-outlined text-3xl text-rose-400">videocam_off</span>
                                <p class="text-xs font-mono text-rose-400" x-text="cameraError"></p>
                                <button type="button" @click="startFaceCamera()" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold">Coba Lagi</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="flipFaceCamera()" x-show="!capturedPhotoData" class="absolute top-3 right-3 p-2 rounded-full bg-slate-900/80 text-white border border-slate-700" title="Ganti Kamera">
                        <span class="material-symbols-outlined text-sm">flip_camera_ios</span>
                    </button>
                </div>

                <div class="flex items-center gap-2.5">
                    <template x-if="!capturedPhotoData">
                        <button type="button" @click="captureSnapshot()" :disabled="!cameraActive" class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white font-bold text-xs flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-base">camera</span>
                            <span>Ambil Foto Saat Ini</span>
                        </button>
                    </template>
                    <template x-if="capturedPhotoData">
                        <div class="flex items-center gap-2 w-full">
                            <button type="button" @click="capturedPhotoData = ''; startFaceCamera()" :disabled="cameraSaving" class="w-1/3 py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold">
                                Ulangi
                            </button>
                            <button type="button" @click="saveCapturedFacePhoto()" :disabled="cameraSaving" class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-base">check_circle</span>
                                <span x-text="cameraSaving ? 'Menyimpan...' : 'Gunakan & Simpan Foto'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 4: PERANGKAT AKTIF (MAKSIMAL 3 DEVICE BERSAMAAN)        -->
    <!-- ============================================================== -->
    <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#282a2e]/60">
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-purple-500/10 text-purple-400 border border-purple-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">devices</span>
                </span>
                <div>
                    <h2 class="font-headline font-semibold text-base text-on-surface">Perangkat Aktif (Maks. 3 Device)</h2>
                    <p class="text-xs text-tertiary">Daftar perangkat yang saat ini sedang login menggunakan akun Anda</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-mono font-bold {{ $activeDevices->count() >= 3 ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' }}">
                {{ $activeDevices->count() }} / 3 Perangkat
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
            @forelse($activeDevices as $device)
                @php
                    $isCurrent = ($device->session_id === $currentSessionId);
                @endphp
                <div class="p-4 rounded-xl {{ $isCurrent ? 'bg-purple-950/20 border-purple-500/40 ring-1 ring-purple-500/30' : 'bg-[#151922] border-slate-800' }} border flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-xl {{ $isCurrent ? 'text-purple-400' : 'text-slate-400' }}">
                                {{ str_contains(strtolower($device->device_name), 'phone') || str_contains(strtolower($device->device_name), 'android') || str_contains(strtolower($device->device_name), 'ios') ? 'smartphone' : 'laptop_mac' }}
                            </span>
                            @if($isCurrent)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-mono font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                    Sesi Saat Ini
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-mono text-slate-400 bg-slate-800 border border-slate-700">
                                    Aktif
                                </span>
                            @endif
                        </div>
                        <h4 class="font-headline font-bold text-xs text-white truncate" title="{{ $device->device_name }}">
                            {{ $device->device_name ?: 'Perangkat Tidak Dikenal' }}
                        </h4>
                        <p class="text-[11px] text-slate-400 font-mono">IP: {{ $device->ip_address ?: '127.0.0.1' }}</p>
                        <p class="text-[10px] text-slate-500 font-mono">
                            Aktif: {{ $device->last_active_at ? $device->last_active_at->diffForHumans() : 'Baru saja' }}
                        </p>
                    </div>

                    @if(!$isCurrent)
                        <form action="{{ route('profile.terminateDevice', $device->id) }}" method="POST"
                              onsubmit="return confirm('Apakah Anda yakin ingin memutuskan sesi perangkat ini? Pengguna pada perangkat tersebut akan langsung keluar.');"
                              class="pt-2 border-t border-slate-800/80">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[11px] font-semibold flex items-center justify-center gap-1.5 transition-all">
                                <span class="material-symbols-outlined text-xs">logout</span>
                                <span>Putuskan Sesi</span>
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="col-span-3 py-6 text-center text-xs text-tertiary">
                    Tidak ada riwayat perangkat terdeteksi.
                </div>
            @endforelse
        </div>
        <p class="text-[11px] text-tertiary font-mono pt-1">
            *Catatan: Jika login dari perangkat ke-4, sesi perangkat yang paling lama tidak aktif akan otomatis diakhiri.
        </p>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 5 & 6: TAB RIWAYAT LOG LOGIN & LOG AKTIVITAS AKUN        -->
    <!-- ============================================================== -->
    <div class="p-6 bg-surface-container-low rounded-2xl border border-[#282a2e]/70 shadow-sm space-y-4" x-data="{ logTab: 'activity' }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#282a2e]/60">
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">history</span>
                </span>
                <div>
                    <h2 class="font-headline font-semibold text-base text-on-surface">Audit Keamanan & Riwayat Log</h2>
                    <p class="text-xs text-tertiary">Pantau jejak aktivitas sistem dan riwayat login demi keamanan akun</p>
                </div>
            </div>

            <!-- Tab Switcher -->
            <div class="flex items-center gap-1.5 p-1 bg-[#141822] rounded-xl border border-slate-800">
                <button type="button" 
                        @click="logTab = 'activity'"
                        :class="logTab === 'activity' ? 'bg-primary-container text-white font-bold' : 'text-slate-400 hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">browse_activity</span>
                    <span>Log Aktivitas ({{ $activityLogs->count() }})</span>
                </button>
                <button type="button" 
                        @click="logTab = 'login'"
                        :class="logTab === 'login' ? 'bg-primary-container text-white font-bold' : 'text-slate-400 hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">login</span>
                    <span>Log Login ({{ $loginLogs->count() }})</span>
                </button>
            </div>
        </div>

        <!-- 1. TABEL LOG AKTIVITAS -->
        <div x-show="logTab === 'activity'" class="space-y-3">
            <div class="overflow-x-auto rounded-xl border border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#121620] text-slate-400 font-mono uppercase text-[10px] border-b border-slate-800">
                        <tr>
                            <th class="p-3">Waktu</th>
                            <th class="p-3">Modul</th>
                            <th class="p-3">Aksi</th>
                            <th class="p-3">Deskripsi Aktivitas</th>
                            <th class="p-3">Perangkat / IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 bg-[#161a25]">
                        @forelse($activityLogs as $act)
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="p-3 font-mono text-slate-400 whitespace-nowrap">
                                    {{ $act->created_at->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="p-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                        {{ $act->module }}
                                    </span>
                                </td>
                                <td class="p-3 font-mono font-bold text-amber-400 whitespace-nowrap">
                                    {{ $act->action }}
                                </td>
                                <td class="p-3 text-slate-200">
                                    {{ $act->description }}
                                </td>
                                <td class="p-3 font-mono text-[11px] text-slate-400 whitespace-nowrap">
                                    {{ $act->ip_address }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-slate-500 font-mono">
                                    Belum ada log aktivitas tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. TABEL LOG LOGIN -->
        <div x-show="logTab === 'login'" class="space-y-3">
            <div class="overflow-x-auto rounded-xl border border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#121620] text-slate-400 font-mono uppercase text-[10px] border-b border-slate-800">
                        <tr>
                            <th class="p-3">Waktu</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Perangkat & Browser</th>
                            <th class="p-3">Alamat IP</th>
                            <th class="p-3">Catatan / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 bg-[#161a25]">
                        @forelse($loginLogs as $log)
                            @php
                                $statusBadge = match($log->status) {
                                    'success' => 'bg-emerald-950/60 text-emerald-400 border-emerald-500/30',
                                    'failed' => 'bg-rose-950/60 text-rose-400 border-rose-500/30',
                                    'logout' => 'bg-slate-800 text-slate-300 border-slate-700',
                                    'terminated' => 'bg-amber-950/60 text-amber-400 border-amber-500/30',
                                    default => 'bg-slate-800 text-slate-400 border-slate-700'
                                };
                                $statusLabel = match($log->status) {
                                    'success' => 'LOGIN BERHASIL',
                                    'failed' => 'GAGAL LOGIN',
                                    'logout' => 'LOGOUT',
                                    'terminated' => 'SESI DIPUTUS',
                                    default => strtoupper($log->status)
                                };
                            @endphp
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="p-3 font-mono text-slate-400 whitespace-nowrap">
                                    {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="p-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold border {{ $statusBadge }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="p-3 text-slate-200 whitespace-nowrap">
                                    {{ $log->device_name ?: 'Tidak Dikenal' }}
                                </td>
                                <td class="p-3 font-mono text-[11px] text-slate-400 whitespace-nowrap">
                                    {{ $log->ip_address ?: '-' }}
                                </td>
                                <td class="p-3 text-slate-400">
                                    {{ $log->failure_reason ?: ($log->status === 'success' ? 'Sesi terhubung normal' : '-') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-slate-500 font-mono">
                                    Belum ada log login tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<script>
function profilePageComponent() {
    return {
        activeTab: 'general',
        hasFaceReference: {{ $user->hasVerifiedFaceProfile() ? 'true' : 'false' }},
        fallbackAvatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
        avatarPreview: @json($employee?->face_reference_url ?? ($employee?->avatar_url ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200')),
        capturedPhotoData: '',
        cameraModalOpen: false,
        cameraActive: false,
        cameraLoading: false,
        cameraError: '',
        cameraFacingMode: 'user',
        cameraSaving: false,
        cameraStatusMsg: '',
        videoStream: null,

        openFaceCameraModal() {
            this.cameraModalOpen = true;
            this.cameraStatusMsg = '';
            setTimeout(() => this.startFaceCamera(), 80);
        },

        closeFaceCameraModal() {
            this.stopFaceCamera();
            this.cameraModalOpen = false;
        },

        flipFaceCamera() {
            this.cameraFacingMode = (this.cameraFacingMode === 'user') ? 'environment' : 'user';
            this.startFaceCamera();
        },

        async startFaceCamera() {
            this.cameraError = '';
            this.cameraLoading = true;
            this.cameraActive = false;
            this.stopFaceCamera();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraError = 'Peramban tidak mendukung akses kamera langsung.';
                this.cameraLoading = false;
                return;
            }

            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: this.cameraFacingMode, width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false
                });
                this.videoStream = stream;
                const video = this.$refs.profileVideo;
                if (video) {
                    video.srcObject = stream;
                    await video.play().catch(() => {});
                    this.cameraActive = true;
                }
            } catch (err) {
                try {
                    const fallbackStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    this.videoStream = fallbackStream;
                    const video = this.$refs.profileVideo;
                    if (video) {
                        video.srcObject = fallbackStream;
                        await video.play().catch(() => {});
                        this.cameraActive = true;
                    }
                } catch (err2) {
                    this.cameraError = 'Akses kamera ditolak atau kamera tidak tersedia di perangkat Anda.';
                }
            } finally {
                this.cameraLoading = false;
            }
        },

        stopFaceCamera() {
            if (this.videoStream) {
                this.videoStream.getTracks().forEach(t => t.stop());
                this.videoStream = null;
            }
            this.cameraActive = false;
        },

        captureSnapshot() {
            const video = this.$refs.profileVideo;
            const canvas = this.$refs.profileCanvas;
            if (!video || !canvas) return;

            const w = video.videoWidth || 640;
            const h = video.videoHeight || 480;
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');

            if (this.cameraFacingMode === 'user') {
                ctx.translate(w, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, w, h);
                ctx.setTransform(1, 0, 0, 1, 0, 0);
            } else {
                ctx.drawImage(video, 0, 0, w, h);
            }

            const dataUrl = canvas.toDataURL('image/jpeg', 0.88);
            this.capturedPhotoData = dataUrl;
            this.avatarPreview = dataUrl;
            this.stopFaceCamera();
        },

        async saveCapturedFacePhoto() {
            if (!this.capturedPhotoData) return;
            this.cameraSaving = true;
            this.cameraStatusMsg = '';
            try {
                const res = await fetch('{{ route('profile.captureFacePhoto') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ photo: this.capturedPhotoData })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.hasFaceReference = true;
                    const verifiedUrl = data.avatar_url || this.capturedPhotoData;
                    this.avatarPreview = verifiedUrl;
                    const navAvatar = document.getElementById('navbar-user-avatar');
                    if (navAvatar && verifiedUrl) {
                        navAvatar.src = verifiedUrl;
                    }
                    this.capturedPhotoData = '';
                    this.cameraModalOpen = false;
                    this.cameraStatusMsg = data.message || 'Foto profil kamera berhasil disimpan sebagai acuan Face ID.';
                } else {
                    this.cameraError = data.message || 'Gagal menyimpan foto profil kamera.';
                }
            } catch (e) {
                this.cameraError = 'Terjadi gangguan jaringan saat menyimpan foto profil kamera.';
            } finally {
                this.cameraSaving = false;
            }
        }
    };
}
</script>
@endsection
