@extends('layouts.app')

@section('title', 'Kebijakan Privasi')

@section('konten')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <p class="section-eyebrow mb-1">Privasi</p>
            <h1 class="h3 mb-3">Kebijakan Privasi Pasien</h1>
            <p class="text-muted">
                Klinik Menganti mengelola data pasien untuk keperluan pendaftaran, pelayanan kesehatan,
                dan administrasi kunjungan. Kebijakan ini menjelaskan data yang dikumpulkan, tujuan
                penggunaannya, serta hak pasien.
            </p>

            <h2 class="h5 mt-4">1. Data yang dikumpulkan</h2>
            <ul>
                <li>Identitas: nama, nama ibu kandung, NIK, tempat dan tanggal lahir, jenis kelamin, agama, pekerjaan, pendidikan, dan status pernikahan.</li>
                <li>Alamat: alamat sesuai KTP dan alamat domisili saat ini.</li>
                <li>Kontak: nomor telepon/WhatsApp pasien serta nama, hubungan, dan nomor HP kontak darurat.</li>
                <li>Data kunjungan: poli, dokter, jadwal, nomor antrean, dan status layanan.</li>
                <li>Data BPJS bila pasien mendaftar sebagai peserta BPJS.</li>
            </ul>

            <h2 class="h5 mt-4">2. Tujuan penggunaan</h2>
            <ul>
                <li>Menerbitkan nomor rekam medis dan nomor antrean.</li>
                <li>Memverifikasi identitas saat check-in dan pelayanan.</li>
                <li>Menghubungi pasien terkait kunjungan bila diperlukan.</li>
                <li>Memenuhi kewajiban administrasi dan audit layanan klinik.</li>
            </ul>

            <h2 class="h5 mt-4">3. Penyimpanan dan keamanan</h2>
            <p>
                Data disimpan pada sistem SIPAT dengan akses terbatas berdasarkan peran petugas.
                Klinik menerapkan kontrol akses, audit trail, dan backup untuk menjaga ketersediaan
                serta kerahasiaan data.
            </p>

            <h2 class="h5 mt-4">4. Hak pasien</h2>
            <p>
                Pasien dapat meminta informasi, koreksi data, atau penjelasan mengenai pengelolaan
                data dengan menghubungi petugas administrasi Klinik Menganti.
            </p>

            <h2 class="h5 mt-4">5. Kontak</h2>
            <p class="mb-4">
                {{ config('klinik.nama') }}<br>
                {{ config('klinik.alamat') }}<br>
                Telepon: {{ config('klinik.telepon') }}<br>
                WhatsApp: {{ config('klinik.whatsapp') }}
            </p>

            <a href="{{ route('pasien.register') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Pendaftaran</a>
        </div>
    </div>
@endsection
