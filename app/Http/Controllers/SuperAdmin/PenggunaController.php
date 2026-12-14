<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StorePenggunaRequest;
use App\Http\Requests\SuperAdmin\UpdatePenggunaRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PenggunaController extends Controller
{
    private function hasIsActiveColumn(): bool
    {
        return Cache::rememberForever('users_has_is_active_v1', fn () => Schema::hasColumn('users', 'is_active'));
    }

    private function hasLastLoginColumn(): bool
    {
        return Cache::rememberForever('users_has_last_login_v1', fn () => Schema::hasColumn('users', 'last_login_at'));
    }

    private function buildWhatsappUrl(?string $rawPhone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 9 ? 'https://wa.me/' . $digits : null;
    }

    public function index(Request $request)
    {
        $roleFilter   = strtolower(trim((string) $request->query('role', 'all')));
        $statusFilter = strtolower(trim((string) $request->query('status', 'all')));
        $sortBy       = strtolower(trim((string) $request->query('sort', 'hierarchy')));
        $search       = trim((string) $request->query('search', ''));
        $hasIsActive  = $this->hasIsActiveColumn();
        $hasLastLogin = $this->hasLastLoginColumn();

        $query = User::query()
            ->withCount(['kendaraans', 'bookings', 'transaksis']);

        if (in_array($roleFilter, ['superadmin', 'kasir', 'customer'], true)) {
            $query->roleGroup($roleFilter);
        }

        if ($hasIsActive && in_array($statusFilter, ['active', 'suspended'], true)) {
            $query->where('is_active', $statusFilter === 'active');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $term = '%' . $search . '%';
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);

                if (preg_match('/(\d+)/', $search, $m)) {
                    $q->orWhere('id', (int) $m[1]);
                }
            });
        }

        match ($sortBy) {
            'newest'     => $query->latest('id'),
            'most_spk'   => $query->orderByDesc('bookings_count')->latest('id'),
            'most_units' => $query->orderByDesc('kendaraans_count')->latest('id'),
            'name_asc'   => $query->orderBy('name'),
            default      => $query->orderByRaw("
                CASE
                    WHEN LOWER(role) IN ('superadmin', 'super_admin', 'owner') THEN 1
                    WHEN LOWER(role) = 'kasir' THEN 2
                    ELSE 3
                END
            ")->latest('id'),
        };

        $users = $query->paginate(15)->withQueryString();

        $suspendedSql = $hasIsActive ? 'COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0)' : '0';
        $statsRow     = User::selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(role, 'customer')) IN ('superadmin', 'super_admin', 'owner') THEN 1 ELSE 0 END), 0) as superadmin,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(role, 'customer')) = 'kasir' THEN 1 ELSE 0 END), 0) as kasir,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(role, 'customer')) NOT IN ('superadmin', 'super_admin', 'owner', 'kasir') THEN 1 ELSE 0 END), 0) as customer,
                {$suspendedSql} as suspended
            ")
            ->first();

        $stats = [
            'total'      => (int) ($statsRow->total ?? 0),
            'superadmin' => (int) ($statsRow->superadmin ?? 0),
            'kasir'      => (int) ($statsRow->kasir ?? 0),
            'customer'   => (int) ($statsRow->customer ?? 0),
            'suspended'  => (int) ($statsRow->suspended ?? 0),
        ];

        return view('superadmin.04-pengguna.index', compact(
            'users',
            'stats',
            'roleFilter',
            'statusFilter',
            'sortBy',
            'search',
            'hasIsActive',
            'hasLastLogin'
        ));
    }

    public function store(StorePenggunaRequest $request)
    {
        $data        = $request->validated();
        $hasIsActive = $this->hasIsActiveColumn();

        $user = DB::transaction(function () use ($data, $hasIsActive) {
            $payload = [
                'name'     => $data['name'],
                'email'    => $data['email'],
                'phone'    => $data['phone'] ?: null,
                'role'     => $data['role'],
                'password' => Hash::make($data['password']),
            ];

            if ($hasIsActive) {
                $payload['is_active'] = (bool) ($data['is_active'] ?? true);
            }

            $created = User::create($payload);

            AuditLog::record(
                'CREATE_USER',
                'User',
                $created->id,
                $created->member_code,
                null,
                [
                    'name'      => $created->name,
                    'email'     => $created->email,
                    'phone'     => $created->phone,
                    'role'      => $created->role,
                    'is_active' => $hasIsActive ? $created->is_active : true,
                ],
                'Pembuatan akun pengguna baru oleh Super Admin'
            );

            return $created;
        });

        return redirect()->route('superadmin.pengguna')
            ->with('success', "Akun {$user->name} ({$user->member_code}) berhasil dibuat dan disinkronkan.");
    }

    public function update(UpdatePenggunaRequest $request, User $user)
    {
        $data        = $request->validated();
        $actor       = Auth::guard('superadmin')->user();
        $hasIsActive = $this->hasIsActiveColumn();

        if ($actor && $actor->id === $user->id) {
            if ($data['role'] !== 'superadmin') {
                return back()->with('error', 'Anda tidak dapat menurunkan peran akun Super Admin yang sedang Anda gunakan.');
            }
            if ($hasIsActive && !($data['is_active'] ?? true)) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Super Admin yang sedang aktif login.');
            }
        }

        if ($user->isSuperAdmin() && $data['role'] !== 'superadmin') {
            $otherSuperAdmins = User::roleGroup('superadmin')->where('id', '!=', $user->id)->count();
            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Sistem wajib memiliki minimal satu akun Super Admin aktif.');
            }
        }

        DB::transaction(function () use ($user, $data, $hasIsActive) {
            $oldValues = [
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'role'      => $user->role,
                'is_active' => $hasIsActive ? (bool) $user->is_active : true,
            ];

            $payload = [
                'name'  => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'role'  => $data['role'],
            ];

            if ($hasIsActive) {
                $payload['is_active'] = (bool) ($data['is_active'] ?? true);
            }

            $user->update($payload);

            $newValues = [
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'role'      => $user->role,
                'is_active' => $hasIsActive ? (bool) $user->is_active : true,
            ];

            AuditLog::record(
                'UPDATE_USER',
                'User',
                $user->id,
                $user->member_code,
                $oldValues,
                $newValues,
                $data['reason'] ?: 'Pembaruan profil & hak akses pengguna oleh Super Admin'
            );
        });

        return redirect()->route('superadmin.pengguna')
            ->with('success', "Data pengguna {$user->name} ({$user->member_code}) berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user)
    {
        if (!$this->hasIsActiveColumn()) {
            return back()->with('error', 'Kolom is_active belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $actor = Auth::guard('superadmin')->user();
        if ($actor && $actor->id === $user->id) {
            return back()->with('error', 'Tidak dapat menangguhkan akun Anda sendiri.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $nextState = !$user->is_active;

        DB::transaction(function () use ($user, $nextState, $validated) {
            $oldState = (bool) $user->is_active;
            $user->update(['is_active' => $nextState]);

            AuditLog::record(
                $nextState ? 'ACTIVATE_USER' : 'SUSPEND_USER',
                'User',
                $user->id,
                $user->member_code,
                ['is_active' => $oldState],
                ['is_active' => $nextState],
                $validated['reason'] ?: ($nextState ? 'Pengaktifan kembali akses akun' : 'Penangguhan akses akun oleh Super Admin')
            );
        });

        $label = $nextState ? 'diaktifkan kembali' : 'ditangguhkan (suspended)';
        return back()->with('success', "Akun {$user->name} ({$user->member_code}) berhasil {$label}.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
            'reason'       => ['nullable', 'string', 'max:255'],
        ], [
            'new_password.required'  => 'Kata sandi baru wajib diisi.',
            'new_password.min'       => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'password' => Hash::make($validated['new_password']),
            ]);

            AuditLog::record(
                'RESET_USER_PASSWORD',
                'User',
                $user->id,
                $user->member_code,
                null,
                ['password_reset' => true, 'target_email' => $user->email],
                $validated['reason'] ?: 'Reset kata sandi akun oleh Super Admin'
            );
        });

        return back()->with('success', "Kata sandi untuk {$user->name} ({$user->member_code}) berhasil direset.");
    }

    public function dossier(User $user)
    {
        $user->load(['kendaraans.tipeKendaraan']);

        $recentBookings = $user->bookings()
            ->with(['kendaraan', 'transaksi'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function ($b) {
                $trx     = $b->transaksi;
                $nominal = data_get($trx, 'total_bayar')
                    ?? data_get($trx, 'total_amount')
                    ?? data_get($trx, 'grand_total')
                    ?? data_get($b, 'total_price')
                    ?? data_get($b, 'total_harga')
                    ?? 0;

                return [
                    'kode'        => data_get($b, 'booking_code') ?? data_get($b, 'kode_booking') ?? ('#BK-' . str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)),
                    'tanggal'     => data_get($b, 'booking_date') ?? data_get($b, 'tanggal_booking') ?? optional($b->created_at)->format('d M Y'),
                    'plate'       => $b->kendaraan?->plate_number ?? '-',
                    'status'      => strtoupper((string) ($b->status ?? 'TERDAFTAR')),
                    'nominal_fmt' => 'Rp ' . number_format((float) $nominal, 0, ',', '.'),
                ];
            });

        $ltv = 0;
        if (Cache::rememberForever('schema_has_transaksis_v1', fn () => Schema::hasTable('transaksis'))) {
            $amountCol = collect(['total_bayar', 'total_amount', 'grand_total'])
                ->first(fn ($c) => Schema::hasColumn('transaksis', $c));

            if ($amountCol) {
                $trxQuery = DB::table('transaksis')->where('user_id', $user->id);
                if (Schema::hasColumn('transaksis', 'payment_status')) {
                    $trxQuery->whereIn(DB::raw('LOWER(payment_status)'), ['paid', 'lunas', 'verified', 'selesai']);
                } elseif (Schema::hasColumn('transaksis', 'status')) {
                    $trxQuery->whereIn(DB::raw('LOWER(status)'), ['paid', 'lunas', 'verified', 'selesai']);
                }
                $ltv = (float) $trxQuery->sum($amountCol);
            }
        }

        $rawPhone = $user->phone ?: ($user->phone_number ?? null);

        return response()->json([
            'user' => [
                'id'          => $user->id,
                'member_code' => $user->member_code,
                'name'        => $user->name,
                'initials'    => $user->initials,
                'email'       => $user->email,
                'phone'       => $rawPhone ?: '-',
                'wa_url'      => $this->buildWhatsappUrl($rawPhone),
                'role_label'  => $user->role_badge_label,
                'is_active'   => $this->hasIsActiveColumn() ? (bool) $user->is_active : true,
                'joined_at'   => optional($user->created_at)->format('d M Y • H:i') ?? '-',
                'last_login'  => ($this->hasLastLoginColumn() && $user->last_login_at)
                    ? $user->last_login_at->format('d M Y • H:i')
                    : 'Belum tercatat',
                'ltv_fmt'     => 'Rp ' . number_format($ltv, 0, ',', '.'),
                'total_spk'   => $user->bookings()->count(),
            ],
            'vehicles' => $user->kendaraans->map(fn ($v) => [
                'plate_number' => $v->plate_number,
                'title'        => method_exists($v, 'getDisplayTitleAttribute') ? $v->display_title : trim($v->brand . ' ' . $v->vehicle_name),
                'roda'         => 'R' . ($v->jumlah_roda ?? 4),
                'tipe'         => $v->tipeKendaraan?->nama_tipe ?? 'Umum',
                'is_primary'   => (bool) $v->is_primary,
            ]),
            'bookings' => $recentBookings,
        ]);
    }

    public function export()
    {
        $query   = User::withCount(['kendaraans', 'bookings'])->orderBy('id');
        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();

        AuditLog::record(
            'EXPORT_DATA_PENGGUNA',
            'User',
            null,
            'CSV-USERS',
            null,
            ['total_users' => User::count()],
            'SuperAdmin mengekspor daftar seluruh pengguna & pelanggan ke CSV',
            $actorId
        );

        $filename = 'Data_Pengguna_ABG_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Member ID', 'Nama Lengkap', 'Email', 'Nomor HP', 'Peran Otoritas', 'Jumlah Unit', 'Jumlah SPK', 'Terdaftar Pada']);
            foreach ($query->cursor() as $u) {
                fputcsv($out, [
                    $u->member_code,
                    $u->name,
                    $u->email,
                    $u->phone ?? '-',
                    $u->role_badge_label,
                    $u->kendaraans_count,
                    $u->bookings_count,
                    optional($u->created_at)->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(User $user)
    {
        $actor = Auth::guard('superadmin')->user();
        if ($actor && $actor->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->isSuperAdmin() && User::roleGroup('superadmin')->count() <= 1) {
            return back()->with('error', 'Akun Super Admin terakhir tidak dapat dihapus.');
        }

        $hasHistory = $user->bookings()->exists() || $user->transaksis()->exists();
        if ($hasHistory) {
            return back()->with('error', "Akun {$user->name} memiliki riwayat booking/transaksi. Gunakan tombol Suspend agar jejak audit keuangan tetap terjaga.");
        }

        DB::transaction(function () use ($user) {
            $snapshot = [
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role'  => $user->role,
            ];
            $code = $user->member_code;
            $id   = $user->id;

            $user->kendaraans()->delete();
            $user->delete();

            AuditLog::record(
                'DELETE_USER',
                'User',
                $id,
                $code,
                $snapshot,
                null,
                'Penghapusan akun tanpa riwayat transaksi oleh Super Admin'
            );
        });

        return redirect()->route('superadmin.pengguna')
            ->with('success', 'Akun pengguna berhasil dihapus secara permanen.');
    }
}
