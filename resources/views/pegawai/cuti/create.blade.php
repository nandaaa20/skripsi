<x-app-layout>
    <x-slot:title>Ajukan Cuti</x-slot:title>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">
                Ajukan Cuti
            </h1>
            <a href="{{ route('pegawai.cuti.index') }}" 
               class="text-sm text-gray-600 hover:text-gray-900 flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Batal
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-4xl mx-auto sm:px-6 lg:px-8">
        {{-- Error Messages --}}
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-red-300 bg-red-50 p-4">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="ml-3 flex-1">
                        <p class="text-sm font-medium text-red-800 mb-2">Terdapat kesalahan pada input:</p>
                        <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" aria-label="Tutup pesan" onclick="this.closest('.mb-6').remove()" class="ml-auto grid size-11 shrink-0 place-items-center rounded-lg text-red-800 hover:bg-red-100">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white border border-emerald-200 rounded-lg p-4">
                <p class="text-xs uppercase tracking-wider text-emerald-700 font-semibold">Kuota Cuti Tahunan</p>
                <p class="text-2xl font-bold text-emerald-900 mt-1">{{ $pegawai->kuota_cuti }} hari</p>
            </div>
            <div class="bg-white border border-blue-200 rounded-lg p-4">
                <p class="text-xs uppercase tracking-wider text-blue-700 font-semibold">Sisa Cuti Saat Ini</p>
                <p class="text-2xl font-bold text-blue-900 mt-1">{{ $pegawai->sisa_cuti }} hari</p>
            </div>
        </div>

        {{-- Info Banner --}}
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-400 p-4 rounded-r-lg">
            <div class="flex items-start">
                <svg class="w-5 h-5 text-emerald-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="ml-3">
                    <p class="text-sm text-emerald-800">
                        Pastikan mengisi semua informasi dengan lengkap dan akurat. Cuti hanya dapat diajukan untuk hari kerja (Senin-Jumat), weekend tidak dihitung.
                    </p>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="bg-white shadow-sm rounded-lg overflow-hidden">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-emerald-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Form Pengajuan Cuti</h2>
                        <p class="text-sm text-gray-600">Isi formulir berikut untuk mengajukan cuti</p>
                    </div>
                </div>
            </div>

            {{-- Form Content --}}
            <form action="{{ route('pegawai.cuti.store') }}" method="POST" class="space-y-6 p-4 sm:p-6" id="cutiForm">
                @csrf

                {{-- Periode Cuti --}}
                <div>
                    <h3 class="text-base font-semibold text-gray-900 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Periode Cuti
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-2">
                                Tanggal Mulai <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <input type="date" 
                                       name="tanggal_mulai" 
                                       id="tanggal_mulai"
                                       @error('tanggal_mulai') aria-invalid="true" aria-describedby="tanggal-mulai-error" @enderror
                                       value="{{ old('tanggal_mulai') }}" 
                                       min="{{ $tanggalHariIni }}" max="9999-12-31"
                                       class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('tanggal_mulai') border-red-500 @enderror"
                                       required>
                            </div>
                            @error('tanggal_mulai')
                                <p id="tanggal-mulai-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700 mb-2">
                                Tanggal Selesai <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <input type="date" 
                                       name="tanggal_selesai" 
                                       id="tanggal_selesai"
                                       @error('tanggal_selesai') aria-invalid="true" aria-describedby="tanggal-selesai-error" @enderror
                                       value="{{ old('tanggal_selesai') }}" 
                                       min="{{ $tanggalHariIni }}" max="9999-12-31"
                                       class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('tanggal_selesai') border-red-500 @enderror"
                                       required>
                            </div>
                            @error('tanggal_selesai')
                                <p id="tanggal-selesai-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Info Durasi Hari Kerja --}}
                    <div id="info-hari-kerja" class="mt-3 hidden">
                        <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-3">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <div>
                                    <p class="text-sm font-semibold text-indigo-900" id="durasi-text" role="status"></p>
                                    <p class="text-xs text-indigo-700 mt-0.5">Weekend (Sabtu & Minggu) tidak dihitung sebagai hari cuti</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="mt-2 text-xs text-gray-500">
                        Pilih tanggal mulai dan selesai cuti. Tanggal mulai dan selesai harus hari kerja (Senin-Jumat).
                    </p>
                </div>

                {{-- Divider --}}
                <div class="border-t border-gray-200"></div>

                {{-- Jenis Cuti --}}
                <div>
                    <label for="jenis_cuti" class="block text-sm font-medium text-gray-700 mb-2">
                        Jenis Cuti <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                            </svg>
                        </div>
                        <select name="jenis_cuti" id="jenis_cuti"
                                @error('jenis_cuti') aria-invalid="true" aria-describedby="jenis-cuti-error" @enderror
                                class="w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 appearance-none @error('jenis_cuti') border-red-500 @enderror"
                                required>
                            <option value="">- Pilih Jenis Cuti -</option>
                            @foreach($jenisCuti as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis_cuti') === $jenis)>{{ $jenis }}</option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>
                    @error('jenis_cuti')
                        <p id="jenis-cuti-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-gray-500">
                        Pilih jenis cuti sesuai dengan keperluan
                    </p>
                </div>

                {{-- Alasan --}}
                <div>
                    <label for="alasan" class="block text-sm font-medium text-gray-700 mb-2">
                        Alasan Pengajuan Cuti <span class="text-red-500">*</span>
                    </label>
                    <textarea name="alasan" id="alasan"
                              @error('alasan') aria-invalid="true" aria-describedby="alasan-error" @enderror
                              rows="5"
                              class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 resize-none @error('alasan') border-red-500 @enderror"
                              placeholder="Jelaskan alasan pengajuan cuti secara detail..."
                              required>{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <p id="alasan-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-gray-500">
                        Contoh: Keperluan keluarga, liburan tahunan, sakit, dll.
                    </p>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('pegawai.cuti.index') }}" 
                       class="px-5 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Batal
                    </a>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-emerald-600 text-white font-medium rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>

        {{-- Help Section --}}
        <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-gray-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <h4 class="text-sm font-medium text-gray-900 mb-1">Panduan Pengajuan Cuti</h4>
                    <ul class="text-xs text-gray-600 space-y-1">
                        <li>• Tanggal mulai dan selesai cuti harus hari kerja (Senin-Jumat)</li>
                        <li>• Weekend (Sabtu & Minggu) di antara periode cuti tidak dihitung sebagai hari cuti</li>
                        <li>• Tanggal cuti tidak boleh di masa lampau, minimal hari ini</li>
                        <li>• Pilih jenis cuti sesuai dengan keperluan (tahunan, sakit, khusus, dll.)</li>
                        <li>• Jelaskan alasan pengajuan cuti dengan jelas dan lengkap</li>
                        <li>• Pengajuan akan diproses oleh admin kepegawaian dan status dapat dipantau di menu "Riwayat Cuti"</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        const mulai = document.getElementById('tanggal_mulai');
        const selesai = document.getElementById('tanggal_selesai');
        const ringkasan = document.getElementById('info-hari-kerja');
        const durasi = document.getElementById('durasi-text');

        function perbaruiDurasi() {
            selesai.min = mulai.value || mulai.min;
            const tanggalMulai = new Date(mulai.value);
            const tanggalSelesai = new Date(selesai.value);
            const hariMulai = tanggalMulai.getUTCDay();
            const hariSelesai = tanggalSelesai.getUTCDay();
            mulai.setCustomValidity([0, 6].includes(hariMulai) ? 'Tanggal mulai harus pada hari Senin–Jumat.' : '');
            selesai.setCustomValidity([0, 6].includes(hariSelesai) ? 'Tanggal selesai harus pada hari Senin–Jumat.' : '');

            const jumlahHari = (tanggalSelesai - tanggalMulai) / 86400000 + 1;
            const valid = mulai.validity.valid && selesai.validity.valid && jumlahHari > 0;
            ringkasan.classList.toggle('hidden', !valid);

            if (valid) {
                let jumlahHariKerja = Math.floor(jumlahHari / 7) * 5;
                for (let hari = 0; hari < jumlahHari % 7; hari++) {
                    if (![0, 6].includes((hariMulai + hari) % 7)) {
                        jumlahHariKerja++;
                    }
                }
                durasi.textContent = `Durasi cuti: ${jumlahHariKerja} hari kerja`;
            }
        }

        mulai.addEventListener('input', perbaruiDurasi);
        selesai.addEventListener('input', perbaruiDurasi);
        perbaruiDurasi();
    </script>
</x-app-layout>
