<?php

namespace App\Http\Controllers;

use App\Models\BarangPelatihan;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penilaian;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isManajemen()) {
            return $this->manajemenDashboard($user);
        }

        if (in_array($user->role, ['Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab'], true)) {
            return $this->instrukturDashboard($user);
        }

        $stats = [
            'total_kejuruan' => Kejuruan::count(),
            'total_skkni' => Skkni::count(),
            'skkni_pending' => Skkni::where('status', 'draft')->count(),
            'total_pelatihan' => Pelatihan::count(),
            'pelatihan_berjalan' => Pelatihan::where('status', 'berjalan')->count(),
            'total_siswa' => Siswa::count(),
            'total_instruktur' => User::where('role', 'Instruktur')->count(),
            'total_user' => User::count(),
            'total_kurikulum' => Kurikulum::count(),
            'total_jadwal' => JadwalPelajaran::count(),
            'total_barang' => BarangPelatihan::count(),
            'total_penilaian' => Penilaian::count(),
        ];

        $userDistribution = $this->userDistribution();

        $kejuruans = Kejuruan::with('ketua')
            ->withCount('pelatihans')
            ->latest()
            ->take(5)
            ->get();

        $skknis = Skkni::with(['kejuruan', 'creator'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.index', compact('user', 'stats', 'userDistribution', 'kejuruans', 'skknis'));
    }

    private function manajemenDashboard(User $user)
    {
        $stats = [
            'total_kejuruan' => Kejuruan::count(),
            'total_pelatihan' => Pelatihan::count(),
            'pelatihan_aktif' => Pelatihan::where('status', 'berjalan')->count(),
            'total_peserta' => Siswa::count(),
        ];

        $kejuruans = Kejuruan::with('ketua')
            ->withCount('pelatihans')
            ->orderBy('nama_kejuruan')
            ->get();

        $pelatihans = Pelatihan::with(['kejuruan', 'penanggungJawab', 'jadwals.instruktur'])
            ->withCount('siswas')
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.manajemen', compact('user', 'stats', 'kejuruans', 'pelatihans'));
    }

    /**
     * Beranda untuk keluarga instruktur (Instruktur, Ketua Kejuruan,
     * Penanggung Jawab, dan Pengelola Pelatihan).
     */
    protected function instrukturDashboard(User $user)
    {
        $skkniTerverifikasi = Skkni::where('status', 'berlaku')->count();
        $pelatihanAktif = Pelatihan::where('status', 'berjalan')->count();
        $totalPeserta = Siswa::count();

        $skknis = Skkni::with('kejuruan')
            ->where('status', 'berlaku')
            ->latest()
            ->take(2)
            ->get();

        $pelatihans = Pelatihan::with(['kejuruan', 'kurikulums'])
            ->withCount('siswas')
            ->where('status', 'berjalan')
            ->latest()
            ->take(3)
            ->get();

        return view('dashboard.instruktur', compact(
            'user',
            'skkniTerverifikasi',
            'pelatihanAktif',
            'totalPeserta',
            'skknis',
            'pelatihans'
        ));
    }

    /**
     * Komposisi seluruh user, dikelompokkan berdasarkan role dan kejuruan.
     *
     * @return array<int, array{label: string, count: int, color: string}>
     */
    protected function userDistribution(): array
    {
        $colors = [
            'Super Admin' => '#7c3aed',
            'Manajemen' => '#64748b',
            'Ketua Kejuruan' => '#f59e0b',
            'Penanggung Jawab' => '#0ea5e9',
            'Instruktur' => '#3b82f6',
        ];

        $grouped = User::with('kejuruan')
            ->get(['id_user', 'role', 'kejuruan_id'])
            ->groupBy(fn (User $user): string => $user->role.'|'.($user->kejuruan_id ?? 0))
            ->sortKeys();

        $distribution = [];

        foreach ($grouped as $users) {
            $user = $users->first();
            $label = $user->kejuruan
                ? $user->role.' - '.$user->kejuruan->nama_kejuruan
                : $user->role;

            $distribution[] = [
                'label' => $label,
                'count' => $users->count(),
                'color' => $colors[$user->role] ?? '#94a3b8',
            ];
        }

        return $distribution;
    }
}
