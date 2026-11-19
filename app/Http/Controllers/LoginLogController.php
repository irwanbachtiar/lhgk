<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use Illuminate\Http\Request;

class LoginLogController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');

        $logs = LoginLog::query()
            ->when($search, function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            })
            ->orderByDesc('logged_in_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.login-logs', [
            'logs' => $logs,
            'search' => $search,
        ]);
    }
}
