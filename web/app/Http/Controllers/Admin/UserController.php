<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog,
    ) {}

    public function index(Request $request): View
    {
        $role = $request->query('role');
        $search = $request->query('search');

        $query = User::withCount('registrations')->latest('id');

        if ($role) {
            $query->where('role', $role);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        // Jangan sampai panel kehilangan seluruh admin aktif.
        if ($user->role === 'admin' && $user->is_active) {
            $hasOtherActiveAdmin = User::where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->exists();

            if (! $hasOtherActiveAdmin) {
                return redirect()->back()->with('error', 'Tidak dapat menonaktifkan admin aktif terakhir. Aktifkan admin lain terlebih dahulu.');
            }
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->activityLog->record(
            'user.status_toggled',
            "Akun {$user->name} ({$user->email}, role {$user->role}) {$statusStr}."
        );

        return redirect()->back()->with('success', "Akun {$user->name} berhasil {$statusStr}.");
    }
}
