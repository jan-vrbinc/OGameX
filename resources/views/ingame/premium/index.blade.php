@extends('ingame.layouts.main')

@section('content')

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div id="eventboxContent" style="display: none">
        <img height="16" width="16" src="/img/icons/3f9884806436537bdec305aa26fc60.gif">
    </div>

    @php
        $activeIcon = '/img/icons/b1c7ef5b1164eba44e55b7f6d25d35.gif';
        $inactiveIcon = '/img/icons/aa2ad16d1e00956f7dc8af8be3ca52.gif';
        $commandingStaffExpiresAt = $officerStatuses[12]['expires_at'] ?? null;
    @endphp

    <div id="inhalt" class="officers">
        <div id="planet">
            <div id="header_text" @if ($initialDetailData !== null) style="display: none; opacity: 0;" @endif>
                <h2>{{ __('t_ingame.premium.recruit_officers') }}</h2>
            </div>

            <div id="detail" class="detail_screen small" @if ($initialDetailData !== null) style="display: block; height: 250px;" @endif>
                @if ($initialDetailData !== null)
                    @include('ingame.premium.detail', $initialDetailData)
                @else
                    <div id="techDetailLoading"></div>
                @endif
            </div>

        </div>	<div class="c-left"></div>
        <div class="c-right"></div>
        <div id="buttonz">
            <div class="header">
                <h2>{{ __('t_ingame.premium.your_officers') }}</h2>
            </div>
            <div class="content">
                <p class="stimulus">
                    {{ __('t_ingame.premium.intro_text') }}</p>

                <ul id="building">
                    <li class="on button" id="button1">
                        <div class="premium1">
                            <div class="officers100  darkMatter">
                                <a tabindex="1" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_dark_matter') }}" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 1 ? ' active' : '' }}" ref="1">
                        <span class="ecke">
                            <span class="level js_premiumDmAmount">
                                {{ number_format($darkMatter, 0, ',', '.') }}
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>			</li>
                    <li class="button" id="button2">
                        <div class="premium">
                            <div class="officers100  commander">
                                <a tabindex="2" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_commander') }}" ref="2" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 2 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="2" src="{{ ($officerStatuses[2]['active'] ?? false) ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="button" id="button3">
                        <div class="premium">
                            <div class="officers100  admiral">
                                <a tabindex="3" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_admiral') }}" ref="3" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 3 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="3" src="{{ ($officerStatuses[3]['active'] ?? false) ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="button" id="button4">
                        <div class="premium">
                            <div class="officers100  engineer">
                                <a tabindex="4" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_engineer') }}" ref="4" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 4 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="4" src="{{ ($officerStatuses[4]['active'] ?? false) ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="button" id="button5">
                        <div class="premium">
                            <div class="officers100  geologist">
                                <a tabindex="5" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_geologist') }}" ref="5" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 5 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="5" src="{{ ($officerStatuses[5]['active'] ?? false) ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="button" id="button6">
                        <div class="premium">
                            <div class="officers100  technocrat">
                                <a tabindex="6" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_technocrat') }}" ref="6" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 6 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="6" src="{{ ($officerStatuses[6]['active'] ?? false) ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="button" id="button12">
                        <div class="premium">
                            <div class="officers100  allOfficers">
                                <a tabindex="12" href="javascript:void(0);" title="{{ __('t_ingame.premium.info_commanding_staff') }}" ref="12" class="detail_button tooltip js_hideTipOnMobile slideIn{{ $openDetail === 12 ? ' active' : '' }}">
                        <span class="ecke">
                            <span class="level">
                                <img class="js_officerStatusIcon" data-officer-id="12" src="{{ $hasCommandingStaff ? $activeIcon : $inactiveIcon }}" width="12" height="11">
                            </span>
                        </span>
                                </a>
                            </div>
                            <div class="remaining tooltip js_commandingStaffRemaining" title="{{ $commandingStaffExpiresAt ? __('t_ingame.premium.active_until', ['date' => $commandingStaffExpiresAt]) : '' }}">
                                <span class="remDate js_activeOfficerCount">{{ __('t_ingame.premium.remaining_officers', ['current' => $activeCount, 'max' => 5]) }}</span>
                            </div>
                        </div>
                    </li>

                    <li class="allOfficers js_commandingStaffBenefits{{ $hasCommandingStaff ? '' : ' off' }}">
                        <span title="{{ __('t_ingame.premium.benefit_fleet_slots_title') }}" class="tooltipCustom tooltipTop">{{ __('t_ingame.premium.benefit_fleet_slots') }}</span><span title="{{ __('t_ingame.premium.benefit_energy_title') }}" class="tooltipCustom tooltipTop">{{ __('t_ingame.premium.benefit_energy') }}</span><span title="{{ __('t_ingame.premium.benefit_mines_title') }}" class="tooltipCustom tooltipTop">{{ __('t_ingame.premium.benefit_mines') }}</span><span title="{{ __('t_ingame.premium.benefit_espionage_title') }}" class="tooltipCustom tooltipTop">{{ __('t_ingame.premium.benefit_espionage') }}</span>            </li>
                </ul>
                <br class="clearfloat">
                <div class="footer"></div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        window.detailUrl = @json($detailUrl);

        $(function () {
            var hireUrl = @json($hireUrl);
            var activeIcon = @json($activeIcon);
            var inactiveIcon = @json($inactiveIcon);
            var officerClasses = {
                2: 'commander',
                3: 'admiral',
                4: 'engineer',
                5: 'geologist',
                6: 'technocrat'
            };
            var confirmHeader = @json(__('t_ingame.premium.confirm_hire_header'));
            var confirmTemplate = @json(__('t_ingame.premium.confirm_hire'));
            var remainingTemplate = @json(__('t_ingame.premium.remaining_officers'));
            var activeUntilTemplate = @json(__('t_ingame.premium.active_until'));
            var hireErrorText = @json(__('t_ingame.premium.hire_error'));
            var yesLabel = @json(__('t_ingame.shared.yes'));
            var noLabel = @json(__('t_ingame.shared.no'));

            function formatDotNumber(num) {
                return String(Math.floor(Number(num) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            function formatCommaNumber(num) {
                return String(Math.floor(Number(num) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            function applyHireResponse(data, officerId) {
                $('.js_premiumDmAmount').text(formatDotNumber(data.darkMatter));
                $('#resources_darkmatter').text(formatCommaNumber(data.darkMatter));

                $.each(data.officers || {}, function (id, status) {
                    var $icon = $('.js_officerStatusIcon[data-officer-id="' + id + '"]');
                    if ($icon.length) {
                        $icon.attr('src', status.active ? activeIcon : inactiveIcon);
                    }
                    if (officerClasses[id]) {
                        $('#officers a.' + officerClasses[id]).toggleClass('on', Boolean(status.active));
                    }
                });

                var countText = remainingTemplate
                    .replace(':current', String(data.activeCount))
                    .replace(':max', '5');
                $('.js_activeOfficerCount').text(countText);
                $('.js_commandingStaffBenefits').toggleClass('off', !data.hasCommandingStaff);

                var csStatus = (data.officers && data.officers[12]) || null;
                var csTitle = (csStatus && csStatus.active && csStatus.expires_at)
                    ? activeUntilTemplate.replace(':date', csStatus.expires_at)
                    : '';
                changeTooltip($('.js_commandingStaffRemaining'), csTitle);

                if (typeof loadDetails === 'function') {
                    loadDetails(officerId);
                }
            }

            $(document).off('click.premiumHire').on('click.premiumHire', '.js_hireOfficer', function (e) {
                e.preventDefault();
                var $btn = $(this);
                var officerId = Number($btn.data('officer-id'));
                var officerName = String($btn.data('officer-name'));
                var days = Number($btn.data('days'));
                var duration = String($btn.data('duration'));
                var cost = String($btn.data('cost'));

                var question = confirmTemplate
                    .replace(':name', officerName)
                    .replace(':duration', duration)
                    .replace(':cost', cost);

                errorBoxDecision(confirmHeader, question, yesLabel, noLabel, function () {
                    $.ajax({
                        url: hireUrl,
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            _token: window.token,
                            officer_id: officerId,
                            days: days
                        },
                        success: function (data) {
                            if (data && data.success) {
                                fadeBox(data.message, false);
                                applyHireResponse(data, officerId);
                            } else {
                                fadeBox((data && data.message) || hireErrorText, true);
                            }
                        },
                        error: function (xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) || hireErrorText;
                            fadeBox(msg, true);
                        }
                    });
                });
            });

            var detailEl = document.getElementById('detail');
            var headerEl = document.getElementById('header_text');
            if (!detailEl) {
                return;
            }

            window.gfSlider = new GFSlider(detailEl);
            window.gfSlider.currHeight = 250;
            @if ($initialDetailData !== null)
            window.gfSlider.isOpen = true;
            window.gfSlider.lastTid = @json((string) $openDetail);
            window.gfSlider.lastObj = detailEl;
            detailEl.style.display = 'block';
            detailEl.style.height = '250px';
            if (headerEl) {
                headerEl.style.display = 'none';
                headerEl.style.opacity = '0';
            }
            @endif
        });
    </script>

@endsection
