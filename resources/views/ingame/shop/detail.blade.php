<div id="itemDetails" data-uuid="{{ $item['ref'] }}">
    <div class="detailsHolder">
        <div id="pic">
            <img src="{{ $item['imageUrl'] }}" width="200" height="200" alt="{{ $item['name'] }}">
        </div>
        <div id="content">
            <h2>{{ $item['name'] }}</h2>
            <a id="close" class="close_details" ref="{{ $item['ref'] }}" href="javascript:void(0);"></a>
            <br class="clearfloat">

            <div id="wrapper">
                <div id="features">
                    <p class="extended_description">
                        {!! $item['effect'] !!}
                        @if (!empty($item['specialOfferId']))
                            <span class="more_info bold" style="color: {{ !empty($item['specialOfferClaimed']) ? '#aaa' : '#f5a623' }};">
                                @if (!empty($item['specialOfferClaimed']))
                                    {{ __('t_ingame.shop.special_offer_claimed_tooltip') }}
                                @else
                                    {{ __('t_ingame.shop.special_offer_badge', ['percent' => $item['discountPercent']]) }}
                                    (<span style="text-decoration: line-through; color: #888;">{{ number_format($item['originalCosts'], 0, '', '.') }} {{ __('t_ingame.shop.dm_abbreviation') }}</span>
                                    &rarr; {{ number_format($item['costs'], 0, '', '.') }} {{ __('t_ingame.shop.dm_abbreviation') }})
                                @endif
                            </span>
                        @endif
                        <span class="more_info blue_txt bold">
                            {{ __('t_ingame.shop.item_duration') }}: {{ $item['durationText'] }}
                        </span>
                        @if ($item['timeLeftFormatted'] !== null)
                            <span class="expiringItemCountdown more_info bold">
                                {{ __('t_ingame.shop.tooltip_remaining_time') }}: {{ $item['timeLeftFormatted'] }}
                            </span>
                        @endif
                        <span class="more_info">
                            {{ __('t_ingame.shop.item_in_inventory') }}: <span class="amount">{{ $item['amount'] }}</span>
                        </span>
                    </p>

                    @if ($item['comingSoon'])
                        <a class="build-it_disabled item tooltip js_hideTipOnMobile" href="javascript:void(0);" title="{{ __('t_ingame.shop.feature_coming_soon') }}">
                            <span class="textlabel">
                                {{ __('t_ingame.shop.btn_buy_for') }}<br>
                                ---
                            </span>
                        </a>
                        <a class="build-it_disabled activateItem tooltip js_hideTipOnMobile" href="javascript:void(0);" title="{{ __('t_ingame.shop.feature_coming_soon') }}">
                            <span class="textlabel">{{ __('t_ingame.shop.btn_coming_soon') }}</span>
                        </a>
                    @else
                        @php
                            $specialOfferClaimed = !empty($item['specialOfferClaimed']);
                            $buyClass = $specialOfferClaimed ? 'build-it_disabled' : ($item['hasEnoughCurrency'] ? 'build-it' : 'build-it_disabled dm');
                            $buyAndActivateClass = $item['canBeBoughtAndActivated']
                                ? 'build-it'
                                : ($specialOfferClaimed || $item['hasEnoughCurrency'] ? 'build-it_disabled' : 'build-it_disabled showGetMoreDmPopup');
                            $buyAndActivateTitle = $item['canBeBoughtAndActivated']
                                ? ($item['timeLeft'] !== null && $item['timeLeft'] > 0 && $item['extendable'] ? __('t_ingame.shop.btn_buy_and_extend') : __('t_ingame.shop.btn_buy_and_activate'))
                                : ($specialOfferClaimed ? $item['buyTitle'] : ($item['hasEnoughCurrency'] ? $item['activationTitle'] : $item['buyTitle']));
                            $priceLabel = number_format($item['costs'], 0, '', '.') . ' ' . __('t_ingame.shop.dm_abbreviation');
                            $isExtend = $item['timeLeft'] !== null && $item['timeLeft'] > 0 && $item['extendable'];
                            $activateLabel = $isExtend ? __('t_ingame.shop.btn_extend') : __('t_ingame.shop.btn_activate');
                            $buyActivateLabel = $isExtend ? __('t_ingame.shop.btn_buy_and_extend') : __('t_ingame.shop.btn_buy_and_activate');
                            $extraClasses = ($item['isAnUpgrade'] ? ' isUpgrade' : '') . ($item['isCharacterClassItem'] ? ' isCharacterClassItem' : '');
                        @endphp

                        <a class="{{ $buyClass }} item tooltip js_hideTipOnMobile"
                           href="javascript:void(0);"
                           rel="{{ $item['buyUrl'] }}"
                           title="{{ $item['buyTitle'] }}">
                            <span class="textlabel">
                                @if ($specialOfferClaimed)
                                    {{ __('t_ingame.shop.btn_special_offer_claimed') }}
                                @else
                                    {{ __('t_ingame.shop.btn_buy_for') }}<br>
                                    {{ $priceLabel }}
                                @endif
                            </span>
                        </a>

                        <a class="{{ $item['canBeActivated'] ? 'build-it' : 'build-it_disabled' }} activateItem{{ $extraClasses }} tooltip js_hideTipOnMobile"
                           style="{{ $item['amount'] > 0 ? '' : 'display:none;' }}"
                           href="javascript:void(0);"
                           rel="{{ $item['activateUrl'] }}"
                           data-item-name="{{ $item['name'] }}"
                           data-item-price="{{ $item['costs'] }}"
                           title="{{ $item['activationTitle'] }}">
                            <span class="textlabel">{{ $activateLabel }}</span>
                        </a>

                        <a class="{{ $buyAndActivateClass }} buyAndActivate{{ $extraClasses }} tooltip js_hideTipOnMobile"
                           style="{{ $item['amount'] > 0 ? 'display:none;' : '' }}"
                           href="javascript:void(0);"
                           rel="{{ $item['buyAndActivateUrl'] }}"
                           data-item-name="{{ $item['name'] }}"
                           data-item-price="{{ $item['costs'] }}"
                           title="{{ $buyAndActivateTitle }}">
                            <span class="textlabel">{{ $buyActivateLabel }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div id="description">
        @if (!empty($item['rulesTooltip']))
            <a href="javascript:void(0);" class="tooltipHTML help" title="{{ $item['rulesTooltip'] }}"></a>
        @endif
        <p>{!! $item['effect'] !!}</p>
    </div>
</div>
