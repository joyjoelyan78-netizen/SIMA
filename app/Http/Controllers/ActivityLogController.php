<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = ActivityLog::with('user')->orderByDesc('id');
        if ($request->filled('module')) {
            $q->where('module', $request->module);
        }
        if ($request->filled('action')) {
            $q->where('action', $request->action);
        }
        if ($request->filled('q')) {
            $q->where(fn ($w) => $w->where('description', 'like', '%'.$request->q.'%')->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$request->q.'%')));
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->date('to'));
        }

        return view('pengaturan.log', [
            'items' => $q->paginate(30)->withQueryString(),
            'modules' => ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module'),
            'actions' => ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
