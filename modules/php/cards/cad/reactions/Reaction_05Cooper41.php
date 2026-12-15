<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IManeuverActivationCostWaiver;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IWealthCost;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Cooper41 extends CardReaction implements IManeuverActivationCostWaiver
{
    // WHY: Yevgeni/Daniella EnteringPayState Activate shape — wound Vissenta (cost)
    // then IsActive discounts the pending combat-card Maneuver by its full WealthCost
    // ("Ignore all costs"). Scoped to DiscountedCardId so Back→other card cannot bleed.
    // Also implements IManeuverActivationCostWaiver so left-of-• gates (Quick Reflexes
    // 3+ Finesse) can appear optimistically and be waived after wound.
    private bool $IsActive = false;
    private int $PayStateType = 0;
    private int $DiscountedCardId = 0;
    private string $InternalId = '';

    public function __construct()
    {
        parent::__construct();

        $this->Name = "Wound Vissenta • Ignore Maneuver costs";
    }

    public function getReactionDescription(Theah $theah): string
    {
        // WHY: single quotes — ${you} is a BGA client token, not PHP. Double quotes
        // interpolate undefined $you and fatal when args refresh.
        return parent::getReactionDescription($theah)
            . '${you} may wound Vissenta to ignore all costs of this Maneuver: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, "Wound Vissenta", 'wound');
        $array[] = $this->createButtonProperty($theah->game, "Pass", 'pass');

        return $array;
    }

    /**
     * Shared positional / availability gates for offer + optimistic canWaive.
     * Does not check WealthCost or activation costs — callers add those.
     */
    private function canSupportParticipantManeuver(Theah $theah, int $playerId): bool
    {
        if (! $this->isAvailable())
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null || $playerId != $owner->ControllerId)
        {
            return false;
        }

        if ($theah->game->characterIsInDiscardOrLocker($owner))
        {
            return false;
        }

        // WHY: "your participant at this location" — duel actor must be yours and
        // co-located with Vissenta (Home legal; not City Reaction).
        $actor = $theah->getDuelRoundActor();
        if ($actor === null
            || $actor->ControllerId != $owner->ControllerId
            || $actor->Location != $owner->Location)
        {
            return false;
        }

        return true;
    }

    public function canWaiveManeuverActivationCosts(Theah $theah, Maneuver $maneuver, int $playerId): bool
    {
        return $this->canSupportParticipantManeuver($theah, $playerId);
    }

    public function areManeuverActivationCostsWaived(Theah $theah, Maneuver $maneuver, int $playerId): bool
    {
        // WHY: After wound, Used=true so isAvailable is false — do not re-check offer gates.
        if (! $this->IsActive)
        {
            return false;
        }

        $owningCard = $maneuver->getOwningCard($theah);
        if ($owningCard === null || $owningCard->Id != $this->DiscountedCardId)
        {
            return false;
        }

        $owner = $this->getOwningCard($theah);
        $actor = $theah->getDuelRoundActor();
        if ($owner === null || $actor === null || $owner->ControllerId != $actor->ControllerId)
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventEnteringPayState && $this->isAvailable())
        {
            if ($event->payStateType != Game::PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD)
            {
                return;
            }

            if (! $this->canSupportParticipantManeuver($event->theah, $event->playerId))
            {
                return;
            }

            $card = $event->theah->game->getCardObjectFromDb($event->cardId);

            $hasWealthCost = ($card instanceof IWealthCost) && $card->getWealthCost() > 0;

            // WHY: Also offer when left-of-• activation costs are unmet (WealthCost may be 0
            // — Quick Reflexes). CHOSEN_MANEUVER is set before EnteringPayState.
            $maneuverId = $event->theah->game->globals->get(Game::CHOSEN_MANEUVER);
            $maneuver = $maneuverId ? $event->theah->getManeuverById($maneuverId) : null;
            $unmetActivation = $maneuver !== null
                && ! $maneuver->meetsActivationCosts($event->theah->game, $event->playerId);

            if (! $hasWealthCost && ! $unmetActivation)
            {
                return;
            }

            $this->PayStateType = $event->payStateType;
            $this->DiscountedCardId = $event->cardId;
            $this->InternalId = $event->internalId;
            $owner = $this->getOwningCharacter($event->theah);
            $owner->IsUpdated = true;

            // WHY: stackEvent like Yevgeni — interrupt before pay UI / discount calc settles.
            $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $event->theah->stackEvent($transition);
        }

        if ($event instanceof EventDuelEndOfRound && $this->IsActive)
        {
            $this->IsActive = false;
            $this->DiscountedCardId = 0;
            $this->PayStateType = 0;
            $this->InternalId = '';

            $owner = $this->getOwningCard($event->theah);
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId === 'pass')
        {
            $game->gamestate->nextState("done");
            return;
        }

        if ($reactionId === 'wound')
        {
            $owner = $this->getOwningCharacter($game->theah);

            $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                $owner->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $game->theah->eventCheck($woundEvent);
            $game->theah->queueEvent($woundEvent);

            $this->IsActive = true;
            $game->globals->set(Game::ABNORMAL_FLOW, true);
            $this->setUsed($game->theah, true);
            $owner->IsUpdated = true;

            $game->notify->all("message", '${reaction_inject_code}: ${player_name} wounds ${character_inject_code} to ignore Maneuver costs.', [
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "character_inject_code" => $owner->getInjectCode(),
            ]);

            // WHY: Recalc after IsActive — EnteringPayState's early calc saw IsActive=false
            // (Yevgeni / 01133 shape).
            $game->theah->calculateInHandPayDiscount(
                $owner->ControllerId,
                $this->PayStateType,
                $this->DiscountedCardId,
                $this->InternalId
            );
        }

        $game->gamestate->nextState("done");
    }

    public function getManeuverFromCombatCardDiscount(Theah $theah, Card $combatCard, array &$explanations): int
    {
        $discount = parent::getManeuverFromCombatCardDiscount($theah, $combatCard, $explanations);

        if (! $this->IsActive || $combatCard->Id != $this->DiscountedCardId)
        {
            return $discount;
        }

        $actor = $theah->getDuelRoundActor();
        $owner = $this->getOwningCard($theah);
        if ($owner === null || $actor === null || $owner->ControllerId != $actor->ControllerId)
        {
            return $discount;
        }

        // WHY: "Ignore all costs" = full printed WealthCost of the combat card (01133 shape).
        if (! ($combatCard instanceof IWealthCost))
        {
            return $discount;
        }
        $amount = $combatCard->getWealthCost();
        if ($amount <= 0)
        {
            return $discount;
        }

        $discount += $amount;
        $explanations[] = sprintf(
            $theah->game->translate("%s: ignore all costs (Vissenta wounded)."),
            $owner->getInjectCode()
        );

        return $discount;
    }
}
