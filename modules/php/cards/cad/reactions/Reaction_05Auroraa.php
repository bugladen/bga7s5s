<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IPayTimeCostDiscount;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IWealthCost;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTurnEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

/**
 * Aurora first equip-discount Reaction.
 * WHY: Printed twice on Aurora — sibling Reaction_05Aurorab is identical but a separate
 * ClassId so setOwnerId Ids do not collide. Yevgeni/Daniella EnteringPayState Activate shape,
 * scoped to PAY_STATE_EQUIP_ATTACHMENT + controlling The City Docks.
 */
class Reaction_05Auroraa extends CardReaction implements IPayTimeCostDiscount
{
    private bool $IsActive = false;
    private int $PayStateType = 0;
    private int $DiscountedCardId = 0;
    private string $InternalId = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Equipping attachment has -1 cost (if you control The City Docks)";
    }

    public function getReactionDescription(Theah $theah): string
    {
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return parent::getReactionDescription($theah)
            . '${you} may reduce the cost of this attachment by 1: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $array[] = $this->createButtonProperty($theah->game, 'Activate', 'activate');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');

        return $array;
    }

    private function controllerControlsDocks(Theah $theah, int $controllerId): bool
    {
        $docks = $theah->getCityLocation(Game::LOCATION_CITY_DOCKS);
        return $docks !== null && $docks->Controller == $controllerId;
    }

    /**
     * WHY: Both Aurora Reactions stack on the same EnteringPayState. If Activate floors
     * remaining equip cost at 0, the sibling prompt is useless — drop it (Objection /
     * Embarrassing sibling-clear idiom). Do NOT deleteTransitionEventsBySourceId: both
     * share the scheme as sourceId. Sibling stays unused so it can fire on a later equip.
     */
    private function clearSiblingAuroraReactionIfCostZero(Game $game, $owner): void
    {
        $attachment = $game->theah->getAttachmentById($this->DiscountedCardId);
        if ($attachment === null || ! ($attachment instanceof IWealthCost))
        {
            return;
        }

        $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $performerId ? $game->theah->getCharacterById($performerId) : null;
        if ($performer === null)
        {
            return;
        }

        [$discount] = $game->theah->getEquipDiscount($performer, $attachment);
        if ($attachment->getWealthCost() - $discount > 0)
        {
            return;
        }

        if (! ($owner instanceof IHasReactions))
        {
            return;
        }

        foreach ($owner->getReactions() as $other)
        {
            if ($other instanceof Reaction_05Auroraa && $other->Id !== $this->Id)
            {
                $game->theah->deleteTransitionEvents($other->Id);
            }
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventEnteringPayState && $this->isAvailable())
        {
            if ($event->payStateType != Game::PAY_STATE_EQUIP_ATTACHMENT)
            {
                return;
            }

            $owner = $this->getOwningCard($event->theah);
            if ($owner === null || $event->playerId != $owner->ControllerId)
            {
                return;
            }

            // WHY: Cost left of • — controlling Docks gates the offer.
            if (! $this->controllerControlsDocks($event->theah, $owner->ControllerId))
            {
                return;
            }

            $card = $event->theah->game->getCardObjectFromDb($event->cardId);
            if (! ($card instanceof Attachment)
                || ! ($card instanceof IWealthCost)
                || $card->getWealthCost() <= 0)
            {
                return;
            }

            $this->PayStateType = $event->payStateType;
            $this->DiscountedCardId = $event->cardId;
            $this->InternalId = $event->internalId;
            $owner->IsUpdated = true;

            // WHY: stackEvent like Yevgeni — interrupt before pay UI / discount calc settles.
            $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $event->theah->stackEvent($transition);
        }

        if (($event instanceof EventPlayerTurnEnd
                || $event instanceof EventActionResolved
                || $event instanceof EventDuelEndOfRound)
            && $this->IsActive)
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

        if ($reactionId == 'activate')
        {
            $owner = $this->getOwningCard($game->theah);
            $this->IsActive = true;

            $game->globals->set(Game::ABNORMAL_FLOW, true);

            $this->setUsed($game->theah, true);
            $game->theah->addCardToWorld($owner);

            $game->theah->calculateInHandPayDiscount(
                $owner->ControllerId,
                $this->PayStateType,
                $this->DiscountedCardId,
                $this->InternalId
            );

            $this->clearSiblingAuroraReactionIfCostZero($game, $owner);
        }

        // WHY: Pass does not setUsed — may Activate on a later equip the same day.
        $game->gamestate->nextState('done');
    }

    /**
     * WHY: Multi-step equip UIs (Kaj Reaction_04042) let the player Back and pick a
     * different attachment after Activate. DiscountedCardId must follow the new target
     * or the -1 is lost; scoping to one id still prevents mid-chain bleed (Stubborn).
     */
    public function isDiscountActive(): bool
    {
        return $this->IsActive;
    }

    public function retargetDiscountedCard(int $cardId): void
    {
        if ($this->IsActive && $cardId > 0)
        {
            $this->DiscountedCardId = $cardId;
        }
    }

    public function clearActiveDiscount(): void
    {
        $this->IsActive = false;
        $this->DiscountedCardId = 0;
        $this->PayStateType = 0;
        $this->InternalId = '';
    }

    public function getEquipDiscount(Theah $theah, ?Character $performer, Attachment $attachment, array &$explanations): int
    {
        $discount = parent::getEquipDiscount($theah, $performer, $attachment, $explanations);

        if ($this->IsActive && $attachment->Id == $this->DiscountedCardId && $performer !== null)
        {
            $owner = $this->getOwningCard($theah);
            if ($owner !== null && $owner->ControllerId == $performer->ControllerId)
            {
                $discount += 1;
                $explanations[] = sprintf('%s: -1 because Reaction is active.', $owner->getInjectCode());
            }
        }

        return $discount;
    }
}
