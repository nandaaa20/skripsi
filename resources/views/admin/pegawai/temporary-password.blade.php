@if(session('temporary_password'))
    <div role="status" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-semibold">Password sementara</p>
        <p class="mt-1 break-all font-mono">{{ session('temporary_password') }}</p>
        <p class="mt-2">Salin sekarang dan sampaikan secara pribadi kepada pegawai.</p>
    </div>
@endif
