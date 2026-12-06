<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\ICancelReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

/**
 * Reaction: When the adversary would move during a duel • Cancel the movement and wound the adversary.
 *
 * WHY: Stubborn (01140) cancel-in-place on EventCardMoving + wound on post-pay Triggered.
 * Adversary = the duel participant not controlled by the Risk owner (BoyBand challenger/defender seat).
 *
 * WHY deleteEventBatch at intercept (UL 01032), not on Cancel click: Technique_03025b queues
 * both participants on one batchId. Stripping siblings must happen before either EventCardMoving
 * converts to CardMoved — otherwise the actor half (or a late CardMoved) resolves before the
 * reaction UI. extractEventBatch holds siblings so Decline/revert can put the whole package back.
 */
class Reaction_05Cornered extends RiskReaction implements ICancelReaction
{
    private ?EventCardMoving $eventCardMoving = null;
    /** @var list<Event> Sibling events pulled from the same batch at intercept. */
    private array $heldBatchEvents = [];
    private string $cardName = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Cancel Adversary Movement and Wound";
        $this->eventCardMoving = null;
        $this->heldBatchEvents = [];
    }

    public function getReactionDescription(Theah $theah): string
    {
        $destination = $this->eventCardMoving ? $this->eventCardMoving->toLocation : '';
        return parent::getReactionDescription($theah) . sprintf(
            '${you} may cancel the movement of %s to %s and wound them: ',
            $this->cardName,
            $destination
        );
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $array[] = $this->createButtonProperty($theah->game, 'Cancel Movement', 'cancel');
        $array[] = $this->createButtonProperty($theah->game, 'Decline', 'decline');

        return $array;
    }

    private function clearHeld(Theah $theah): void
    {
        $this->eventCardMoving = null;
        $this->heldBatchEvents = [];
        $this->cardName = '';

        $owner = $this->getOwningCard($theah);
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }
    }

    private function releaseHeld(Theah $theah): void
    {
        if ($this->eventCardMoving !== null)
        {
            $theah->queueEvent($this->eventCardMoving);
        }

        foreach ($this->heldBatchEvents as $sibling)
        {
            $theah->queueEvent($sibling);
        }

        $this->clearHeld($theah);
    }

    public function revertCancellation(Theah $theah): void
    {
        if ($this->eventCardMoving === null && $this->heldBatchEvents === [])
        {
            return;
        }

        $this->releaseHeld($theah);
    }

    /**
     * Duel adversary of the Risk's owner: the challenger/defender they do not control.
     */
    private function getAdversary(Theah $theah, Card $owner): ?Character
    {
        $challengerId = $theah->getDuelChallengerId();
        $defenderId = $theah->getDuelDefenderId();

        $ownParticipant = null;
        $adversary = null;

        foreach ([$challengerId, $defenderId] as $id)
        {
            if ($id === null || $id == 0)
            {
                continue;
            }
            $character = $theah->getCharacterById($id);
            if ($character === null)
            {
                continue;
            }
            if ($character->ControllerId == $owner->ControllerId)
            {
                $ownParticipant = $character;
            }
            else
            {
                $adversary = $character;
            }
        }

        if ($ownParticipant === null || $adversary === null)
        {
            return null;
        }

        return $adversary;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventCardMoving && ! $event->canceled && $this->isAvailable() && ! $event->unstoppable)
        {
            $owner = $this->getOwningCard($event->theah);
            // WHY: Pre-commit greps for literal `Location == Game::LOCATION_HAND` on RiskReaction.
            if ($owner === null || ! ($owner->Location == Game::LOCATION_HAND))
            {
                return;
            }

            if (! $event->theah->game->globals->get(Game::IN_DUEL))
            {
                return;
            }

            if (in_array($owner->Id, $event->cancelDeclinedByCardIds, true))
            {
                return;
            }

            $adversary = $this->getAdversary($event->theah, $owner);
            if ($adversary === null || $event->cardId != $adversary->Id)
            {
                return;
            }

            $card = $event->theah->getCardById($event->cardId);
            if (! ($card instanceof Character))
            {
                return;
            }

            $owner->IsUpdated = true;
            $this->eventCardMoving = clone $event;
            unset($this->eventCardMoving->theah);
            $this->cardName = $card->Name;
            $this->heldBatchEvents = [];
            $event->canceled = true;

            // WHY at intercept (not Cancel click): UL 01032 — siblings must leave the queue
            // before runEvents continues, or a same-priority CardMoving/CardMoved resolves
            // and the board moves before playerReaction opens.
            if ($event->batchId)
            {
                $extracted = $event->theah->extractEventBatch($event->batchId);
                foreach ($extracted as $sibling)
                {
                    unset($sibling->theah);
                    $this->heldBatchEvents[] = $sibling;
                }
            }

            $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $event->theah->stackEvent($reactionTransitionEvent);
        }

        if ($event instanceof EventRiskReactionTriggered && $event->internalId == $this->Id)
        {
            $game = $event->theah->game;
            $owner = $this->getOwningCard($game->theah);
            if ($owner === null)
            {
                return;
            }

            $adversaryId = $this->eventCardMoving?->cardId ?? 0;
            $adversary = $adversaryId > 0 ? $game->theah->getCharacterById($adversaryId) : null;

            $game->notify->all("message", '${reaction_inject_code}: ${player_name} cancelled the adversary\'s movement and wounds them.', [
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
            ]);

            if ($adversary !== null && ! $game->characterIsInDiscardOrLocker($adversary))
            {
                $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                    $adversary->Id,
                    $owner->Id,
                    1,
                    $owner->getInjectCode(),
                    $this->Id
                );
                $event->theah->queueEvent($woundEvent);
            }

            $this->clearHeld($event->theah);
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId == 'cancel')
        {
            $owner = $this->getOwningCard($game->theah);

            // Batch siblings already extracted at intercept — discard the hold on pay success
            // via Triggered. Keep them until then so revertCancellation (NoD) can restore.
            $event = EventFactory::createReactionPayTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $game->theah->stackEvent($event);

            $event = EventFactory::createEnteringPayStateEvent($owner->ControllerId, $owner->Id, Game::PAY_STATE_IN_HAND_REACTION, $this->Id);
            $game->theah->stackEvent($event);

            $this->setUsed($game->theah, true);
        }

        if ($reactionId == 'decline')
        {
            $owner = $this->getOwningCard($game->theah);

            if ($this->eventCardMoving !== null)
            {
                $this->eventCardMoving->cancelDeclinedByCardIds[] = $owner->Id;
            }

            $this->releaseHeld($game->theah);
        }

        $game->gamestate->nextState("done");
    }
}
