<?php

namespace App\Http\Controllers;

use App\Models\Kejuruan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class KejuruanController extends Controller
{
    public function index(Request $request)
    {
        $query = Kejuruan::with('ketua');

        if ($request->filled('search')) {
            $search = $this->escapeLike((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_kejuruan', 'like', "%{$search}%")
                    ->orWhere('kode_kejuruan', 'like', "%{$search}%");
            });
        }

        $kejuruans = $query->latest()->paginate(10);
        $users = User::dapatDipilih()->orderBy('username')->get();

        return view('kejuruans.index', compact('kejuruans', 'users'));
    }

    /**
     * Daftar pelatihan milik satu kejuruan (halaman setelah kartu kejuruan diklik).
     */
    public function pelatihans(Kejuruan $kejuruan)
    {
        $kejuruan->load('ketua');

        $pelatihans = $kejuruan->pelatihans()
            ->with(['penanggungJawab', 'jadwals.instruktur'])
            ->withCount(['kurikulums', 'jadwals', 'siswas'])
            ->latest()
            ->get();

        return view('kejuruans.pelatihans', compact('kejuruan', 'pelatihans'));
    }

    public function store(Request $request)
    {
        Gate::authorize('manage-kejuruan');

        $validated = $request->validate([
            'kode_kejuruan' => ['required', 'string', 'max:30', 'unique:kejuruan,kode_kejuruan'],
            'nama_kejuruan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'ketua_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
        ]);

        $kejuruan = Kejuruan::create([
            'kode_kejuruan' => $validated['kode_kejuruan'],
            'nama_kejuruan' => $validated['nama_kejuruan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'id_ketua_kejuruan' => $validated['ketua_id'] ?? null,
        ]);

        if (! empty($validated['ketua_id'])) {
            User::where('id_user', $validated['ketua_id'])->update([
                'kejuruan_id' => $kejuruan->id_kejuruan,
                'role' => 'Ketua Kejuruan',
            ]);
        }

        return redirect()->route('kejuruans.index')->with('success', 'Kejuruan '.$kejuruan->nama_kejuruan.' berhasil ditambahkan.');
    }

    public function update(Request $request, Kejuruan $kejuruan)
    {
        Gate::authorize('manage-kejuruan');

        $validated = $request->validate([
            'kode_kejuruan' => ['required', 'string', 'max:30', 'unique:kejuruan,kode_kejuruan,'.$kejuruan->id_kejuruan.',id_kejuruan'],
            'nama_kejuruan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'ketua_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
        ]);

        $kejuruan->update([
            'kode_kejuruan' => $validated['kode_kejuruan'],
            'nama_kejuruan' => $validated['nama_kejuruan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'id_ketua_kejuruan' => $validated['ketua_id'] ?? null,
        ]);

        if (! empty($validated['ketua_id'])) {
            User::where('id_user', $validated['ketua_id'])->update([
                'kejuruan_id' => $kejuruan->id_kejuruan,
                'role' => 'Ketua Kejuruan',
            ]);
        }

        return redirect()->route('kejuruans.index')->with('success', 'Data kejuruan berhasil diperbarui.');
    }

    public function destroy(Kejuruan $kejuruan)
    {
        Gate::authorize('manage-kejuruan');

        $kejuruan->delete();

        return redirect()->route('kejuruans.index')->with('success', 'Kejuruan berhasil dihapus.');
    }
}
