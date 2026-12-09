<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    /**
     * Ambil instance Eloquent App\Models\User yang sedang login
     */
    private function currentUser(): User
    {
        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());

        return $user;
    }

    public function show(): View
    {
        $user = $this->currentUser();

        $totalKendaraan = 0;
        if (Schema::hasTable('kendaraans')) {
            if (Schema::hasColumn('kendaraans', 'user_id')) {
                $totalKendaraan = $user->kendaraans()->count();
            } elseif (Schema::hasColumn('kendaraans', 'customer_id')) {
                $totalKendaraan = DB::table('kendaraans')->where('customer_id', $user->id)->count();
            }
        }

        $totalBooking = 0;
        if (Schema::hasTable('bookings')) {
            if (Schema::hasColumn('bookings', 'user_id')) {
                $totalBooking = $user->bookings()->count();
            } elseif (Schema::hasColumn('bookings', 'customer_id')) {
                $totalBooking = DB::table('bookings')->where('customer_id', $user->id)->count();
            }
        }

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
            'name'  => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
        ];

        if (Schema::hasColumn('users', 'phone')) {
            $updateData['phone'] = preg_replace('/[^0-9+]/', '', $validated['phone']);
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
