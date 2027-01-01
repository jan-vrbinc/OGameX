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

    <div id="inhalt">
        <div id="planet">
            <div id="header_text">
                <h2>
                    {{ __('t_ingame.shop.page_title') }}
                </h2>
            </div>

            <div id="detail" class="detail_screen small">
                <div id="techDetailLoading"></div>
            </div>
        </div>
        <div class="c-left"></div>
        <div class="c-right"></div>

        <div id="buttonz">
            <div class="header">
                <h2>{{ __('t_ingame.shop.page_title') }}</h2>
            </div>
            <div class="content">
                <button class="to_shop active tooltip js_hideTipOnMobile" title="{{ __('t_ingame.shop.tooltip_shop') }}">
                    <span class="to_shop_icon">{{ __('t_ingame.shop.btn_shop') }}</span>
                </button>
                <button class="to_inventory tooltip js_hideTipOnMobile" title="{{ __('t_ingame.shop.tooltip_inventory') }}">
                    <span class="to_inventory_icon">
                        {{ __('t_ingame.shop.btn_inventory') }}
                    </span>
                </button>

                <div id="itemBox" class="border5px">
                    <div class="aside">
                        <ul class="listfilter border5px categoryFilter">
                            @foreach ($categories as $index => $category)
                                <li class="border5px{{ $category['in_shop'] ? ' inShop' : '' }}{{ $category['in_inventory'] ? ' inInventory' : '' }}{{ $index === 0 ? ' active' : '' }}">
                                    <a href="javascript:void(0);" rel="{{ $category['rel'] }}"{!! $index === 0 ? ' class="active"' : '' !!}>
                                        <span>
                                            {{ __($category['label_key']) }} (<span class="amount">{{ $categoryCounts[$category['rel']] ?? 0 }}</span>)
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="btn_wrap">
                            <a href="#" tabindex="1" class="btn btn_confirm buyResourcesLink">
                                {{ __('t_ingame.shop.btn_get_more_resources') }}
                            </a>
                        </div>
                        <div class="btn_wrap">
                            <a role="button" tabindex="2" class="btn btn_confirm detail_button slideIn" ref="ffffffffffffffffffffffffffffffffffffffff">
                                {{ __('t_ingame.shop.btn_purchase_dark_matter') }}
                            </a>
                        </div>
                    </div>

                    <div id="js_shopSliderBox" class="shop_slider"></div>
                    <div id="js_inventorySliderBox" class="inventory_slider" style="display:none;"></div>
                </div>
                <div class="footer"></div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        window.detailUrl = @json($detailUrl);
        window.birthdayCategory = null;
        window.translation = $.extend({}, window.translation || {}, {
            buyError: @json(__('t_ingame.shop.msg_buy_error'))
        });
        window.loca = $.extend({}, window.loca || {}, {
            LOCA_PREMIUM_SHOP: @json(__('t_ingame.shop.page_title')),
            LOCA_PREMIUM_INVENTORY: @json(__('t_ingame.shop.btn_inventory')),
            extend: @json(__('t_ingame.shop.loca_extend')),
            activate: @json(__('t_ingame.shop.loca_activate')),
            buyAndExtend: @json(__('t_ingame.shop.loca_buy_extend')),
            buyAndActivate: @json(__('t_ingame.shop.loca_buy_activate')),
            buyDMDecision: @json(__('t_ingame.shop.loca_buy_dm')),
            currency: {
                dm: @json(__('t_ingame.shop.dm_abbreviation')),
                buddypoints: @json(__('t_ingame.shop.bp_abbreviation'))
            }
        });
        window.LocalizationStrings = $.extend(true, window.LocalizationStrings || {}, {
            activateItem: {
                upgradeItemQuestionHeader: @json(__('t_ingame.shop.upgrade_question_header')),
                upgradeItemQuestion: @json(__('t_ingame.shop.upgrade_question'))
            },
            characterClassItem: {
                activateItemQuestion: @json(__('t_ingame.shop.class_activate_question')),
                buyAndActivateItemQuestion: @json(__('t_ingame.shop.class_buy_activate_question'))
            }
        });

        if (window.inventoryObj) {
            window.inventoryObj.inShop = true;
        }

        $(function () {
            inventoryObj.inShop = true;
            inventoryObj.itemsPerSlide = 9;
            inventoryObj.currentPage = null;
            inventoryObj.currentCategory = null;
            inventoryObj.currentItem = null;
            inventoryObj.currentItems = null;
            inventoryObj.items_shop = @json($itemsShop);
            inventoryObj.items_inventory = @json($itemsInventory);
            inventoryObj.item_orders = @json($itemOrders);

            var detailEl = getElementByIdWithCache('detail');
            if (detailEl) {
                window.gfSlider = new GFSlider(detailEl);
            }

            inventoryObj.initShop();
            inventoryObj.initShopDetails();
        });
    </script>

@endsection
