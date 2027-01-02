@extends('ingame.layouts.main')

@section('content')

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <style>
        #productionqueuecomponent .queueInfos {
            min-height: 68px;
            align-items: stretch;
        }
        #productionqueuecomponent .queueInfos.moon {
            min-height: 58px !important;
        }
        #productionqueuecomponent .planetInfo {
            flex: 0 0 128px;
            width: 128px;
            padding: 4px 6px 4px 2px;
            justify-content: center;
            cursor: pointer;
        }
        #productionqueuecomponent .planetInfo:hover .planetName {
            color: #9c0;
        }
        #productionqueuecomponent .planetTitle {
            max-width: 100%;
        }
        #productionqueuecomponent .planetName {
            font-size: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 96px;
        }
        #productionqueuecomponent .planetCoods {
            flex-grow: 0;
            color: #848484;
            margin-top: 2px;
        }
        #productionqueuecomponent .queues {
            flex: 1 1 auto;
            width: auto;
            flex-wrap: nowrap;
            gap: 4px;
        }
        #productionqueuecomponent .singleQueueWithTitle {
            flex: 1 1 0;
            width: auto;
            min-width: 0;
            min-height: 60px;
        }
        #productionqueuecomponent .production {
            align-items: center;
            margin-top: 4px;
            padding: 2px 4px;
            gap: 6px;
        }
        #productionqueuecomponent .productionIcon {
            flex: 0 0 35px;
            border-radius: 3px;
        }
        #productionqueuecomponent .singleQueueTexts {
            min-width: 0;
            width: auto;
        }
        #productionqueuecomponent .pqItemTitle {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #productionqueuecomponent .pqQueuedCount {
            color: #6f9fc8;
            font-size: 10px;
        }
        #productionqueuecomponent .planetQueues.research {
            padding: 6px 10px;
            gap: 8px;
        }
        #productionqueuecomponent .planetQueues.research > div {
            width: auto;
        }
        #productionqueuecomponent .planetQueues.research .researchTitle {
            flex: 0 0 118px;
            min-width: 118px;
        }
        #productionqueuecomponent .planetQueues.research .researchIcon {
            flex: 1 1 auto;
            justify-content: flex-start;
            min-width: 0;
        }
        #productionqueuecomponent .planetQueues.research .pqResearchPlanet {
            color: #848484;
            font-size: 10px;
            margin-left: 4px;
        }
        #productionqueuecomponent .planetQueues.research .pqResearchMeta {
            flex: 0 0 110px;
            text-align: center;
        }
        #productionqueuecomponent .planetQueues.research .pqResearchRight {
            flex: 0 0 130px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
        #productionqueuecomponent .planetQueues.research .linkDetails {
            height: auto;
        }
        #productionqueuecomponent .pqEmptyState {
            color: rgba(168, 168, 168, 0.75);
            text-align: center;
            padding: 12px;
        }
        #productionqueuecomponent .pqResourcesGrid {
            width: 100%;
            padding: 6px 8px 3px 8px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            column-gap: 8px;
            row-gap: 1px;
            font-size: 10px;
            line-height: 14px;
        }
        #productionqueuecomponent .pqResRow {
            display: flex;
            justify-content: space-between;
            gap: 4px;
            white-space: nowrap;
        }
        #productionqueuecomponent .pqResLabel {
            color: #848484;
        }
        #productionqueuecomponent .pqResValue {
            color: #cfcbc2;
            font-weight: bold;
        }
        #productionqueuecomponent .pqResourcesBox .singleQueue {
            justify-content: center;
        }
    </style>

    <div id="productionqueuecomponent" class="maincontent">
        <div id="inhalt">
            <div id="planet" class="shortHeader" style="background-image:url({{ asset('img/headers/overview/' . $header_filename) }}.jpg);">
                <h2>{{ __('t_ingame.productionqueue.page_title') }}</h2>
            </div>
            <div class="c-left"></div>
            <div class="c-right"></div>

            <div id="buttonz">
                <div class="header">
                    <h2>{{ __('t_ingame.productionqueue.page_title') }}</h2>
                </div>
                <div class="content">
                    {{-- Global Research row --}}
                    <div class="planetQueues research" onclick="pqChangeTarget(this)" data-target-url="{{ $research_target_url }}">
                        <div class="researchTitle">{{ __('t_ingame.productionqueue.research') }}</div>
                        @if ($research_summary !== null)
                            <div class="researchIcon">
                                <img class="productionIcon" src="{{ $research_summary['img_url'] }}" alt="{{ $research_summary['title'] }}">
                                <span>
                                    {{ $research_summary['title'] }}
                                    <span class="pqResearchPlanet">({{ $research_summary['planet_name'] }} [{{ $research_summary['planet_coordinates'] }}])</span>
                                </span>
                            </div>
                            <div class="pqResearchMeta productionLevel">
                                {{ __('t_ingame.productionqueue.level', ['level' => $research_summary['level_target']]) }}
                                @if ($research_summary['queued_count'] > 0)
                                    <span class="pqQueuedCount tooltipHTML" title="{{ __('t_ingame.productionqueue.queued_title') }}|{!! $research_summary['queued_summary'] !!}">
                                        (+{{ $research_summary['queued_count'] }})
                                    </span>
                                @endif
                            </div>
                            <div class="pqResearchRight">
                                <div class="productionTimer">
                                    <time class="countdown pqResearchCountdown" data-segments="2">{{ \OGame\Facades\AppUtil::formatTimeDuration($research_summary['time_countdown']) }}</time>
                                </div>
                                <div class="linkDetails">
                                    <span class="link">{{ __('t_ingame.productionqueue.go_to_research') }}</span>
                                </div>
                            </div>
                        @else
                            <div class="researchQueueInfos">
                                <span style="color: rgba(168, 168, 168, 0.7);">{{ __('t_ingame.productionqueue.no_research') }}</span>
                            </div>
                            <div class="pqResearchRight">
                                <div class="productionTimer"></div>
                                <div class="linkDetails">
                                    <span class="link">{{ __('t_ingame.productionqueue.go_to_research') }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Planets / Moons tabs --}}
                    <div class="spaceObjectSelection">
                        <div class="spaceObjectTab planet" onclick="switchProductionTab('planet')">
                            {{ __('t_ingame.productionqueue.tab_planets', ['count' => count($planet_rows)]) }}
                        </div>
                        <div class="spaceObjectTab moon inactive" onclick="switchProductionTab('moon')">
                            {{ __('t_ingame.productionqueue.tab_moons', ['count' => count($moon_rows)]) }}
                        </div>
                        <div class="none"></div>
                    </div>

                    {{-- Planets tab content --}}
                    <div class="planetProduction">
                        @foreach ($planet_rows as $row)
                            @include('ingame.productionqueue.partials.space-object-card', ['row' => $row])
                        @endforeach
                    </div>

                    {{-- Moons tab content --}}
                    <div class="moonProduction">
                        @forelse ($moon_rows as $row)
                            @include('ingame.productionqueue.partials.space-object-card', ['row' => $row])
                        @empty
                            <div class="planetQueues">
                                <div class="pqEmptyState">{{ __('t_ingame.productionqueue.no_moons') }}</div>
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="footer"></div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        (function () {
            if (typeof CountdownTimer !== 'function') {
                return;
            }
            window.__ogamexPageTimers = window.__ogamexPageTimers || [];
            var reloadUrl = '{{ route('productionqueue.index') }}';
            var registerTimer = function (className, seconds) {
                if (seconds <= 0) {
                    return;
                }
                var instance = new CountdownTimer(className, seconds, reloadUrl, null, false, 3);
                if (instance && typeof instance.timer !== 'undefined') {
                    window.__ogamexPageTimers.push(instance.timer);
                }
            };

            @if ($research_summary !== null)
                registerTimer('pqResearchCountdown', {{ $research_summary['time_countdown'] }});
            @endif

            @foreach ($planet_rows as $row)
                @if ($row['building']['active'])
                    registerTimer('pqBuildCountdown_{{ $row['id'] }}', {{ $row['building']['time_countdown'] }});
                @endif
                @if ($row['shipyard']['active'])
                    registerTimer('pqShipCountdown_{{ $row['id'] }}', {{ $row['shipyard']['time_countdown'] }});
                @endif
            @endforeach

            @foreach ($moon_rows as $row)
                @if ($row['building']['active'])
                    registerTimer('pqBuildCountdown_{{ $row['id'] }}', {{ $row['building']['time_countdown'] }});
                @endif
                @if ($row['shipyard']['active'])
                    registerTimer('pqShipCountdown_{{ $row['id'] }}', {{ $row['shipyard']['time_countdown'] }});
                @endif
            @endforeach
        })();
    </script>

@endsection
