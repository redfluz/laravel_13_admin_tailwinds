<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Authorization;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        $activities = Activity::query()
            ->when($user && ! Authorization::isAdmin($user), fn ($query) => $query->where('causer_id', $user?->id))
            ->latest()
            ->limit(100)
            ->get();

        $causers = User::query()->get()->keyBy('id')->map(fn (User $u) => $u->name);

        return Inertia::render('Activity/Index', [
            'activities' => $activities->map(fn (Activity $a) => [
                'id' => $a->id,
                'log_name' => $a->log_name,
                'description' => $a->description,
                'subject_type' => $a->subject_type,
                'subject_id' => $a->subject_id,
                'causer_type' => $a->causer_type,
                'causer_id' => $a->causer_id,
                'event' => $a->event,
                'attribute_changes' => $a->attribute_changes,
                'properties' => $a->properties,
                'created_at' => $a->created_at,
            ]),
            'causers' => $causers,
        ]);
    }
}
