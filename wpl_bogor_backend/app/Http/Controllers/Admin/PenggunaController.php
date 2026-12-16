<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PenggunaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $role = is_string($request->query('role'))
            ? Role::tryFrom($request->query('role'))
            : null;
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true)
            ? $request->query('status')
            : null;

        $pengguna = User::query()
            ->when($kataKunci !== '', function ($query) use ($kataKunci): void {
                $pola = '%'.$kataKunci.'%';

                $query->where(function ($sub) use ($pola): void {
                    $sub->where('kode_pengguna', 'like', $pola)
                        ->orWhere('nama', 'like', $pola)
                        ->orWhere('email', 'like', $pola)
                        ->orWhere('nomor_telepon', 'like', $pola);
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status === 'aktif', fn ($query) => $query->where('aktif', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('aktif', false))
            ->latest('id_user')
            ->paginate(10)
            ->withQueryString();

        $jumlahPerRole = User::query()
            ->selectRaw('role, count(*) as jumlah')
            ->groupBy('role')
            ->pluck('jumlah', 'role');

        return view('admin.pengguna.index', [
            'pengguna' => $pengguna,
            'kataKunci' => $kataKunci,
            'role' => $role,
            'status' => $status,
            'jumlahPerRole' => $jumlahPerRole,
        ]);
    }

    public function create(): View
    {
        return view('admin.pengguna.create');
    }

    public function store(PenggunaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pengguna = new User;
        $this->isiData($pengguna, $data);
        $pengguna->save();

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', 'Pengguna '.$pengguna->nama.' berhasil ditambahkan.');
    }

    public function edit(User $pengguna): View
    {
        return view('admin.pengguna.edit', compact('pengguna'));
    }

    public function update(PenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $data = $request->validated();
        $roleBaru = Role::from($data['role']);
        $aktifBaru = (bool) $data['aktif'];

        $this->pastikanPerubahanAman($request, $pengguna, $roleBaru, $aktifBaru);

        $this->isiData($pengguna, $data);
        $pengguna->save();

        return redirect()
            ->route('admin.pengguna.edit', $pengguna)
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            throw ValidationException::withMessages([
                'aktif' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $aktifBaru = ! $pengguna->aktif;

        $this->pastikanPerubahanAman($request, $pengguna, $pengguna->role, $aktifBaru);

        $pengguna->aktif = $aktifBaru;
        $pengguna->save();

        return back()->with(
            'status',
            $aktifBaru
                ? 'Akun '.$pengguna->nama.' diaktifkan.'
                : 'Akun '.$pengguna->nama.' dinonaktifkan.',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isiData(User $pengguna, array $data): void
    {
        $pengguna->nama = $data['nama'];
        $pengguna->email = $data['email'];
        $pengguna->nomor_telepon = $data['nomor_telepon'] ?? null;
        $pengguna->role = Role::from($data['role']);
        $pengguna->aktif = (bool) $data['aktif'];

        if (! blank($data['password'] ?? null)) {
            $pengguna->password = $data['password'];
        }
    }

    private function pastikanPerubahanAman(
        Request $request,
        User $pengguna,
        Role $roleBaru,
        bool $aktifBaru,
    ): void {
        $diriSendiri = $pengguna->is($request->user());

        if ($diriSendiri && $roleBaru !== Role::SuperAdmin) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan peran akun sendiri.',
            ]);
        }

        if ($diriSendiri && ! $aktifBaru) {
            throw ValidationException::withMessages([
                'aktif' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        if ($pengguna->role !== Role::SuperAdmin) {
            return;
        }

        if ($roleBaru === Role::SuperAdmin && $aktifBaru) {
            return;
        }

        $adaSuperAdminLain = User::query()
            ->where('role', Role::SuperAdmin)
            ->where('aktif', true)
            ->whereKeyNot($pengguna->getKey())
            ->exists();

        if ($adaSuperAdminLain) {
            return;
        }

        $pesan = 'Minimal harus ada satu akun super admin yang aktif.';
        $kunci = $roleBaru !== Role::SuperAdmin ? 'role' : 'aktif';

        throw ValidationException::withMessages([
            $kunci => $pesan,
        ]);
    }
}
