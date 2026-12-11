<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\AuditLogger;
use App\Services\RekamMedisService;
use App\Support\NomorTelepon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AkunPasienController extends Controller
{
    public function __construct(
        private readonly RekamMedisService $rekamMedis,
        private readonly AuditLogger $audit,
    ) {}

    public function formRegister(): View
    {
        return view('pasien.register');
    }

    public function simpanRegister(Request $request): RedirectResponse
    {
        $request->merge([
            'No_Telepon' => NomorTelepon::normalisasi((string) $request->input('No_Telepon')),
            'No_Telepon_Penanggung_Jawab' => NomorTelepon::normalisasi((string) $request->input('No_Telepon_Penanggung_Jawab')),
        ]);

        $data = $request->validate([
            'Nama_Lengkap' => ['required', 'string', 'max:255', 'regex:'.Pasien::POLA_NAMA],
            'Nama_Ibu_Kandung' => ['required', 'string', 'max:255', 'regex:'.Pasien::POLA_NAMA],
            'Tempat_Lahir' => ['required', 'string', 'max:255'],
            'Tgl_Lahir' => ['required', 'date', 'before:today'],
            'Jenis_Kelamin' => ['required', 'in:'.implode(',', Pasien::JENIS_KELAMIN)],
            'NIK' => ['required', 'digits:16', 'unique:PASIEN,NIK'],
            'Alamat' => ['required', 'string', 'max:500'],
            'Alamat_Domisili' => ['required', 'string', 'max:500'],
            'No_Telepon' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/', 'unique:PASIEN,No_Telepon'],
            'Jenis_Pasien' => ['required', 'in:'.implode(',', Pasien::JENIS_PEMBAYARAN)],
            'No_BPJS' => ['nullable', 'required_if:Jenis_Pasien,'.Pasien::JENIS_BPJS, 'string', 'max:50'],
            'Agama' => ['required', 'in:'.implode(',', Pasien::AGAMA)],
            'Pekerjaan' => ['required', 'string', 'max:100'],
            'Status_Pernikahan' => ['nullable', 'string', 'max:50'],
            'Pendidikan' => ['nullable', 'string', 'max:100'],
            'Penanggung_Jawab' => ['required', 'string', 'max:255', 'regex:'.Pasien::POLA_NAMA],
            'Hubungan_Penanggung_Jawab' => ['required', 'in:'.implode(',', Pasien::HUBUNGAN_PENANGGUNG_JAWAB)],
            'No_Telepon_Penanggung_Jawab' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'website' => ['prohibited'],
            'Persetujuan_Privasi' => [config('sipat.privacy_consent', true) ? 'required' : 'nullable', 'accepted'],
        ], [
            'Nama_Lengkap.regex' => 'Nama lengkap tidak boleh mengandung angka atau simbol.',
            'Nama_Ibu_Kandung.regex' => 'Nama ibu kandung tidak boleh mengandung angka atau simbol.',
            'Agama.in' => 'Agama yang dipilih tidak valid.',
            'Penanggung_Jawab.regex' => 'Nama kontak darurat tidak boleh mengandung angka atau simbol.',
            'Alamat_Domisili.required' => 'Alamat domisili wajib diisi.',
            'Hubungan_Penanggung_Jawab.required' => 'Hubungan kontak darurat wajib dipilih.',
            'No_Telepon_Penanggung_Jawab.required' => 'Nomor HP kontak darurat wajib diisi.',
            'No_Telepon_Penanggung_Jawab.regex' => 'Nomor HP kontak darurat tidak valid.',
        ]);

        $pasien = Pasien::create([
            'ID_Pasien' => (string) Str::uuid(),
            'No_RM' => $this->rekamMedis->nomorBaru(),
            'NIK' => $data['NIK'],
            'Nama_Lengkap' => $data['Nama_Lengkap'],
            'Nama_Ibu_Kandung' => $data['Nama_Ibu_Kandung'],
            'Tempat_Lahir' => $data['Tempat_Lahir'],
            'Tgl_Lahir' => $data['Tgl_Lahir'],
            'Jenis_Kelamin' => $data['Jenis_Kelamin'],
            'Alamat' => $data['Alamat'],
            'Alamat_Domisili' => $data['Alamat_Domisili'],
            'No_Telepon' => $data['No_Telepon'],
            'Jenis_Pasien' => $data['Jenis_Pasien'],
            'No_BPJS' => $data['Jenis_Pasien'] === Pasien::JENIS_BPJS ? ($data['No_BPJS'] ?? null) : null,
            'Agama' => $data['Agama'],
            'Pekerjaan' => $data['Pekerjaan'],
            'Status_Pernikahan' => $data['Status_Pernikahan'] ?? null,
            'Pendidikan' => $data['Pendidikan'] ?? null,
            'Penanggung_Jawab' => $data['Penanggung_Jawab'],
            'Hubungan_Penanggung_Jawab' => $data['Hubungan_Penanggung_Jawab'],
            'No_Telepon_Penanggung_Jawab' => $data['No_Telepon_Penanggung_Jawab'],
        ]);

        $deskripsiAudit = "Registrasi akun pasien: {$pasien->No_RM} ({$pasien->Nama_Lengkap})";

        if (config('sipat.privacy_consent', true)) {
            $deskripsiAudit .= ' - menyetujui kebijakan privasi';
        }

        $this->audit->catat('Akun', $deskripsiAudit, abaikanPenggunaAktif: true);

        auth('pasien')->login($pasien);
        $request->session()->regenerate();

        return redirect()
            ->route('pasien.dashboard')
            ->with('sukses', "Pendaftaran berhasil. Nomor rekam medis Anda: {$pasien->No_RM}. Simpan nomor ini untuk berobat berikutnya.");
    }

    public function formLogin(): View
    {
        return view('pasien.login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $request->merge(['No_Telepon' => NomorTelepon::normalisasi((string) $request->input('No_Telepon'))]);

        $data = $request->validate([
            'No_RM' => ['nullable', 'string', 'max:50'],
            'No_Telepon' => ['nullable', 'string', 'max:25'],
            'Tgl_Lahir' => ['nullable', 'date'],
        ]);

        $terisi = collect(['No_RM', 'No_Telepon', 'Tgl_Lahir'])
            ->filter(fn (string $kolom): bool => filled($data[$kolom] ?? null))
            ->count();

        if ($terisi < 2) {
            throw ValidationException::withMessages([
                'No_RM' => 'Isi minimal 2 dari 3 data: nomor RM, nomor HP, atau tanggal lahir.',
            ]);
        }

        $pasien = $this->cariPasien($data);

        if (! $pasien) {
            throw ValidationException::withMessages([
                'No_RM' => 'Data pasien tidak ditemukan atau tidak cocok. Periksa kembali data Anda.',
            ]);
        }

        auth('pasien')->login($pasien);
        $request->session()->regenerate();

        $this->audit->catat('Akun', "Login pasien: {$pasien->No_RM} ({$pasien->Nama_Lengkap})", abaikanPenggunaAktif: true);

        return redirect()->route('pasien.dashboard');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $pasien = auth('pasien')->user();

        if ($pasien instanceof Pasien) {
            $this->audit->catat('Akun', "Logout pasien: {$pasien->No_RM}", abaikanPenggunaAktif: true);
        }

        auth('pasien')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('sukses', 'Anda telah keluar dari akun pasien.');
    }

    private function cariPasien(array $data): ?Pasien
    {
        if (filled($data['No_RM'] ?? null)) {
            $pasien = Pasien::query()->where('No_RM', $data['No_RM'])->first();
        } else {
            $pasien = Pasien::query()->where('No_Telepon', $data['No_Telepon'])->first();
        }

        if (! $pasien) {
            return null;
        }

        if (filled($data['No_Telepon'] ?? null) && $pasien->No_Telepon !== $data['No_Telepon']) {
            return null;
        }

        if (filled($data['Tgl_Lahir'] ?? null) && $pasien->Tgl_Lahir?->toDateString() !== $data['Tgl_Lahir']) {
            return null;
        }

        return $pasien;
    }
}
