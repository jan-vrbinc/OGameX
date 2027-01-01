<div class="officerDetails" id="premiumDetails" data-officer-id="{{ $type }}">
    <div class="officers200 {{ $imageClass }}"></div>
    <div id="content">
        <a id="close" class="close_details" ref="{{ $type }}" href="javascript:void(0);"></a>
        <h2>{{ $title }}</h2>
        <span class="level">
            @if ($isDarkMatter)
                <span class="undermark">
                    {{ __('t_ingame.premium.dark_matter_amount', ['amount' => number_format($darkMatter, 0, ',', '.')]) }}
                </span>
            @elseif ($isActive)
                <span class="undermark">
                    {{ __('t_ingame.premium.active_until', ['date' => $expiresAtFormatted]) }}
                </span>
            @else
                <span class="overmark">
                    {{ __('t_ingame.premium.status_inactive') }}
                </span>
            @endif
        </span>
        <br class="clearfloat">

        <div id="wrapper">
            <div id="features">
                @if ($isDarkMatter)
                    <div class="dm_description">
                        <p>{{ $description }}</p>
                        @if ($regenEnabled)
                            <p class="dm_info">{{ __('t_ingame.premium.dark_matter_regen_info', ['amount' => number_format($regenAmount, 0, ',', '.'), 'period' => $regenPeriodFormatted]) }}</p>
                        @endif
                        @if ($expeditionDmEnabled)
                            <p class="dm_info">{{ __('t_ingame.premium.dark_matter_expedition_info') }}</p>
                        @endif
                    </div>
                @else
                    <p>{{ $description }}</p>
                    <div class="officer_actions">
                        @php
                            $weekFormatted = number_format($weekCost, 0, ',', '.');
                            $threeMonthFormatted = number_format($threeMonthCost, 0, ',', '.');
                            $weekLabel = $isActive
                                ? __('t_ingame.premium.extend_1_week', ['amount' => $weekFormatted])
                                : __('t_ingame.premium.hire_1_week', ['amount' => $weekFormatted]);
                            $threeMonthLabel = $isActive
                                ? __('t_ingame.premium.extend_3_months', ['amount' => $threeMonthFormatted])
                                : __('t_ingame.premium.hire_3_months', ['amount' => $threeMonthFormatted]);
                            $weekInsufficientTitle = __('t_ingame.premium.insufficient_dark_matter', [
                                'required' => $weekFormatted,
                                'available' => number_format($darkMatter, 0, ',', '.'),
                            ]);
                            $threeMonthInsufficientTitle = __('t_ingame.premium.insufficient_dark_matter', [
                                'required' => $threeMonthFormatted,
                                'available' => number_format($darkMatter, 0, ',', '.'),
                            ]);
                        @endphp
                        <a class="{{ $canAffordWeek ? 'build-it js_hireOfficer' : 'build-it_disabled tooltip js_hideTipOnMobile' }}"
                           href="javascript:void(0);"
                           data-officer-id="{{ $type }}"
                           data-officer-name="{{ $title }}"
                           data-days="7"
                           data-duration="{{ __('t_ingame.premium.duration_1_week') }}"
                           data-cost="{{ $weekFormatted }}"
                           @if (!$canAffordWeek) title="{{ $weekInsufficientTitle }}" @endif>
                            <span>{!! $weekLabel !!}</span>
                        </a>
                        <a class="{{ $canAffordThreeMonths ? 'build-it js_hireOfficer' : 'build-it_disabled tooltip js_hideTipOnMobile' }}"
                           href="javascript:void(0);"
                           data-officer-id="{{ $type }}"
                           data-officer-name="{{ $title }}"
                           data-days="90"
                           data-duration="{{ __('t_ingame.premium.duration_3_months') }}"
                           data-cost="{{ $threeMonthFormatted }}"
                           @if (!$canAffordThreeMonths) title="{{ $threeMonthInsufficientTitle }}" @endif>
                            <span>{!! $threeMonthLabel !!}</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div id="description">
        <div class="benefits">
            {{ __('t_ingame.premium.advantages') }}
            @if (!$isDarkMatter)
                <a href="javascript:void(0);" class="tooltipHTML tooltipRight help" title="{{ $benefitsTooltip }}"></a>
            @endif
        </div>
        <div class="benefitlist">
            @if ($isDarkMatter)
                <div class="dm_benefits_text">{{ $benefitsText }}</div>
            @else
                @foreach ($benefits as $benefit)
                    <span>{{ $benefit['label'] }}</span>
                @endforeach
            @endif
        </div>
    </div>
</div>
