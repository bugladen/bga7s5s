<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CardAbilityTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ICardAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

abstract class Maneuver implements ICardAbility
{
    use CardAbilityTrait;

    public bool $ResetOnDuelEnd;
    public bool $ResetOnDayEnd;

    public function __construct()
    {
        $this->initializeAbility();
        $this->ResetOnDuelEnd = true;
        $this->ResetOnDayEnd = false;
    }

    public function eventCheck(Event $event) {}

    public function handleEvent(Event $event)
    {
        if ($event instanceof EventManeuverActivated && $event->maneuverId == $this->Id)
        {
            $this->setUsed($event->theah, true);
        }

        if ($event instanceof EventDuskEndOfDay && $this->ResetOnDayEnd)
        {
            $this->setUsed($event->theah, false);
        }

        if ($event instanceof EventDuelEnd && $this->ResetOnDuelEnd)
        {
            $this->setUsed($event->theah, false);
        }
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        // WHY: Fate's Silence — Maneuvers on a blanked Character cannot be used.
        $owner = $this->getOwningCard($theah);
        if ($owner instanceof Character && $owner->abilitiesAreBlanked())
        {
            return false;
        }

        return true;
    }

    /**
     * Left-of-• activation costs (Finesse gates, etc.). Default true = no such costs.
     * Trait ability gates stay in isAvailableToPlayer and are not waiver-eligible.
     * WHY: Vissenta "Ignore all costs" must waive these without greying the Maneuver
     * before her Reaction can fire — see IManeuverActivationCostWaiver.
     */
    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        return true;
    }

    /**
     * WHY: Shared optimistic-availability check for Bullet-If Maneuvers — show the
     * Maneuver when costs are met or a waiver source (Vissenta) can still fire.
     */
    protected function activationCostsMetOrWaivable(Theah $theah, int $playerId): bool
    {
        if ($this->meetsActivationCosts($theah->game, $playerId))
        {
            return true;
        }

        return $theah->canWaiveManeuverActivationCosts($this, $playerId);
    }

    public function getArgsFromManeuver(Game $game, int $state, string $stateName): array
    {
        return [];
    }

    public function actFromManeuverPass(Game $game, int $state): void { }

    public function actFromManeuverWithId(Game $game, int $state, string $stateName, int $id): void { }

    public function stateFromManeuver(Game $game, int $state, string $stateName): void { }

    public function actFromManeuverWithIds(Game $game, int $state, string $stateName, array $ids): void { }

    public function getNumberOfGambleCardsToReveal(Theah $theah, Character $actor, Array &$explanations): int { return 0; }

    public function getManeuverFromCombatCardDiscount(Theah $theah, Card $combatCard, Array &$explanations): int { return 0; }

    public function doCost(Game $game): void {}

    public function doEffect(Game $game): void {}

}