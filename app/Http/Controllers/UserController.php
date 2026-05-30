<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index()
    {
        $query = User::query();

        if ($search = request('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (request()->filled('status') && request('status') !== 'all') {
            $query->where('is_active', request('status') === 'active');
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => [
                'search' => request('search', ''),
                'status' => request('status', ''),
            ],
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        return Inertia::render('users/Create');
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request)
    {
        DB::transaction(function () use ($request) {
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => $request->role,
                'is_active' => true,
            ]);
        });

        return redirect()->route('users.index')->with('flash', [
            'type' => 'success',
            'message' => 'User berhasil ditambahkan.',
        ]);
    }

    /**
     * Show the form for editing a user.
     */
    public function edit(User $user)
    {
        return Inertia::render('users/Edit', [
            'user' => $user,
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        DB::transaction(function () use ($request, $user) {
            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'role' => $request->role,
            ];

            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            $user->update($data);
        });

        return redirect()->route('users.index')->with('flash', [
            'type' => 'success',
            'message' => 'User berhasil diperbarui.',
        ]);
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'Tidak dapat menghapus akun sendiri.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->delete();
        });

        return redirect()->route('users.index')->with('flash', [
            'type' => 'success',
            'message' => 'User berhasil dihapus.',
        ]);
    }

    /**
     * Toggle active status of the user.
     */
    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'Tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('flash', [
            'type' => 'success',
            'message' => "User berhasil {$status}.",
        ]);
    }
}
