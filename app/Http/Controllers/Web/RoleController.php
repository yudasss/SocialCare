<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Menampilkan matriks hak akses peran dan permissions.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('roles.manage') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola peran dan permissions.');
        }

        return view('admin.roles.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}

