<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

/**
 * Sources that can waive left-of-• Maneuver activation costs (Finesse gates, etc.).
 * Distinct from WealthCost discounts via getManeuverFromCombatCardDiscount.
 *
 * canWaive = optimistic eligibility before the Reaction fires (so Maneuvers appear).
 * areWaived = after the source activates (pay-time enforcement).
 */
interface IManeuverActivationCostWaiver
{
    public function canWaiveManeuverActivationCosts(Theah $theah, Maneuver $maneuver, int $playerId): bool;

    public function areManeuverActivationCostsWaived(Theah $theah, Maneuver $maneuver, int $playerId): bool;
}
