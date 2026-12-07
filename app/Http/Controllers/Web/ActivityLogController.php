<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ActivityLogIndexRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    private const LIMIT = 1000;

    public function index(ActivityLogIndexRequest $request): View
    {
        $activities = Activity::with(['causer', 'subject'])
            ->when($request->validated('event'), fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($request->validated('date'), fn (Builder $query, string $date) => $query->whereDate('created_at', $date))
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();

        return view('activity-logs.index', [
            'activities' => $activities,
            'limit' => self::LIMIT,
            'events' => Activity::query()->distinct()->orderBy('event')->pluck('event')->filter(),
        ]);
    }

    public function show(Activity $activity): View
    {
        return view('activity-logs.show', ['activity' => $activity->load(['causer', 'subject'])]);
    }
}
