<div id="attack_alert" class="@if ($underAttack) soon @elseif (!empty($playerWreckFields) && !$underAttack) wreckField @else noAttack @endif"
     @if ($underAttack) title="{{ __('t_ingame.layout.under_attack') }}" @endif>
    @if ($underAttack)
        <a href="#TODO_componentOnly&amp;component=eventList" class=" tooltipHTML js_hideTipOnMobile"></a>
    @elseif (!empty($playerWreckFields))
        @php
            // Fix time calculation - use proper timezone
            if (!empty($playerWreckFields[0])) {
                $wreckFieldObj = $playerWreckFields[0]['wreckField'];
                $now = now();

                // For repairing wreck fields, use repair completion time
                // For active/blocked wreck fields, use expiration time
                if ($wreckFieldObj->status === 'repairing' && $wreckFieldObj->repair_completed_at) {
                    $endTime = $wreckFieldObj->repair_completed_at;
                } else {
                    $endTime = $wreckFieldObj->expires_at;
                }

                // Use Carbon's proper diff calculation
                $timeRemaining = max(0, $now->diffInSeconds($endTime, false));
            } else {
                $timeRemaining = 0;
            }
        @endphp
        @if ($timeRemaining > 0)
            @php
                $days = floor($timeRemaining / 86400);
                $hours = floor(($timeRemaining % 86400) / 3600);
                $minutes = floor(($timeRemaining % 3600) / 60);

                if ($days > 0) {
                    $timeText = $days . 'd ' . $hours . 'h ' . $minutes . 'm';
                } elseif ($hours > 0) {
                    $timeText = $hours . 'h ' . $minutes . 'm';
                } else {
                    $timeText = $minutes . 'm';
                }

                // Build ship breakdown tooltip
                $shipTooltipContent = "<span style='color: #00aaff;'>:</span> <br/>";
                if (!empty($playerWreckFields[0])) {
                    $shipData = null;
                    if (isset($playerWreckFields[0]['ship_data'])) {
                        $shipData = $playerWreckFields[0]['ship_data'];
                    } elseif (isset($playerWreckFields[0]['wreckField']) && method_exists($playerWreckFields[0]['wreckField'], 'getShipData')) {
                        $shipData = $playerWreckFields[0]['wreckField']->getShipData();
                    } elseif (isset($playerWreckFields[0]['wreckField']->ship_data)) {
                        $shipData = $playerWreckFields[0]['wreckField']->ship_data;
                    }

                    if (!empty($shipData) && is_array($shipData)) {
                        foreach ($shipData as $ship) {
                            $machineName = $ship['machine_name'] ?? 'Unknown Ship';
                            $quantity = $ship['quantity'] ?? 0;
                            $shipName = ucfirst(str_replace('_', ' ', $machineName));
                            $shipTooltipContent .= $shipName . ': ' . $quantity . '<br/>';
                        }
                    } else {
                        $shipTooltipContent .= __('t_ingame.layout.no_ships_in_wreck');
                    }
                } else {
                    $shipTooltipContent .= __('t_ingame.layout.no_wreck_available');
                }

                // Check if wreck field is active (not being repaired or burned)
                $isWreckFieldActive = false;
                $hasSpaceDockOnWreckFieldPlanet = false;
                if ($timeRemaining > 0 && !empty($playerWreckFields[0])) {
                    $wreckField = $playerWreckFields[0]['wreckField'] ?? null;
                    $hasSpaceDockOnWreckFieldPlanet = $playerWreckFields[0]['hasSpaceDock'] ?? false;
                    if ($wreckField) {
                        // Show icon ONLY for active or blocked wreck fields (NOT repairing)
                        $isWreckFieldActive = in_array($wreckField->status, ['active', 'blocked']);
                    }
                }
            @endphp
            @if ($isWreckFieldActive && $hasSpaceDockOnWreckFieldPlanet)
                <a href="javascript:void(0);" class="wreckFieldIcon tooltip js_hideTipOnMobile" title="{{ $shipTooltipContent }}" style="cursor: pointer;" onclick="openWreckFieldDetailsPopup(); return false;"></a>
                <span id="wreckFieldCountDown" class="wreckFieldCountDown" data-duration="{{ $timeRemaining }}" title="">{{ $timeText }}</span>
            @endif
        @endif
    @endif
</div>
