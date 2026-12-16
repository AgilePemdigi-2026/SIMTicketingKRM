<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\FacilityReservation;
use App\Models\TicketOrder;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'tab' => ['nullable', Rule::in(['wisatawan', 'petugas', 'admin'])],
            'status' => ['nullable', 'in:0,1'],
            'activity_date' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $request->input('tab', 'wisatawan');

        $jumlahWisatawan = User::where('role', 'wisatawan')->count();
        $jumlahPetugas = User::where('role', 'petugas')->count();
        $jumlahAdmin = User::where('role', 'admin')->count();

        $query = User::query()
            ->where('role', $tab)
            ->addSelect([
                'last_activity' => DB::table('sessions')
                    ->selectRaw('MAX(last_activity)')
                    ->whereColumn('sessions.user_id', 'users.id'),
            ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status);
        }

        if ($request->filled('activity_date')) {
            $date = $request->activity_date;

            $query->whereExists(function ($q) use ($date) {
                $q->select(DB::raw(1))
                    ->from('sessions')
                    ->whereColumn('sessions.user_id', 'users.id')
                    ->whereDate(
                        DB::raw('to_timestamp(sessions.last_activity)'),
                        $date
                    );
            });
        }

        $pengguna = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pengguna.index', compact(
            'pengguna',
            'tab',
            'jumlahWisatawan',
            'jumlahPetugas',
            'jumlahAdmin'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'phone'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 'petugas',
            'is_active' => true,
        ]);

        app(AuditLogService::class)->record(
            Auth::user(),
            'manajemen_pengguna',
            'create_staff',
            'Membuat akun petugas ' . $user->name,
            User::class,
            $user->id,
            [],
            [
                'role' => 'petugas',
                'is_active' => true,
            ]
        );

        return redirect()
            ->route('admin.pengguna.index', ['tab' => 'petugas'])
            ->with('success', 'Akun Petugas berhasil dibuat.');
    }

    public function show(User $user)
    {
        return view('admin.pengguna.show', compact('user'));
    }

    public function updateRole(Request $request, User $user)
    {
        // Akun Admin tidak dikelola melalui menu ini.
        if ($user->role === 'admin') {
            return back()->with(
                'error',
                'Akun Admin tidak dikelola melalui menu Manajemen Pengguna.'
            );
        }

        $validated = $request->validate([
            'role' => [
                'required',
                Rule::in(['petugas', 'wisatawan']),
            ],
        ]);

        $oldRole = $user->role;

        $user->update([
            'role' => $validated['role'],
        ]);

        app(AuditLogService::class)->record(
            Auth::user(),
            'manajemen_pengguna',
            'update_role',
            'Mengubah role pengguna ' . $user->name,
            User::class,
            $user->id,
            ['role' => $oldRole],
            ['role' => $user->role]
        );

        return back()->with(
            'success',
            'Role pengguna berhasil diperbarui.'
        );
    }

    public function updateStatus(User $user)
    {
        // Akun Admin tidak dikelola melalui menu ini.
        if ($user->role === 'admin') {
            return back()->with(
                'error',
                'Akun Admin tidak dikelola melalui menu Manajemen Pengguna.'
            );
        }

        if ($user->id === Auth::id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menonaktifkan akun sendiri.'
            );
        }

        // Cegah penonaktifan jika pengguna memiliki transaksi aktif.
        if ($user->is_active && $this->hasActiveTransactions($user)) {
            return back()->with(
                'error',
                'Akun tidak dapat dinonaktifkan karena masih memiliki transaksi/reservasi aktif'
            );
        }

        $oldStatus = $user->is_active;

        $user->update([
            'is_active' => !$oldStatus,
        ]);

        app(AuditLogService::class)->record(
            Auth::user(),
            'manajemen_pengguna',
            'update_status',
            'Mengubah status akun pengguna ' . $user->name,
            User::class,
            $user->id,
            ['is_active' => $oldStatus],
            ['is_active' => $user->is_active]
        );

        return back()->with(
            'success',
            $user->is_active
                ? 'Akun pengguna berhasil diaktifkan.'
                : 'Akun pengguna berhasil dinonaktifkan.'
        );
    }

    private function hasActiveTransactions(User $user): bool
    {
        $today = now('Asia/Jakarta')->toDateString();

        // Pesanan tiket yang belum selesai dibayar
        // atau sudah lunas tetapi tanggal kunjungannya belum lewat.
        $hasActiveTicketOrder = TicketOrder::query()
            ->where('user_id', $user->getKey())
            ->whereDate('visit_date', '>=', $today)
            ->where(function ($query) {
                $query->where('status', 'pending_payment')
                    ->orWhereHas('payment', function ($payment) {
                        $payment->whereIn('status', [
                            'pending',
                            'under_review',
                            'rejected',
                            'paid',
                        ]);
                    });
            })
            ->exists();

        if ($hasActiveTicketOrder) {
            return true;
        }

        // Reservasi fasilitas yang masih aktif.
        $hasActiveReservation = FacilityReservation::query()
            ->where('user_id', $user->getKey())
            ->whereDate('visit_date', '>=', $today)
            ->where(function ($query) {
                $query->whereIn('administrative_status', [
                    'approved',
                    'confirmed',
                ])->orWhere(function ($pending) {
                    $pending->where('administrative_status', 'pending')
                        ->where('capacity_hold_until', '>', now('Asia/Jakarta'));
                });
            })
            ->exists();

        return $hasActiveReservation;
    }

}
