<div id="rechts">
    @php
        // Get all current query parameters
        $currentQueryParams = request()->query();
        $totalPlanets = $currentPlayer->planets->planetCount();
        $useCompactLayout = $totalPlanets >= 6;
    @endphp
    <div id="{{ $useCompactLayout ? 'cutty' : 'norm' }}">
        <div id="{{ $useCompactLayout ? 'myPlanets' : 'myWorlds' }}">
            <div id="countColonies">
                <p class="textCenter">
                    <span>{{ $currentPlayer->planets->planetCount() }}/{{ $currentPlayer->getMaxPlanetAmount() }}</span> {{ __('t_ingame.layout.planets') }}
                </p>
            </div>
            <div id="planetList">
                @foreach ($planets->allPlanets() as $key => $planet)
                    @php
                        // Set or replace the 'cp' parameter
                        $currentQueryParams['cp'] = $planet->getPlanetId();
                        // Generate the URL to the current route with the updated query parameters
                        $urlToPlanetWithUpdatedParam = request()->url() . '?' . http_build_query($currentQueryParams);
                    @endphp
                    <div class="smallplanet {{ $useCompactLayout ? 'smaller' : '' }} {{ ($planet->getPlanetId() === $currentPlanet->getPlanetId() && $currentPlayer->planets->allCount() > 1) ? 'hightlightPlanet' : '' }}"
                         data-planet-id="{{ $planet->getPlanetId() }}" id="planet-{{ $key + 1 }}">
                        <a href="{{ $urlToPlanetWithUpdatedParam }}"
                           data-link="{{ $urlToPlanetWithUpdatedParam }}"
                           title="<b>{{ $planet->getPlanetName() }} [{{ $planet->getPlanetCoordinates()->asString() }}]</b><br/>
                            {{-- @lang('Lifeform'): Humans<br/> --}}
                            {{ OGame\Facades\AppUtil::formatNumber($planet->getPlanetDiameter()) }}km ({{ $planet->getBuildingCount() }}/{{ $planet->getPlanetFieldMax() }})<br>
                            {{ $planet->getPlanetTempMin() }} to {{ $planet->getPlanetTempMax() }}°C<br/>
                            <a href=&quot;{{ route('overview.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_overview') }}</a><br/>
                            <a href=&quot;{{ route('resources.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_resources') }}</a><br/>
                            <a href=&quot;{{ route('research.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_research') }}</a><br/>
                            <a href=&quot;{{ route('facilities.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_facilities') }}</a><br/>
                            <a href=&quot;{{ route('shipyard.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_shipyard') }}</a><br/>
                            <a href=&quot;{{ route('defense.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_defense') }}</a><br/>
                            <a href=&quot;{{ route('fleet.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_fleet') }}</a><br/>
                            <a href=&quot;{{ route('galaxy.index') }}?cp={{ $planet->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_galaxy') }}</a><br/>"
                           class="planetlink {{ ($planet->getPlanetId() === $currentPlanet->getPlanetId() && $currentPlayer->planets->allCount() > 1) ? 'active' : '' }} tooltipRight tooltipClose js_hideTipOnMobile ipiHintable"
                           data-ipi-hint="ipiPlanetHomeplanet">
                            @if ($useCompactLayout)
                                <div class="planetBarSpaceObjectContainer" style="height: 33px">
                                    <div class="planetBarSpaceObjectHighlightContainer" style="width: 25px; height: 25px;"></div>
                                    <img id="planetBarSpaceObjectImg_{{ $planet->getPlanetId() }}"
                                         class="planetPic js_replace2x"
                                         alt="{{ $planet->getPlanetName() }}"
                                         src="{!! asset('img/planets/medium/' . $planet->getPlanetBiomeType() . '_' . $planet->getPlanetImageType() . '.png') !!}"
                                         width="30" height="30">
                                </div>
                            @else
                                <img class="planetPic js_replace2x"
                                     alt="{{ $planet->getPlanetName() }}"
                                     src="{!! asset('img/planets/medium/' . $planet->getPlanetBiomeType() . '_' . $planet->getPlanetImageType() . '.png') !!}"
                                     width="48" height="48">
                            @endif
                            <span class="planet-name ">{!! $planet->getPlanetName() !!}</span>
                            <span class="planet-koords ">[{!! $planet->getPlanetCoordinates()->asString() !!}]</span>
                        </a>

                        @if ($planet->isBuilding())
                            <a class="constructionIcon tooltip js_hideTipOnMobile tpd-hideOnClickOutside"
                               data-link="{{ $urlToPlanetWithUpdatedParam }}"
                               href="{{ $urlToPlanetWithUpdatedParam }}"
                               title="">
                                @if ($planet->isDowngrading())
                                    <span class="icon12px icon_wrench_red"></span>
                                @else
                                    <span class="icon12px icon_wrench"></span>
                                @endif
                            </a>
                        @endif

                        @if ($planet->hasMoon())
                            @php
                                $moon = $planet->moon();
                                $currentQueryParams['cp'] = $moon->getPlanetId();
                                $urlToMoonWithUpdatedParam = request()->url() . '?' . http_build_query($currentQueryParams);
                            @endphp
                            <a class="moonlink {{ ($moon->getPlanetId() === $currentPlanet->getPlanetId() && $currentPlayer->planets->allCount() > 1) ? 'active' : '' }} tooltipLeft tooltipClose js_hideTipOnMobile"
                               title="<b>{{ $moon->getPlanetName() }} [{{ $moon->getPlanetCoordinates()->asString() }}]</b><br>
                               {{ OGame\Facades\AppUtil::formatNumber($moon->getPlanetDiameter()) }}km ({{ $moon->getBuildingCount() }}/{{ $moon->getPlanetFieldMax() }})<br/>
                               <a href=&quot;{{ route('overview.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_overview') }}</a><br/>
                               <a href=&quot;{{ route('resources.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_resources') }}</a><br/>
                               <a href=&quot;{{ route('facilities.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_facilities') }}</a><br/>
                               <a href=&quot;{{ route('defense.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_defense') }}</a><br/>
                               <a href=&quot;{{ route('fleet.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_fleet') }}</a><br/>
                               <a href=&quot;{{ route('galaxy.index') }}?cp={{ $moon->getPlanetId() }}&quot;>{{ __('t_ingame.layout.menu_galaxy') }}</a><br/>"
                               href="{{ $urlToMoonWithUpdatedParam }}"
                               data-link="{{ $urlToMoonWithUpdatedParam }}"
                               data-jumpgatelevel="0">
                                @if ($useCompactLayout)
                                    <div class="planetBarSpaceObjectContainer" style="height: 20px">
                                        <div class="planetBarSpaceObjectHighlightContainer" style="width: 16px; height: 16px;"></div>
                                        <img id="planetBarSpaceObjectImg_{{ $moon->getPlanetId() }}"
                                             src="/img/moons/small/{{ $moon->getPlanetImageType() }}.png"
                                             width="16" height="16"
                                             alt="Moon"
                                             class="icon-moon">
                                    </div>
                                @else
                                    <img src="/img/moons/small/{{ $moon->getPlanetImageType() }}.png"
                                         width="16" height="16"
                                         alt="Moon"
                                         class="icon-moon">
                                @endif
                            </a>
                        @endif

                        @php
                            // Reuse the wreck field lookup already performed above for the player's planets
                            $wreckField = $playerWreckFieldsByPlanetId[$planet->getPlanetId()] ?? null;
                        @endphp

                        @if ($wreckField && in_array($wreckField->status, ['active', 'blocked']) && !$planet->isMoon())
                            @php
                                $hasSpaceDock = $planet->getObjectLevel('space_dock') > 0;
                                $isOwner = $wreckField->owner_player_id === $currentPlayer->getId();
                            @endphp
                            @if ($isOwner && $hasSpaceDock)
                                <a class="wreckFieldIcon tooltip js_hideTipOnMobile"
                                   title="Wreckage"
                                   href="javascript:void(0);" onclick="openFacilitiesSpaceDock();">
                                    <span class="icon icon_wreck_field"></span>
                                </a>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
