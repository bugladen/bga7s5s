<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCards;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ISorcererAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\ICancelReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityStart;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01053 extends RiskReaction implements ICancelReaction
{
    private int $SourceId = 0;
    private int $TargetId = 0;
    // WHY: Official ruling on Hexenjagd's "Wound your performer at that location and cancel
    // the effects": "that location" is where the Sorcerer ability was performed (the
    // sorcerer performer's location), NOT the target card's location.
    private string $PerformerLocation = '';

    // WHY: Same effect set as Unyielding Loyalty (Reaction_01032). While the player
    // has chosen cancel and is in (or backing out of) pay, clone+cancel each effect
    // so EventHub (runEventHubAfterCards) never applies it. Decline re-queues them.
    private ?EventCardEngaged $engagedEvent = null;
    private ?EventCardEngarded $engardedEvent = null;
    private ?EventCardMoving $cardMovingEvent = null;
    private ?EventCharacterBeingWounded $characterWoundedEvent = null;
    private ?EventCharacterBeingHealed $characterHealedEvent = null;
    private ?EventChallengeIssued $challengeIssuedEvent = null;
    private ?EventCharacterTargeted $characterTargetedEvent = null;

    private bool $holdingEffects = false;
    private bool $skipNextEvent = false;
    // WHY: actPayForReaction reads Game::REACTION_ID. A leftover sibling Hexenjagd prompt
    // (starter decks run two) can Decline and overwrite that global to "decline" before
    // this copy's pay fires EventRiskReactionTriggered — which would then skip cancel
    // cleanup. Remember the cancel-* choice on the reaction itself.
    private string $chosenCancelReactionId = '';

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Cancel Sorcerer Ability Targeting a Card");
    }

    public function getReactionDescription(Theah $theah): string
    {
        return parent::getReactionDescription($theah) . $theah->game->translate('${you} may choose to cancel Sorcerer Ability Targeting Card: ');        
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $owner = $this->getOwningCard($theah);
        $location = $this->PerformerLocation;
        // WHY: Backward-compatible fallback for any serialized in-flight Reaction_01053
        // persisted before PerformerLocation existed.
        if ($location === '' && $this->TargetId != 0)
        {
            $target = $theah->getCardById($this->TargetId);
            $location = $target ? $target->Location : '';
        }

        $performers = $location !== ''
            ? $theah->getCharactersAtLocationbyPlayerId($location, $owner->ControllerId)
            : [];

        foreach ($performers as $performer)
        {
            $array[] = $this->createButtonProperty($theah->game, sprintf($theah->game->translate('Wound and Cancel Sorcerer Ability with %s'), $performer->Name), "cancel-{$performer->Id}");
        }

        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');

        return $array;
    }

    private function resolveSorcererPerformerLocation(Theah $theah, ?Card $source, $ability, int $performerId = 0): string
    {
        $performer = null;
        if ($performerId != 0)
        {
            $performer = $theah->getCardById($performerId);
        }

        if ($performer === null && $source instanceof Character)
        {
            $performer = $source;
        }
        elseif ($performer === null && $source instanceof Attachment && $source->AttachedToId != 0)
        {
            $performer = $theah->getCharacterById($source->AttachedToId);
        }
        elseif ($performer === null && $ability instanceof CardAction && $ability->RequiresPerformerSelected)
        {
            $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_PERFORMER);
            if ($chosenId != 0)
            {
                $performer = $theah->getCharacterById($chosenId);
            }
        }
        elseif ($performer === null && is_object($ability) && isset($ability->performerId) && (int) $ability->performerId > 0)
        {
            $performer = $theah->getCharacterById((int) $ability->performerId);
        }

        return $performer ? $performer->Location : '';
    }

    private function holdEvent(Event $event, string $property): void
    {
        $owner = $this->getOwningCard($event->theah);

        if ($this->skipNextEvent)
        {
            $this->skipNextEvent = false;
            $owner->IsUpdated = true;
            return;
        }

        if ($this->$property !== null)
        {
            return;
        }

        $clone = clone $event;
        unset($clone->theah);
        $this->$property = $clone;
        $event->canceled = true;
        $owner->IsUpdated = true;

        if ($event->batchId)
        {
            $event->theah->deleteEventBatch($event->batchId);
        }
    }

    private function clearEvents(Game $game): void
    {
        $this->engagedEvent = null;
        $this->engardedEvent = null;
        $this->cardMovingEvent = null;
        $this->characterWoundedEvent = null;
        $this->characterHealedEvent = null;
        $this->characterTargetedEvent = null;

        if ($this->challengeIssuedEvent != null)
        {
            $game->globals->set(Game::CHALLENGE_CANCELLED, true);
        }
        $this->challengeIssuedEvent = null;
    }

    private function releaseEvents(Game $game): void
    {
        if ($this->engagedEvent)
        {
            $game->theah->queueEvent($this->engagedEvent);
            $this->engagedEvent = null;
        }

        if ($this->engardedEvent)
        {
            $game->theah->queueEvent($this->engardedEvent);
            $this->engardedEvent = null;
        }

        if ($this->cardMovingEvent)
        {
            $game->theah->queueEvent($this->cardMovingEvent);
            $this->cardMovingEvent = null;
        }

        if ($this->characterWoundedEvent)
        {
            $game->theah->queueEvent($this->characterWoundedEvent);
            $this->characterWoundedEvent = null;
        }

        if ($this->characterHealedEvent)
        {
            $game->theah->queueEvent($this->characterHealedEvent);
            $this->characterHealedEvent = null;
        }

        if ($this->characterTargetedEvent)
        {
            $game->theah->queueEvent($this->characterTargetedEvent);
            $this->characterTargetedEvent = null;
        }

        if ($this->challengeIssuedEvent)
        {
            $game->theah->queueEvent($this->challengeIssuedEvent);
            $this->challengeIssuedEvent = null;
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventSorcererAbilityStart && $this->isAvailable() && ! $this->holdingEffects)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner->Location == Game::LOCATION_HAND)
            {
                $source = $event->theah->getCardById($event->sourceId);
                $ability = $source ? $source->getAbilityById($event->abilityId) : null;
                if ($event->targetId != 0
                    && ($ability instanceof IAbilityThatTargetsCards || $ability instanceof IAbilityThatTargetsCharacters))
                {
                    $performerLocation = $this->resolveSorcererPerformerLocation($event->theah, $source, $ability, $event->performerId);
                    if ($event->theah->locationInCity($performerLocation))
                    {
                        $performers = $event->theah->getCharactersAtLocationbyPlayerId($performerLocation, $owner->ControllerId);
                        if (count($performers) > 0)
                        {
                            $this->TargetId = $event->targetId;
                            $this->SourceId = $event->sourceId;
                            $this->PerformerLocation = $performerLocation;
                            $owner->IsUpdated = true;

                            $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                            $event->theah->stackEvent($transition);
                        }
                    }
                }
            }
        }

        if ($event instanceof EventCharacterTargeted && $this->isAvailable() && ! $this->holdingEffects && ! $event->canceled)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner->Location == Game::LOCATION_HAND)
            {
                $source = $event->theah->getCardById($event->sourceId);
                $ability = $source ? $source->getAbilityById($event->abilityId) : null;
                if ($event->targetId != 0 && $ability instanceof ISorcererAbility)
                {
                    //Hexenjagd text says "Sorcerer ability targets a card"; characters are cards, so character-targeting Sorceries trigger here. The existing EventSorcererAbilityStart branch only catches IAbilityThatTargetsCards (mutually exclusive with IAbilityThatTargetsCharacters per CLAUDE.md).
                    $performerLocation = $this->resolveSorcererPerformerLocation($event->theah, $source, $ability, $event->performerId);
                    if ($event->theah->locationInCity($performerLocation))
                    {
                        $performers = $event->theah->getCharactersAtLocationbyPlayerId($performerLocation, $owner->ControllerId);
                        if (count($performers) > 0)
                        {
                            $this->TargetId = $event->targetId;
                            $this->SourceId = $event->sourceId;
                            $this->PerformerLocation = $performerLocation;
                            $owner->IsUpdated = true;

                            $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                            $event->theah->stackEvent($transition);
                        }
                    }
                }
            }
        }

        // WHY: Same effect types as Reaction_01032. All have runEventHubAfterCards,
        // so canceling here prevents EventHub from applying them. Clone kept for Decline.
        if ($this->holdingEffects && ! $event->canceled)
        {
            if ($event instanceof EventCardEngaged && $event->cardId == $this->TargetId)
            {
                $this->holdEvent($event, 'engagedEvent');
            }

            if ($event instanceof EventCardEngarded && $event->cardId == $this->TargetId)
            {
                $this->holdEvent($event, 'engardedEvent');
            }

            if ($event instanceof EventCardMoving && $event->cardId == $this->TargetId)
            {
                $this->holdEvent($event, 'cardMovingEvent');
            }

            if ($event instanceof EventCharacterBeingWounded && $event->characterId == $this->TargetId)
            {
                $this->holdEvent($event, 'characterWoundedEvent');
            }

            if ($event instanceof EventCharacterBeingHealed && $event->characterId == $this->TargetId)
            {
                $this->holdEvent($event, 'characterHealedEvent');
            }

            if ($event instanceof EventCharacterTargeted && $event->targetId == $this->TargetId)
            {
                $this->holdEvent($event, 'characterTargetedEvent');
            }

            if ($event instanceof EventChallengeIssued
                && ($event->defenderId == $this->TargetId || $event->challengerId == $this->TargetId))
            {
                $this->holdEvent($event, 'challengeIssuedEvent');
            }
        }

        if ($event instanceof EventRiskReactionTriggered && $event->internalId == $this->Id)
        {
            // Prefer the sticky cancel choice when a sibling Decline overwrote REACTION_ID.
            $reactionId = $event->reactionId;
            if ($this->holdingEffects
                && $this->chosenCancelReactionId !== ''
                && ($reactionId === 'decline' || $reactionId === 'pass'))
            {
                $reactionId = $this->chosenCancelReactionId;
            }

            if ($reactionId != 'decline' && $reactionId != 'pass')
            {
                $game = $event->theah->game;
                $performerId = str_replace("cancel-", "", $reactionId);
                $performer = $game->theah->getCharacterById($performerId);
    
                $target = $game->theah->getCardById($this->TargetId);
                $owner = $game->theah->getCardById($this->OwnerId);

                // WHY: The cost is "wound your performer at that location," and Pull the
                // Strand's target is usually that same character. deleteEventsTargetingCard
                // matches any queued *Id equal to the target, so the cost wound has to be
                // queued after the sweep. Release the hold first too: while holdingEffects
                // is set, a wound on the target is intercepted and never applied.
                $game->theah->deleteEventsTargetingCard($this->TargetId);
                $game->theah->deleteTransitionEventsBySourceId($this->SourceId);
                $this->clearEvents($game);
                Reaction_04058::restoreWoundAfterCancel($game->theah, $this->SourceId);
                $this->holdingEffects = false;
                $this->chosenCancelReactionId = '';
                $this->PerformerLocation = '';
                // Belt-and-suspenders: performReaction already cleared siblings when cancel
                // was chosen; clear again in case a late offer stacked during pay.
                $this->clearSiblingHexenjagdReactionTransitions($game, $owner->Id, $owner->ControllerId);

                $woundEvent = EventFactory::createCharacterBeingWoundedEvent($performer->Id, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
                $game->theah->queueEvent($woundEvent);

                $game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} used Reaction to cancel the Sorcerer Ability Targeting ${card_inject_code}.'), [
                    "reaction_inject_code" => $owner->getInjectCode(),
                    "player_name" => $game->getActivePlayerName(),
                    "card_inject_code" => $target->getInjectCode(),
                ]);

                $this->setUsed($game->theah, true);
            }
        }        
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);

        if ($reactionId != 'decline')
        {
            $this->holdingEffects = true;
            $this->skipNextEvent = false;
            $this->chosenCancelReactionId = $reactionId;
            $owner->IsUpdated = true;

            // WHY: Starter decks run two Hexenjagd. SorcererAbilityStart stacks a reaction
            // transition per copy; releaseHandReactionsFromOnePlayer then drains them in
            // queue order. Without clearing siblings here, the second copy prompts while
            // this copy is holding/paying — Decline overwrites REACTION_ID to "decline"
            // before pay, so EventRiskReactionTriggered skips cancel cleanup; Back-then-
            // Decline on the holding copy re-queues Pull. Same discipline as Mireli
            // (Reaction_01135::clearSiblingMireliReactionTransitions).
            $this->clearSiblingHexenjagdReactionTransitions($game, $owner->Id, $owner->ControllerId);

            $event = EventFactory::createEnteringPayStateEvent($owner->ControllerId, $owner->Id, Game::PAY_STATE_IN_HAND_REACTION, $this->Id);
            $game->theah->queueEvent($event);

            $event = EventFactory::createReactionPayTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $game->theah->queueEvent($event);
        }

        if ($reactionId == 'decline')
        {
            // WHY: Only the copy that chose cancel holds clones. Decline on a never-engaged
            // sibling must not set skipNextEvent (stale skip would let the next held effect
            // through uncanceled) or call releaseEvents (no-op today, keep the gate explicit).
            if ($this->holdingEffects)
            {
                $this->releaseEvents($game);
                $this->holdingEffects = false;
                $this->skipNextEvent = true;
                $this->chosenCancelReactionId = '';
            }
            $this->PerformerLocation = '';
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState("done");
    }

    private function clearSiblingHexenjagdReactionTransitions(Game $game, int $ownerCardId, int $controllerId): void
    {
        $handCards = $game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $controllerId);
        foreach ($handCards as $handCard)
        {
            if ($handCard->Id == $ownerCardId || ! ($handCard instanceof IHasReactions))
            {
                continue;
            }

            foreach ($handCard->getReactions() as $otherReaction)
            {
                if ($otherReaction instanceof Reaction_01053)
                {
                    $game->theah->deleteTransitionEvents($otherReaction->Id);
                    $game->theah->deleteTransitionEventsBySourceId($handCard->Id);
                }
            }
        }
    }
}
