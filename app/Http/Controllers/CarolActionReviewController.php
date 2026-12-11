<?php

namespace App\Http\Controllers;

use App\Models\CarolActionReview;
use App\Services\CarolActionQueueService;
use App\Services\RoomReadinessDecisionSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarolActionReviewController extends Controller
{
    public function store(
        Request $request,
        string $actionKey,
        string $decision,
        CarolActionQueueService $queue,
        RoomReadinessDecisionSupport $readiness,
    ): RedirectResponse {
        abort_unless(in_array($decision, ['handled', 'dismissed'], true), 404);

        $action = $queue->findCurrentAction($actionKey, $readiness->forToday());
        abort_unless($action, 409, 'This CAROL action changed. Refresh the page to see the current priority list.');

        CarolActionReview::updateOrCreate(
            ['action_key' => $action['key']],
            [
                'source' => $action['source'],
                'title' => $action['title'],
                'evidence' => $action['evidence'],
                'recommendation' => $action['recommendation'],
                'decision' => $decision,
                'user_id' => $request->user()->id,
                'acted_at' => now(),
            ],
        );

        return redirect()->route('admin.frontdesk')->with(
            'status',
            $decision === 'handled' ? 'CAROL action marked handled.' : 'CAROL recommendation dismissed.',
        );
    }
}
