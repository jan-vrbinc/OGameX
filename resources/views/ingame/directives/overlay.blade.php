@php
    use OGame\Facades\AppUtil;
    use OGame\Services\ObjectService;
@endphp
<style>
    #ipioverviewlayer {
        color: #d8e2ec;
    }
    #ipioverviewlayer #ipiOverviewTasklist {
        max-height: none;
        overflow: visible;
        padding-bottom: 16px;
    }
    #ipioverviewlayer #ipiOverviewChapterRewards {
        position: relative;
        left: auto;
        bottom: auto;
        width: 80%;
        margin: 10px auto 0;
        padding: 10px 0;
    }
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemTitle,
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemProgress {
        color: #fff;
    }
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemImage {
        flex-shrink: 0;
        background-position: center;
        background-repeat: no-repeat;
        background-size: contain;
        margin: 8px 0 8px 10px;
    }
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemDescriptionInner,
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemActions,
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemRewards,
    #ipioverviewlayer #ipiOverviewChapterRewards {
        color: #d8e2ec;
    }
    #ipioverviewlayer .ipiTaskItem .ipiTaskItemRewards ul.ipiRewardsList,
    #ipioverviewlayer #ipiOverviewChapterRewards ul.ipiRewardsList {
        align-items: flex-end;
    }
    #ipioverviewlayer .ipiOverviewCollectRewards {
        background: linear-gradient(to bottom, #6aa820 0%, #528d12 50%, #3d6d09 100%);
        background-image: linear-gradient(to bottom, #6aa820 0%, #528d12 50%, #3d6d09 100%);
        border: 1px solid #82c42a;
        border-radius: 3px;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 1px 2px rgba(0, 0, 0, 0.5);
        color: #fff;
        font-weight: 600;
        height: auto;
        line-height: 22px;
        padding: 4px 16px;
        width: auto;
        min-width: 150px;
        box-sizing: border-box;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6);
    }
    #ipioverviewlayer .ipiOverviewCollectRewards:hover {
        background: linear-gradient(to bottom, #78bc28 0%, #5e9f18 50%, #487e0e 100%);
        color: #fff !important;
    }
    #ipioverviewlayer .ipiOverviewCollectRewards.disabled {
        background: linear-gradient(to bottom, #4b5056 0%, #353a40 50%, #262a2e 100%);
        border-color: #5a6066;
        box-shadow: none;
        color: #aaa;
        text-shadow: none;
    }
    #ipioverviewlayer .ipiOverviewCollectRewards.disabled:hover {
        background: linear-gradient(to bottom, #4b5056 0%, #353a40 50%, #262a2e 100%);
        color: #aaa !important;
    }
    #ipioverviewlayer .ipiHintCollect {
        font-weight: bold;
        line-height: 16px;
    }
