<?php

namespace App\Http\Controllers;

use App\Models\Kejuruan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-users');

        $query = User::with([
            'kejuruan',
            'penugasansAktif.pelatihan',
            'penugasansAktif.kejuruan',
        ]);

        $statusAktif = $request->input('status') !== 'Nonaktif';
        $query->where('status_aktif', $statusAktif);

        if ($request->filled('role') && array_key_exists($request->role, User::FILTER_ROLE_UTAMA)) {
            $query->whereIn('role', User::FILTER_ROLE_UTAMA[$request->role]);
        }

        if ($request->filled('kejuruan_id')) {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }

        if ($request->filled('search')) {
            $search = $this->escapeLike((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();
        $roleUtamaOptions = User::ROLES_UTAMA;

        // Saat validasi gagal, buka kembali modal edit dengan data yang tadi diisi.
        $editUser = null;
        $editUserData = null;

        if (old('edit_user_id')) {
            $editUser = User::find(old('edit_user_id'));

            if ($editUser) {
                $editUserData = $editUser->toArray();

                foreach (['nama_lengkap', 'username', 'kejuruan_id', 'telepon'] as $field) {
                    if (old($field) !== null) {
                        $editUserData[$field] = old($field);
                    }
                }

                // Form hanya boleh memakai tiga role utama, termasuk saat
                // data lama masih menyimpan label sub role di kolom role.
                $editUserData['role_utama'] = in_array(old('role'), User::ROLES_UTAMA, true)
                    ? old('role')
                    : $editUser->role_utama;

                $editUserData['status_aktif'] = (bool) old('is_active');
                $editUserData['sub_role_label'] = $editUser->sub_role_label;
            }
        }

        return view('users.index', compact(
            'users',
            'kejuruans',
            'editUser',
            'editUserData',
            'roleUtamaOptions'
        ));
    }

    public function store(Request $request)
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'nama_lengkap' => [
                'required', 'string', 'max:100', 'regex:/^[\pL\pN .,_-]+$/u', 'unique:users,username',
            ],
            'username' => ['nullable', 'string', 'max:50', 'regex:/^[\pL\pN .,_-]+$/u', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(User::ROLES_UTAMA)],
            'kejuruan_id' => ['nullable', 'exists:kejuruan,id_kejuruan'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ], [
            'nama_lengkap.max' => 'Nama Lengkap maksimal 100 karakter.',
            'nama_lengkap.regex' => 'Nama Lengkap hanya boleh berisi huruf, angka, spasi, titik, koma, garis bawah, dan tanda hubung.',
            'nama_lengkap.unique' => 'Username tersebut sudah dipakai akun lain.',
            'username.unique' => 'Username tersebut sudah dipakai akun lain.',
        ]);

        User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => ! empty($validated['username']) ? $validated['username'] : $validated['nama_lengkap'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'kejuruan_id' => $validated['kejuruan_id'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
            'status_aktif' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('users.index')->with('success', 'Akun user baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'nama_lengkap' => [
                'required', 'string', 'max:100', 'regex:/^[\pL\pN .,_-]+$/u',
                Rule::unique('users', 'username')->ignore($user->id_user, 'id_user'),
            ],
            'username' => [
                'nullable', 'string', 'max:50', 'regex:/^[\pL\pN .,_-]+$/u',
                Rule::unique('users', 'username')->ignore($user->id_user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(User::ROLES_UTAMA)],
            'kejuruan_id' => ['nullable', 'exists:kejuruan,id_kejuruan'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ], [
            'nama_lengkap.max' => 'Nama Lengkap maksimal 100 karakter.',
            'nama_lengkap.regex' => 'Nama Lengkap hanya boleh berisi huruf, angka, spasi, titik, koma, garis bawah, dan tanda hubung.',
            'nama_lengkap.unique' => 'Username tersebut sudah dipakai akun lain.',
            'username.unique' => 'Username tersebut sudah dipakai akun lain.',
        ]);

        $resolvedUsername = ! empty($validated['username'])
            ? $validated['username']
            : ($user->username === $user->nama_lengkap ? $validated['nama_lengkap'] : $user->username);

        $data = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $resolvedUsername,
            'role' => $validated['role'],
            'kejuruan_id' => $validated['kejuruan_id'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
            'status_aktif' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);
        $this->nonaktifkanPenugasanJikaTidakBerhak($user);

        return redirect()->route('users.index')->with('success', 'Data user '.$user->nama_lengkap.' berhasil diperbarui.');
    }

    /**
     * Akun tidak dihapus; cukup diaktifkan atau dinonaktifkan.
     */
    public function toggleStatus(User $user)
    {
        Gate::authorize('manage-users');

        if ($user->id_user === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri saat sedang login.');
        }

        $user->update(['status_aktif' => ! $user->status_aktif]);
        $this->nonaktifkanPenugasanJikaTidakBerhak($user);

        $status = $user->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('users.index')
            ->with('success', 'Akun '.$user->nama_lengkap.' berhasil '.$status.'.');
    }

    private function nonaktifkanPenugasanJikaTidakBerhak(User $user): void
    {
        if (! $user->status_aktif || $user->isSuperAdmin()) {
            $user->penugasansAktif()->update(['status' => Penugasan::STATUS_NONAKTIF]);
        }
    }
}
