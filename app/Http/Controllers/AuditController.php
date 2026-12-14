<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Read-only. There is no route that changes or removes an entry. */
class AuditController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', Rule::enum(AuditEvent::class)],
            'user' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ]);
        $date = isset($filters['date']) ? CarbonImmutable::parse($filters['date']) : null;

        return Inertia::render('audit/index', [
            'filters' => [
                'event' => $filters['event'] ?? null,
                'user' => isset($filters['user']) ? (string) $filters['user'] : null,
                'date' => $filters['date'] ?? null,
            ],
            'events' => array_column(AuditEvent::cases(), 'value'),
            'users' => User::withTrashed()->orderBy('name')->get(['id', 'name']),
            'entries' => AuditLog::query()->with('causer')
                ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
                ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))
                ->when($date, fn ($q, $day) => $q->whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()]))
                ->latest('id')->paginate(25)->withQueryString()
                ->through(AuditPresenter::entry(...)),
        ]);
    }
}
