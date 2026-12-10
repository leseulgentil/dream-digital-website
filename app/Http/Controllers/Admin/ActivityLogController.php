<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'event' => ['nullable', 'string', 'max:60'],
            'q' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($filters['user_id'] ?? null, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['event'] ?? null, fn ($query, $event) => $query->where('event', $event))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(function ($inner) use ($search): void {
                $inner->where('description', 'like', '%' . $search . '%')->orWhere('ip_address', 'like', $search . '%');
            }))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from . ' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', $to . ' 23:59:59'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.activity-log.index', [
            'logs' => $logs,
            'filters' => $filters,
            'events' => ActivityLog::EVENTS,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }
}
