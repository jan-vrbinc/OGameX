<?php

namespace OGame\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\DirectiveService;
use OGame\Services\PlayerService;

class DirectivesController extends OGameController
{
    public function __construct(
        private DirectiveService $directiveService
    ) {
    }

    /**
     * Render the Directives overlay popup for the selected chapter.
     */
    public function overlay(Request $request, PlayerService $player): View
    {
        // Opening the Directives overview completes the welcome task (5001).
        DirectiveService::recordEvent($player->getId(), 'directives_opened');

        $chapterId = $request->has('chapterId') ? (int) $request->input('chapterId') : null;
        $overview = $this->directiveService->getOverview($player, $chapterId);
        $activeChapter = $overview['chapters'][$overview['activeChapterId']];

        return view('ingame.directives.overlay', [
            'chapters' => $overview['chapters'],
            'activeChapter' => $activeChapter,
            'totalUnclaimedRewards' => $overview['unclaimedCount'],
        ]);
    }

    /**
     * Collect the reward for a single completed directive task.
     */
    public function collectTask(Request $request, PlayerService $player): JsonResponse
    {
        $validated = $request->validate([
            'taskId' => 'required|integer',
        ]);

        $result = $this->directiveService->claimTask($player, (int) $validated['taskId']);
        $result['newAjaxToken'] = csrf_token();

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Collect all unclaimed task rewards and the chapter completion bonus.
     */
    public function collectChapter(Request $request, PlayerService $player): JsonResponse
    {
        $validated = $request->validate([
            'chapterId' => 'required|integer',
        ]);

        $result = $this->directiveService->claimChapter($player, (int) $validated['chapterId']);
        $result['newAjaxToken'] = csrf_token();

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}
