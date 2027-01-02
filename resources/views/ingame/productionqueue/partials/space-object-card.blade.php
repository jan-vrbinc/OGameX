@php
    $rowClass = $row['is_moon'] ? 'queueInfos moon' : 'queueInfos';
@endphp
<div class="planetQueues" data-planet-id="{{ $row['id'] }}">
    <div class="{{ $rowClass }}">
        <div class="planetInfo" onclick="pqChangeTarget(this)" data-target-url="{{ $row['overview_url'] }}">
            <div class="planetTitle">
                <div class="planetIcon">
                    <img src="{{ $row['icon_url'] }}" alt="{{ $row['name'] }}">
                </div>
                <div class="planetName" title="{{ $row['name'] }}">{{ $row['name'] }}</div>
            </div>
            <div class="planetCoods">[{{ $row['coordinates'] }}]</div>
        </div>

        <div class="queues">
            {{-- Box 1: Buildings (Resources + Facilities) --}}
            <div class="singleQueueWithTitle {{ $row['building']['active'] ? '' : 'noOrder' }}">
                <div class="boxTitle"><span>{{ __('t_ingame.productionqueue.buildings') }}</span></div>
                <div class="singleQueue" onclick="pqChangeTarget(this)" data-target-url="{{ $row['building']['target_url'] }}">
                    @if ($row['building']['active'])
                        <div class="production">
                            <img class="productionIcon" src="{{ $row['building']['img_url'] }}" alt="{{ $row['building']['title'] }}">
                            <div class="singleQueueTexts">
                                <div class="productionDetails">
                                    <span class="pqItemTitle">{{ $row['building']['title'] }}</span>
                                    <span class="productionLevel">
                                        @if ($row['building']['is_downgrade'])
                                            {{ __('t_ingame.productionqueue.downgrade_to_level', ['level' => $row['building']['level_target']]) }}
                                        @else
                                            {{ __('t_ingame.productionqueue.level', ['level' => $row['building']['level_target']]) }}
                                        @endif
                                        @if ($row['building']['queued_count'] > 0)
                                            <span class="pqQueuedCount tooltipHTML" title="{{ __('t_ingame.productionqueue.queued_title') }}|{!! $row['building']['queued_summary'] !!}">
                                                (+{{ $row['building']['queued_count'] }})
                                            </span>
                                        @endif
                                    </span>
                                    <time class="countdown pqBuildCountdown_{{ $row['id'] }}" data-segments="2">{{ \OGame\Facades\AppUtil::formatTimeDuration($row['building']['time_countdown']) }}</time>
                                </div>
                                <div class="linkDetails">
                                    <span class="link">{{ $row['building']['link_label'] }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="noEntry">{{ __('t_ingame.productionqueue.no_order') }}</div>
                        <div class="linkDetails">
                            <span class="link">{{ $row['building']['link_label'] }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Box 2: Shipyard (Ships + Defense) --}}
            <div class="singleQueueWithTitle {{ $row['shipyard']['active'] ? '' : 'noOrder' }}">
                <div class="boxTitle"><span>{{ __('t_ingame.productionqueue.shipyard') }}</span></div>
                <div class="singleQueue" onclick="pqChangeTarget(this)" data-target-url="{{ $row['shipyard']['target_url'] }}">
                    @if ($row['shipyard']['active'])
                        <div class="production">
                            <img class="productionIcon" src="{{ $row['shipyard']['img_url'] }}" alt="{{ $row['shipyard']['title'] }}">
                            <div class="singleQueueTexts">
                                <div class="productionDetails">
                                    <span class="pqItemTitle">{{ $row['shipyard']['title'] }}</span>
                                    <span class="productionLevel">
                                        {{ __('t_ingame.productionqueue.remaining_count', ['count' => number_format($row['shipyard']['amount_remaining'])]) }}
                                        @if ($row['shipyard']['queued_count'] > 0)
                                            <span class="pqQueuedCount tooltipHTML" title="{{ __('t_ingame.productionqueue.queued_title') }}|{!! $row['shipyard']['queued_summary'] !!}">
                                                (+{{ $row['shipyard']['queued_count'] }})
                                            </span>
                                        @endif
                                    </span>
                                    <time class="countdown pqShipCountdown_{{ $row['id'] }}" data-segments="2">{{ \OGame\Facades\AppUtil::formatTimeDuration($row['shipyard']['time_countdown']) }}</time>
                                </div>
                                <div class="linkDetails">
                                    <span class="link">{{ $row['shipyard']['link_label'] }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="noEntry">{{ __('t_ingame.productionqueue.no_order') }}</div>
                        <div class="linkDetails">
                            <span class="link">{{ $row['shipyard']['link_label'] }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Box 3: Compact Resources & Fields snapshot --}}
            <div class="singleQueueWithTitle pqResourcesBox">
                <div class="boxTitle"><span>{{ __('t_ingame.productionqueue.resources') }}</span></div>
                <div class="singleQueue" onclick="pqChangeTarget(this)" data-target-url="{{ $row['resources']['target_url'] }}">
                    <div class="pqResourcesGrid">
                        <div class="pqResRow tooltipCustom" title="{{ __('t_ingame.layout.res_metal') }}: {{ $row['resources']['metal']['full'] }} / {{ $row['resources']['metal']['storage_formatted'] }}">
                            <span class="pqResLabel">{{ __('t_ingame.productionqueue.res_metal_short') }}</span>
                            <span class="pqResValue {{ $row['resources']['metal']['class'] }}">{{ $row['resources']['metal']['formatted'] }}</span>
                        </div>
                        <div class="pqResRow tooltipCustom" title="{{ __('t_ingame.layout.res_crystal') }}: {{ $row['resources']['crystal']['full'] }} / {{ $row['resources']['crystal']['storage_formatted'] }}">
                            <span class="pqResLabel">{{ __('t_ingame.productionqueue.res_crystal_short') }}</span>
                            <span class="pqResValue {{ $row['resources']['crystal']['class'] }}">{{ $row['resources']['crystal']['formatted'] }}</span>
                        </div>
                        <div class="pqResRow tooltipCustom" title="{{ __('t_ingame.layout.res_deuterium') }}: {{ $row['resources']['deuterium']['full'] }} / {{ $row['resources']['deuterium']['storage_formatted'] }}">
                            <span class="pqResLabel">{{ __('t_ingame.productionqueue.res_deuterium_short') }}</span>
                            <span class="pqResValue {{ $row['resources']['deuterium']['class'] }}">{{ $row['resources']['deuterium']['formatted'] }}</span>
                        </div>
                        <div class="pqResRow">
                            <span class="pqResLabel">{{ __('t_ingame.productionqueue.fields') }}</span>
                            <span class="pqResValue {{ $row['resources']['fields_used'] >= $row['resources']['fields_max'] ? 'overmark' : '' }}">{{ $row['resources']['fields_used'] }}/{{ $row['resources']['fields_max'] }}</span>
                        </div>
                        @if (!$row['is_moon'])
                            <div class="pqResRow">
                                <span class="pqResLabel">{{ __('t_ingame.productionqueue.energy') }}</span>
                                <span class="pqResValue {{ $row['resources']['energy']['class'] }}">{{ $row['resources']['energy']['formatted'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