</style>
<div id="ipioverviewlayer" class="ipiMainContent">
    <div id="ipiOverviewHeadbar">
        {{ __('t_directives.title') }}
    </div>
    <div id="ipiOverviewContent">
        <ul id="ipiOverviewChapters">
            @foreach ($chapters as $chapter)
                @php
                    $chapterClasses = ['ipiChapterItem', 'btn_blue'];
                    if ($chapter['id'] === $activeChapter['id']) {
                        $chapterClasses[] = 'active';
                    }
                    if ($chapter['claimed']) {
                        $chapterClasses[] = 'claimed';
                    } elseif ($chapter['completed']) {
                        $chapterClasses[] = 'completed';
                    }
                @endphp
                <li class="{{ implode(' ', $chapterClasses) }}" data-chapter-id="{{ $chapter['id'] }}">
                    <a href="{{ route('directives.overlay', ['chapterId' => $chapter['id']]) }}"
                       class="overlay ipiOverviewSelectChapter"
                       data-overlay-same="1">
                        {{ $chapter['roman'] }}
                        @if ($chapter['claimed'] || $chapter['completed'])
                            <span class="ipiChapterCompletedMark">
                                <img src="/img/icons/b1c7ef5b1164eba44e55b7f6d25d35.gif" alt="">
                            </span>
                        @endif
                        @if ($chapter['unclaimedCount'] > 0)
                            <span class="ipiHintCollect">{{ $chapter['unclaimedCount'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div id="ipiOverviewChapterTitle">
            {{ __('t_directives.chapters.' . $activeChapter['id']) }}
        </div>

        <div id="ipiOverviewTasklist">
            @foreach ($activeChapter['tasks'] as $task)
                @php
                    $progressPercent = $task['total'] > 0 ? min(100, ($task['progress'] / $task['total']) * 100) : 0;
                    $progressColor = $progressPercent >= 100 ? '#4f4f4f' : '#5a5716';
                    $progressStyle = $progressPercent > 0
                        ? "background: linear-gradient(90deg, {$progressColor} {$progressPercent}%, transparent {$progressPercent}%);"
                        : '';
                @endphp
                <div class="ipiTaskItem" data-taskid="{{ $task['id'] }}" data-state="{{ $task['state'] }}">
                    <div class="ipiTaskItemHeader">
                        <div class="ipiTaskItemTitle">
                            {{ __('t_directives.tasks.' . $task['id'] . '.title') }}
                            <span class="ipiTaskCompletedMark">
                                <img src="/img/icons/b1c7ef5b1164eba44e55b7f6d25d35.gif" alt="">
                            </span>
                        </div>
                        <div class="ipiTaskItemProgress"
                             data-progress="{{ $task['progress'] }}"
                             data-total="{{ $task['total'] }}"
                             style="{{ $progressStyle }}">
                            {{ $task['progress'] }} / {{ $task['total'] }}
                        </div>
                        <div class="ipiTaskItemTrack"
                             data-target="{{ $task['id'] }}"
                             @if ($task['state'] !== 'completed') style="cursor: default;" @endif>
                            @if ($task['state'] === 'collected')
                                {{ __('t_directives.collected') }}
                            @elseif ($task['state'] === 'completed')
                                {{ __('t_directives.collect_reward') }}
                            @else
                                {{ __('t_directives.in_progress') }}
                            @endif
                        </div>
                    </div>

                    <div class="ipiTaskItemContent">
                        <div class="ipiTaskItemContentInner">
                            <div class="ipiTaskItemDescription">
                                <div class="ipiTaskItemImage"
                                     style="background-image: url('{{ $task['image'] }}');"></div>
                                <div class="ipiTaskItemDescriptionInner">
                                    {{ __('t_directives.tasks.' . $task['id'] . '.description') }}
                                </div>
                            </div>
                            <div class="ipiTaskItemContentSplit">
                                <div class="ipiTaskItemActions">
                                    {{ __('t_directives.actions_heading') }}
                                    <ul class="ipiTaskItemActionsList">
                                        @foreach ($task['actions'] as $action)
                                            <li class="ipiActionItem">
                                                {{ __('t_directives.actions.' . $action['key']) }}
                                                @if ($action['completed'])
                                                    <span class="ipiActionCompletedMark">
                                                        <img src="/img/icons/b1c7ef5b1164eba44e55b7f6d25d35.gif" alt="">
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div class="ipiTaskItemRewards">
                                    {{ __('t_directives.rewards_heading') }}
                                    <ul class="ipiRewardsList">
                                        @if ($task['rewards']['metal'] > 0)
                                            <li class="ipiRewardItem">
                                                <span class="resourceReward resource-0 tooltip"
                                                      title="{{ __('t_ingame.layout.res_metal') }}: {{ AppUtil::formatNumber($task['rewards']['metal']) }}">
                                                    {{ AppUtil::formatNumber($task['rewards']['metal']) }}
                                                </span>
                                            </li>
                                        @endif
                                        @if ($task['rewards']['crystal'] > 0)
                                            <li class="ipiRewardItem">
                                                <span class="resourceReward resource-1 tooltip"
                                                      title="{{ __('t_ingame.layout.res_crystal') }}: {{ AppUtil::formatNumber($task['rewards']['crystal']) }}">
                                                    {{ AppUtil::formatNumber($task['rewards']['crystal']) }}
                                                </span>
                                            </li>
                                        @endif
                                        @if ($task['rewards']['deuterium'] > 0)
                                            <li class="ipiRewardItem">
                                                <span class="resourceReward resource-2 tooltip"
                                                      title="{{ __('t_ingame.layout.res_deuterium') }}: {{ AppUtil::formatNumber($task['rewards']['deuterium']) }}">
                                                    {{ AppUtil::formatNumber($task['rewards']['deuterium']) }}
                                                </span>
                                            </li>
                                        @endif
                                        @if ($task['rewards']['dark_matter'] > 0)
                                            <li class="ipiRewardItem">
                                                <span class="resourceReward resource-4 tooltip"
                                                      title="{{ __('t_ingame.layout.res_dark_matter') }}: {{ AppUtil::formatNumber($task['rewards']['dark_matter']) }}">
                                                    {{ AppUtil::formatNumber($task['rewards']['dark_matter']) }}
                                                </span>
                                            </li>
                                        @endif
                                        @foreach ($task['rewards']['units'] as $unitMachineName => $unitAmount)
                                            @php
                                                $unitObject = ObjectService::getUnitObjectByMachineName($unitMachineName);
                                                $unitRewardImage = $unitMachineName === 'colony_ship'
                                                    ? '/img/objects/hq/colonyShip.webp'
                                                    : '/img/objects/units/' . $unitMachineName . '_small.jpg';
                                            @endphp
                                            <li class="ipiRewardItem">
                                                <span class="technologyReward tooltip"
                                                      title="{{ $unitObject->title }}: {{ $unitAmount }}">
                                                    <img src="{{ $unitRewardImage }}"
                                                         alt="{{ $unitObject->title }}">
                                                    {{ $unitAmount }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <div class="ipiTaskItemContentCollect">
                                <a href="javascript:void(0);"
                                   class="claimTaskRewards ipiOverviewCollectRewards {{ $task['state'] !== 'completed' ? 'disabled' : '' }}"
                                   data-target="{{ $task['id'] }}">
                                    @if ($task['state'] === 'collected')
                                        {{ __('t_directives.collected') }}
                                    @else
                                        {{ __('t_directives.collect_reward') }}
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="ipiOverviewChapterRewards">
            <div>
                <span>{{ __('t_directives.chapter_rewards_heading') }}</span>
                <ul class="ipiRewardsList">
                    @if ($activeChapter['rewards']['metal'] > 0)
                        <li class="ipiRewardItem">
                            <span class="resourceReward resource-0 tooltip"
                                  title="{{ __('t_ingame.layout.res_metal') }}: {{ AppUtil::formatNumber($activeChapter['rewards']['metal']) }}">
                                {{ AppUtil::formatNumber($activeChapter['rewards']['metal']) }}
                            </span>
                        </li>
                    @endif
                    @if ($activeChapter['rewards']['crystal'] > 0)
                        <li class="ipiRewardItem">
                            <span class="resourceReward resource-1 tooltip"
                                  title="{{ __('t_ingame.layout.res_crystal') }}: {{ AppUtil::formatNumber($activeChapter['rewards']['crystal']) }}">
                                {{ AppUtil::formatNumber($activeChapter['rewards']['crystal']) }}
                            </span>
                        </li>
                    @endif
                    @if ($activeChapter['rewards']['deuterium'] > 0)
                        <li class="ipiRewardItem">
                            <span class="resourceReward resource-2 tooltip"
                                  title="{{ __('t_ingame.layout.res_deuterium') }}: {{ AppUtil::formatNumber($activeChapter['rewards']['deuterium']) }}">
                                {{ AppUtil::formatNumber($activeChapter['rewards']['deuterium']) }}
                            </span>
                        </li>
                    @endif
                    @if ($activeChapter['rewards']['dark_matter'] > 0)
                        <li class="ipiRewardItem">
                            <span class="resourceReward resource-4 tooltip"
                                  title="{{ __('t_ingame.layout.res_dark_matter') }}: {{ AppUtil::formatNumber($activeChapter['rewards']['dark_matter']) }}">
                                {{ AppUtil::formatNumber($activeChapter['rewards']['dark_matter']) }}
                            </span>
                        </li>
                    @endif
                </ul>
            </div>
            <div>
                <a href="javascript:void(0);"
                   class="claimRewards ipiOverviewCollectRewards {{ ($activeChapter['claimed'] || !$activeChapter['completed']) ? 'disabled' : '' }}"
                   data-target="{{ $activeChapter['id'] }}">
                    @if ($activeChapter['claimed'])
                        {{ __('t_directives.chapter_completed') }}
                    @else
                        {{ __('t_directives.collect_all') }}
                    @endif
                </a>
            </div>
        </div>
    </div>
    <div id="ipiOverviewFooter"></div>
</div>

<script type="text/javascript">
    (function () {
        const layer = document.getElementById('ipioverviewlayer');
        if (!layer) {
            return;
        }

        const loadingIndicator = $('#ipiOverviewContent').ogameLoadingIndicator();
        const collectTaskUrl = @json(route('directives.collect-task'));
        const collectChapterUrl = @json(route('directives.collect-chapter'));
        const locaCollected = @json(__('t_directives.collected'));
        const locaChapterCompleted = @json(__('t_directives.chapter_completed'));

        function getCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : (window.token ?? '');
        }

        function updateBadge(container, count) {
            if (!container) {
                return;
            }
            const parsed = parseInt(count, 10) || 0;
            let badge = container.querySelector('.ipiHintCollect');
            if (parsed > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'ipiHintCollect';
                    container.appendChild(badge);
                }
                badge.textContent = String(parsed);
            } else if (badge) {
                badge.remove();
            }
        }

        function syncBadges(chapterUnclaimed, totalUnclaimed) {
            const activeTabLink = layer.querySelector('#ipiOverviewChapters .ipiChapterItem.active a');
            updateBadge(activeTabLink, chapterUnclaimed);
            const sidebarHead = document.querySelector('#ipimenucomponent .ipiMenuHead');
            updateBadge(sidebarHead, totalUnclaimed);
        }

        function markTaskCollected(taskItem) {
            if (!taskItem) {
                return;
            }
            taskItem.setAttribute('data-state', 'collected');
            const track = taskItem.querySelector('.ipiTaskItemTrack');
            if (track) {
                track.textContent = locaCollected;
                track.style.cursor = 'default';
            }
            const button = taskItem.querySelector('.ipiTaskItemContentCollect .claimTaskRewards');
            if (button) {
                button.textContent = locaCollected;
                button.classList.add('disabled');
            }
        }

        function postDirective(url, payload, onSuccess) {
            loadingIndicator.show();
            $.ajax({
                url: url,
                method: 'POST',
                dataType: 'json',
                data: payload,
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken()
                }
            }).done(function (result) {
                loadingIndicator.hide();
                if (result && result.newAjaxToken) {
                    window.token = result.newAjaxToken;
                }
                if (!result || result.success !== true) {
                    if (result && result.error) {
                        fadeBox(result.error, true);
                    }
                    return;
                }
                onSuccess(result);
            }).fail(function (xhr) {
                loadingIndicator.hide();
                const error = xhr && xhr.responseJSON && xhr.responseJSON.error
                    ? xhr.responseJSON.error
                    : @json(__('t_ingame.layout.js_internal_error'));
                fadeBox(error, true);
            });
        }

        function collectTask(taskId) {
            postDirective(collectTaskUrl, { taskId: taskId }, function (result) {
                markTaskCollected(layer.querySelector('.ipiTaskItem[data-taskid="' + taskId + '"]'));
                syncBadges(result.unclaimedRewards, result.totalUnclaimedRewards);
                if (typeof getAjaxResourcebox === 'function') {
                    getAjaxResourcebox();
                }
                fadeBox(result.claimedRewardsRendered || '', false);
            });
        }

        function collectChapter(chapterId) {
            postDirective(collectChapterUrl, { chapterId: chapterId }, function (result) {
                const chapterBtn = layer.querySelector('#ipiOverviewChapterRewards .ipiOverviewCollectRewards');
                if (chapterBtn) {
                    chapterBtn.classList.add('disabled');
                    chapterBtn.textContent = locaChapterCompleted;
                }
                layer.querySelectorAll('.ipiTaskItem:not([data-state="collected"])').forEach(markTaskCollected);
                const activeTab = layer.querySelector('#ipiOverviewChapters .ipiChapterItem.active');
                if (activeTab) {
                    activeTab.classList.remove('completed');
                    activeTab.classList.add('claimed');
                }
                syncBadges(result.unclaimedRewards, result.totalUnclaimedRewards);
                if (typeof getAjaxResourcebox === 'function') {
                    getAjaxResourcebox();
                }
                fadeBox(result.claimedRewardsRendered || '', false);
            });
        }

        layer.querySelectorAll('.ipiOverviewSelectChapter').forEach(function (linkElement) {
            linkElement.addEventListener('click', function () {
                loadingIndicator.show();
            });
        });

        layer.querySelectorAll('.ipiTaskItem').forEach(function (taskItem) {
            const taskId = parseInt(taskItem.getAttribute('data-taskid'), 10) || 0;
            const titleEl = taskItem.querySelector('.ipiTaskItemTitle');
            const contentEl = taskItem.querySelector('.ipiTaskItemContent');

            if (titleEl && contentEl) {
                titleEl.addEventListener('click', function () {
                    if (taskItem.classList.contains('active')) {
                        taskItem.classList.remove('active');
                        $(contentEl).slideUp();
                    } else {
                        taskItem.classList.add('active');
                        $(contentEl).slideDown();
                    }
                });
            }

            if (taskId === 5001 && taskItem.getAttribute('data-state') !== 'collected' && contentEl) {
                taskItem.classList.add('active');
                $(contentEl).show();
            }

            const trackEl = taskItem.querySelector('.ipiTaskItemTrack');
            if (trackEl) {
                trackEl.addEventListener('click', function () {
                    if (taskItem.getAttribute('data-state') === 'completed') {
                        collectTask(taskId);
                    }
                });
            }

            const collectBtn = taskItem.querySelector('.claimTaskRewards');
            if (collectBtn) {
                collectBtn.addEventListener('click', function () {
                    if (taskItem.getAttribute('data-state') === 'completed') {
                        collectTask(taskId);
                    }
                });
            }
        });

        const chapterCollectBtn = layer.querySelector('#ipiOverviewChapterRewards .claimRewards');
        if (chapterCollectBtn) {
            chapterCollectBtn.addEventListener('click', function () {
                if (chapterCollectBtn.classList.contains('disabled')) {
                    return;
                }
                const chapterId = parseInt(chapterCollectBtn.getAttribute('data-target'), 10) || 0;
                if (chapterId > 0) {
                    collectChapter(chapterId);
                }
            });
        }

        // Opening the overlay may have just completed task 5001 on the server.
        syncBadges(
            {{ (int) $activeChapter['unclaimedCount'] }},
            {{ (int) $totalUnclaimedRewards }}
        );

        if (typeof initTooltips === 'function') {
            initTooltips('#ipioverviewlayer');
        }
    })();
</script>
