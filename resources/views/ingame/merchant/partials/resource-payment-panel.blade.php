@php
    /** @var string $panelKey */
    /** @var array<string, array<string, mixed>> $planets */
    $currentBodyId = (string) (array_key_first($planets) ?? '');
    $planetItems = array_filter($planets, fn (array $p): bool => !$p['isMoon']);
    $moonItems = array_filter($planets, fn (array $p): bool => $p['isMoon']);
    $selectedBody = $planets[$currentBodyId] ?? null;
    if (isset($preferredPlanetId) && isset($planets[(string) $preferredPlanetId])) {
        $currentBodyId = (string) $preferredPlanetId;
        $selectedBody = $planets[$currentBodyId];
    }
    $hasMoons = count($moonItems) > 0;
@endphp

<style>
    #traderOverview .div_trader .selectWrapper .toggleLink {
        line-height: 31px;
        padding-left: 20px;
    }
    #traderOverview .div_trader .selectWrapper .toggleLink img {
        margin: 0 4px 0 0;
        vertical-align: middle;
    }
    #traderOverview .div_trader .selectWrapper .toggleLink .option_source {
        top: 0;
        height: auto;
        vertical-align: middle;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel {
        top: 29px;
        right: 38px;
        margin: 0;
        padding: 3px 0;
        width: 205px;
        box-sizing: border-box;
        border: 2px solid #000;
        border-top: none;
        background: #181f26;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel ul {
        margin: 0;
        padding: 0;
        list-style: none;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel li {
        display: block;
        height: 20px;
        line-height: 20px;
        padding: 1px 6px;
        margin: 0;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel li:hover {
        background: #23303d;
        color: #fff;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel li img {
        margin: 0 4px 0 0;
        vertical-align: middle;
    }
    #traderOverview .div_trader .selectWrapper .togglePanel li .option_source {
        top: 0;
        height: auto;
        width: auto;
        max-width: 175px;
        vertical-align: middle;
    }
</style>

<div class="selectWrapper">
    <a href="javascript:void(0);"
       class="tooltip js_hideTipOnMobile source planet js_sourceType {{ $selectedBody && !$selectedBody['isMoon'] ? 'selected' : '' }}"
       data-source-type="planet"
       title="{{ __('t_merchant.select_resources_planets') }}"></a>
    <a href="javascript:void(0);"
       class="tooltip js_hideTipOnMobile source moon js_sourceType {{ $selectedBody && $selectedBody['isMoon'] ? 'selected' : '' }} {{ !$hasMoons ? 'disabled' : '' }}"
       data-source-type="moon"
       title="{{ __('t_merchant.select_resources_moons') }}"
       style="{{ !$hasMoons ? 'opacity:0.4;cursor:default;' : '' }}"></a>

    <a id="js_toggleLink{{ $panelKey }}" href="javascript:void(0);" class="js_valSourcePlanet toggleLink">
        @if($selectedBody)
            <img alt="{{ $selectedBody['name'] }}" src="{{ $selectedBody['imageUrl'] }}" width="18" height="18" style="border-radius: 50%;">
            <span class="option_source" title="{{ $selectedBody['name'] }}">{{ $selectedBody['name'] }} [{{ $selectedBody['coords'] }}]</span>
        @endif
    </a>

    <div id="js_togglePanel{{ $panelKey }}" class="togglePanel" style="display: none;">
        <ul class="planet {{ !$selectedBody || !$selectedBody['isMoon'] ? 'active' : '' }}" style="{{ $selectedBody && $selectedBody['isMoon'] ? 'display:none;' : '' }}">
            @foreach($planetItems as $id => $p)
                <li data-planet-id="{{ $id }}" class="js_sourceOption">
                    <img alt="{{ $p['name'] }}" src="{{ $p['imageUrl'] }}" width="18" height="18" style="border-radius: 50%;">
                    <span class="option_source" title="{{ $p['name'] }}">{{ $p['name'] }} [{{ $p['coords'] }}]</span>
                </li>
            @endforeach
        </ul>
        <ul class="moon {{ $selectedBody && $selectedBody['isMoon'] ? 'active' : '' }}" style="{{ !$selectedBody || !$selectedBody['isMoon'] ? 'display:none;' : '' }}">
            @foreach($moonItems as $id => $p)
                <li data-planet-id="{{ $id }}" class="js_sourceOption">
                    <img alt="{{ $p['name'] }}" src="{{ $p['imageUrl'] }}" width="18" height="18" style="border-radius: 50%;">
                    <span class="option_source" title="{{ $p['name'] }}">{{ $p['name'] }} [{{ $p['coords'] }}]</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<table class="table_ressources" cellspacing="0" cellpadding="0">
    <tbody>
        @foreach([
            ['key' => 'metal', 'mult' => '1', 'label' => __('t_merchant.metal'), 'tip' => __('t_merchant.multiplier_tooltip', ['resource' => __('t_merchant.metal'), 'value' => '1'])],
            ['key' => 'crystal', 'mult' => '1.5', 'label' => __('t_merchant.crystal'), 'tip' => __('t_merchant.multiplier_tooltip', ['resource' => __('t_merchant.crystal'), 'value' => '1.5'])],
            ['key' => 'deuterium', 'mult' => '3', 'label' => __('t_merchant.deuterium'), 'tip' => __('t_merchant.multiplier_tooltip', ['resource' => __('t_merchant.deuterium'), 'value' => '3'])],
        ] as $res)
            <tr class="normalResource">
                <td><div class="resourceIcon {{ $res['key'] }} resource_label"></div></td>
                <td class="multiplier undermark tooltip" title="{{ $res['tip'] }}">
                    <span class="dark_highlight_tablet">x {{ $res['mult'] }}</span>
                </td>
                <td>
                    <input type="text"
                           pattern="[0-9,.]*"
                           class="resourceAmount js_amount js_resInput"
                           data-resource="{{ $res['key'] }}"
                           value="0"
                           {{ !empty($inputsDisabled) ? 'disabled="disabled"' : '' }}>
                </td>
                <td>
                    <a href="javascript:void(0);"
                       class="value-control more js_resMore tooltip js_hideTipOnMobile"
                       data-resource="{{ $res['key'] }}"
                       title="{{ __('t_merchant.bid_plus_1000') }}">+</a>
                </td>
                <td>
                    <a href="javascript:void(0);"
                       class="value-control max js_resMax tooltipRight js_hideTipOnMobile"
                       data-resource="{{ $res['key'] }}"
                       title="{{ __('t_merchant.bid_max_needed') }}">&gt;&gt;</a>
                </td>
            </tr>
            <tr class="normalResource">
                <td colspan="2">&nbsp;</td>
                <td><div class="max_hint">(max. <span class="max_planet_res max_planet_{{ $res['key'] }}">{{ $selectedBody ? number_format((int) $selectedBody['input'][$res['key']]) : '0' }}</span>)</div></td>
                <td colspan="2">&nbsp;</td>
            </tr>
        @endforeach
    </tbody>
</table>
