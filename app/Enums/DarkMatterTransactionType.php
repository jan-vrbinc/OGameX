<?php

namespace OGame\Enums;

enum DarkMatterTransactionType: string
{
    case INITIAL_BONUS = 'initial_bonus';
    case REGENERATION = 'regeneration';
    case EXPEDITION = 'expedition';
    case COMMANDING_STAFF = 'commanding_staff';
    case OFFICER = 'officer';
    case PLAYER_CLASS = 'player_class';
    case MERCHANT = 'merchant';
    case IMPORT_EXPORT = 'import_export';
    case PLANET_RELOCATION = 'planet_relocation';
    case SPEEDUP = 'speedup';
    case ADMIN_ADJUSTMENT = 'admin_adjustment';
    case HALVING = 'halving';
    case SHOP_ITEM = 'shop_item';
    case DIRECTIVE = 'directive';
}
