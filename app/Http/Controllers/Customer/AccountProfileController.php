<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\WorkshopPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    private function currentUser(): User
    {
        $id = Auth::guard('customer')->id() ?? Auth::id();

        /** @var User $user */
        $user = User::query()->findOrFail((int) $id);

        return $user;
    }

    public function show(): View
    {
        $user = $this->currentUser();

        $kendaraanOwnerCol = Cache::rememberForever('schema_kendaraans_owner_col_v1', function () {
            if (!Schema::hasTable('kendaraans')) {
                return null;
            }
            if (Schema::hasColumn('kendaraans', 'user_id')) {
                return 'user_id';
            }
            return Schema::hasColumn('kendaraans', 'customer_id') ? 'customer_id' : null;
        });

        $totalKendaraan = $kendaraanOwnerCol === 'user_id'
            ? $user->kendaraans()->count()
            : ($kendaraanOwnerCol === 'customer_id' ? DB::table('kendaraans')->where('customer_id', $user->id)->count() : 0);

        $bookingOwnerCol = Cache::rememberForever('schema_bookings_owner_col_v1', function () {
            if (!Schema::hasTable('bookings')) {
                return null;
            }
            if (Schema::hasColumn('bookings', 'user_id')) {
                return 'user_id';
            }
            return Schema::hasColumn('bookings', 'customer_id') ? 'customer_id' : null;
        });

        $totalBooking = $bookingOwnerCol === 'user_id'
            ? $user->bookings()->count()
            : ($bookingOwnerCol === 'customer_id' ? DB::table('bookings')->where('customer_id', $user->id)->count() : 0);

        return view('customer.profil.account', [
            'user'           => $user,
            'totalKendaraan' => $totalKendaraan,
            'totalBooking'   => $totalBooking,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->currentUser();

        $validated = $request->validate([
            'name'  => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:8', 'max:25'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required'  => 'Nama pelanggan tidak boleh kosong.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique'   => 'Email tersebut sudah digunakan oleh akun lain.',
        ]);

        $updateData = [
            'name'  => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
        ];

        $hasPhoneCol = Cache::rememberForever('schema_users_has_phone_v1', fn () => Schema::hasColumn('users', 'phone'));
        if ($hasPhoneCol) {
            $normalizedPhone     = WorkshopPresenter::formatWhatsappNumber($validated['phone']);
            $updateData['phone'] = $normalizedPhone !== ''
                ? $normalizedPhone
                : preg_replace('/[^0-9]/', '', (string) $validated['phone']);
        }

        $user->update($updateData);

        return redirect()
            ->route('customer.profil')
            ->with('success', 'Profil berhasil diperbarui! Nama tampilan Anda sekarang: ' . $user->name);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->currentUser();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.min'              => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput();
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('customer.profil')
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
