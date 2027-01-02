<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ICardAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ISorcererAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTurnEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_04058 extends RiskReaction implements ISorcererAbility, IAbilityThatTargetsCharacters
{
    private ?EventCharacterBeingWounded $characterWoundedEvent = null;

    // WHY: Only honored for games saved before Decline was recorded on the wound event
    // itself (cancelDeclinedByCardIds).
    public bool $skipNextEvent = false;

    // WHY: Reaction prompts run after every queued wound. Mass-wound abilities (Divine
    // Discipline) deliver several eligible wounds before the first prompt opens, so later
    // ones wait here instead of overwriting the held wound.
    /** @var list<EventCharacterBeingWounded> */
    private array $deferredWounds = [];

    // WHY: Kept after targeting survives because a canceler (Hexenjagd, Torsten) may still
    // cancel the redirected wound. Cleared once restored so the restore happens only once.
    private ?EventCharacterBeingWounded $replacedWoundEvent = null;

    // WHY public: Cesca (Reaction_01008) beginCopy must survive serialize across target/pay.
    // When set, Decline / invalid-target must NOT re-release onto the performer — there is no
    // intercepted opponent wound to restore; release would wrongly wound Cesca's ally.
    public bool $isCescaCopy = false;

    public ?int $performerId = null;
    public ?int $chosenTargetId = null;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Wound Target Opposing Character Instead");
    }

    public function getReactionDescription(Theah $theah): string
    {
        $performer = $this->performerId !== null ? $theah->getCharacterById($this->performerId) : null;
        if ($performer !== null && ! $this->isCescaCopy)
        {
            // WHY: With several Sorcerers being wounded, the player needs to know which one
            // this prompt protects.
            return parent::getReactionDescription($theah) . sprintf(
                $theah->game->translate('${you} may wound a target opposing character instead of %s: '),
                $performer->Name
            );
        }

        return parent::getReactionDescription($theah) . $theah->game->translate('${you} may wound a target opposing character instead: ');
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $performer = $this->performerId !== null ? $theah->getCharacterById($this->performerId) : null;
        if ($performer === null)
        {
            // WHY: Always offer Decline — a failed Cesca beginCopy seed (performerId null)
            // previously returned zero buttons and soft-locked playerReaction.
            $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');
            return $array;
        }

        $owner = $this->getOwningCard($theah);
        if ($owner === null)
        {
            $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');
            return $array;
        }

        $opposing = $theah->getOpposingCharactersAtLocation($performer->Location, $owner->ControllerId);
        foreach ($opposing as $character)
        {
            $array[] = $this->createButtonProperty($theah->game, $character->Name, "redirect-{$character->Id}");
        }

        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');

        return $array;
    }

    private function shouldReactToEvent(Theah $theah, int $sourceId, string $abilityId, ?int $targetCharacterId): bool
    {
        $owner = $this->getOwningCard($theah);
        if ($owner === null)
        {
            return false;
        }

        if (! $this->isOpponentAbility($theah, $sourceId, $abilityId, $owner->ControllerId))
        {
            return false;
        }

        $performer = $theah->getCharacterById($targetCharacterId);
        if ($performer === null || $performer->ControllerId != $owner->ControllerId)
        {
            return false;
        }

        // En Garde Sorcerer — performer must be en garde and a Sorcerer.
        // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
        if ($performer->Engaged || ! $performer->hasTrait('Sorcerer', $owner))
        {
            return false;
        }

        $opposing = $theah->getOpposingCharactersAtLocation($performer->Location, $owner->ControllerId);
        if (count($opposing) === 0)
        {
            return false;
        }

        return true;
    }

    private function isOpponentAbility(Theah $theah, int $sourceId, string $abilityId, int $ownerPlayerId): bool
    {
        // WHY: Duel leftover-threat conversion queues EventCharacterBeingWounded with
        // sourceId = adversary character and abilityId = '' (StatesTrait stDuelEndOfRound).
        // Controller-only checks treat that as "opponent's ability" and wrongly offer this
        // Reaction. Empty abilityId = framework/threat wound, not an ability (same gate as
        // Cascade Reaction_02059 / Leather Spaulders Reaction_04053 / Kaspar _03014).
        if ($abilityId === '')
        {
            return false;
        }

        $source = $theah->getCardById($sourceId);
        if ($source)
        {
            return $source->ControllerId != $ownerPlayerId && $source->ControllerId != 0;
        }

        $action = $theah->getInPlayActionById($abilityId);
        if ($action && $action instanceof ICardAbility)
        {
            $owningCard = $action->getOwningCard($theah);
            return $owningCard !== null
                && $owningCard->ControllerId != $ownerPlayerId
                && $owningCard->ControllerId != 0;
        }

        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventPlayerTurnEnd && $this->replacedWoundEvent !== null)
        {
            $this->replacedWoundEvent = null;
            $this->resetSavedState($this->getOwningCard($event->theah));
        }

        if ($event instanceof EventCharacterBeingWounded && $this->isAvailable() && ! $event->canceled)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner === null || ! ($owner->Location == Game::LOCATION_HAND))
            {
                return;
            }

            // WHY: Temp hand copy from Cesca must not intercept unrelated wounds while waiting on target/pay.
            if ($this->isCescaCopy)
            {
                return;
            }

            if (in_array($owner->Id, $event->cancelDeclinedByCardIds))
            {
                return;
            }

            if ($this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId, $event->characterId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->characterWoundedEvent !== null)
                {
                    if ($this->chosenTargetId === null)
                    {
                        $deferred = clone $event;
                        unset($deferred->theah);
                        $this->deferredWounds[] = $deferred;
                        $owner->IsUpdated = true;
                        $event->canceled = true;
                    }
                    return;
                }

                $this->characterWoundedEvent = clone $event;
                unset($this->characterWoundedEvent->theah);
                $this->performerId = $event->characterId;
                $owner->IsUpdated = true;
                $event->canceled = true;

                $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                $event->theah->queueEvent($reactionTransitionEvent);
            }
        }

        if ($event instanceof EventRiskReactionTriggered && $event->internalId == $this->Id)
        {
            // WHY: Another reaction answered before pay can overwrite the shared REACTION_ID.
            if ($event->reactionId === 'decline' && $this->chosenTargetId === null)
            {
                return;
            }

            $game = $event->theah->game;
            $owner = $this->getOwningCard($event->theah);
            // Prefer sticky chosenTargetId (saved at pay) over parsing reactionId.
            $characterId = $this->chosenTargetId ?? (int) str_replace('redirect-', '', $event->reactionId);
            $character = $game->theah->getCharacterById($characterId);
            $performer = $game->theah->getCharacterById($this->performerId);

            if ($owner === null || $character === null || $performer === null)
            {
                return;
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $character);
            if (! $isValid)
            {
                $game->notify->all('message', clienttranslate('${character_inject_code} is not a valid target. ${error}'), [
                    'character_inject_code' => $character->getInjectCode(),
                    'error' => $errorMessage,
                ]);
                if ($this->isCescaCopy)
                {
                    // WHY: Synthetic wound only — do not dump it onto the original performer.
                    $this->characterWoundedEvent = null;
                }
                else
                {
                    // WHY: Pay already spent the Risk; re-release original wound so the ability does not fizzle.
                    $this->releaseEvent($game, (int) $this->performerId);
                }
                $this->setUsed($game->theah, true);
                $this->resetSavedState($owner);
                return;
            }

            $game->notify->all('message', clienttranslate('${reaction_inject_code}: ${player_name} used Reaction to wound ${character_inject_code} instead of ${performer_inject_code}.'), [
                'reaction_inject_code' => $owner->getInjectCode(),
                'player_name' => $game->getPlayerNameById($owner->ControllerId),
                'character_inject_code' => $character->getInjectCode(),
                'performer_inject_code' => $performer->getInjectCode(),
            ]);

            // WHY: Fire targeting alone here. Sorcerer start, the redirected wound and Sorcerer
            // played emit from the EventCharacterTargeted branch below only when targeting
            // survives (Cloud Bottle / UL / Maryam). Saved state (performerId / chosenTargetId /
            // characterWoundedEvent) therefore stays alive until that hook runs.
            $this->chosenTargetId = $character->Id;
            $targetedEvent = EventFactory::createCharacterTargetedEvent(
                $owner->ControllerId,
                $character->Id,
                $owner->Id,
                $this->Id,
                $performer->Id
            );
            $targetedEvent->batchId = $game->getNextEventBatchId();
            $event->theah->eventCheck($targetedEvent);
            $event->theah->queueEvent($targetedEvent);

            $this->setUsed($game->theah, true);
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventCharacterTargeted
            && $event->abilityId == $this->Id
            && $this->chosenTargetId !== null)
        {
            // WHY keep state when canceled: interceptors (Unyielding Loyalty, Cloud Bottle,
            // Cross of the Martyrs) set canceled while their player is still deciding and may
            // re-queue this event, possibly with a new target. A confirmed cancel arrives
            // through restoreWoundAfterCancel() instead.
            if ($event->canceled)
            {
                return;
            }

            $theah = $event->theah;
            $owner = $this->getOwningCard($theah);
            $character = $theah->getCharacterById($event->targetId);
            $performer = $this->performerId !== null ? $theah->getCharacterById($this->performerId) : null;

            if ($owner !== null && $character !== null && $performer !== null)
            {
                $sorceryStartEvent = EventFactory::createSorcererAbilityStartEvent(
                    $owner->ControllerId,
                    $owner->Id,
                    $this->Id,
                    $performer->Id,
                    $character->Id,
                    $character->Location
                );
                $theah->queueEvent($sorceryStartEvent);

                // WHY: No "(If they are able)" on print — redirect unconditionally (do not re-check source ability).
                if ($this->characterWoundedEvent !== null && ! $this->isCescaCopy)
                {
                    $this->replacedWoundEvent = clone $this->characterWoundedEvent;
                    $this->replacedWoundEvent->characterId = $performer->Id;
                }
                if ($this->characterWoundedEvent !== null)
                {
                    $this->characterWoundedEvent->cancelDeclinedByCardIds = [];
                }
                $this->releaseEvent($theah->game, $character->Id, $event->batchId);

                $sorceryPlayedEvent = EventFactory::createSorcererAbilityPlayedEvent(
                    $owner->ControllerId,
                    $owner->Id,
                    $this->Id,
                    $performer->Id,
                    $character->Id,
                    $character->Location
                );
                $theah->queueEvent($sorceryPlayedEvent);
            }

            $this->characterWoundedEvent = null;
            $this->resetSavedState($owner);
        }
    }

    /**
     * Called by any ability that has definitively canceled the effects of the ability on
     * $sourceId. No-op unless that source is a Shield Rite with a replacement in flight.
     *
     * WHY: The whole replacement ("Wound target opposing character instead") is Shield
     * Rite's effect. Canceling it means the original wound was never replaced, so the
     * performer takes it. Call after any deleteEventsTargetingCard / deleteEventBatch sweep.
     */
    public static function restoreWoundAfterCancel(Theah $theah, int $sourceId): void
    {
        $source = $sourceId > 0 ? $theah->getCardById($sourceId) : null;
        if (! ($source instanceof IHasReactions))
        {
            return;
        }

        foreach ($source->getReactions() as $reaction)
        {
            if ($reaction instanceof self)
            {
                $reaction->restoreWound($theah->game, $source);
            }
        }
    }

    private function restoreWound(Game $game, Card $owner): void
    {
        if ($this->chosenTargetId !== null && $this->performerId !== null)
        {
            if (! $this->isCescaCopy)
            {
                $this->releaseEvent($game, $this->performerId);
            }
            $this->characterWoundedEvent = null;
            $this->resetSavedState($owner);
        }
        elseif ($this->replacedWoundEvent !== null)
        {
            $game->theah->queueEvent($this->replacedWoundEvent);
        }
        else
        {
            return;
        }

        $this->replacedWoundEvent = null;
        $owner->IsUpdated = true;
        // WHY: Cancelers often call this from performReaction, outside runEvents' flush.
        $game->updateCardObjectInDb($owner);
    }

    private function releaseDeferredWounds(Game $game): void
    {
        foreach ($this->deferredWounds as $deferred)
        {
            $game->theah->queueEvent($deferred);
        }
        $this->deferredWounds = [];
    }

    private function markDeclined(Game $game, Card $owner): void
    {
        if ($this->characterWoundedEvent === null)
        {
            return;
        }

        $this->characterWoundedEvent->cancelDeclinedByCardIds[] = $owner->Id;
        // WHY: A second copy in hand would otherwise offer the identical choice again.
        foreach ($game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $owner->ControllerId) as $handCard)
        {
            if ($handCard->Id != $owner->Id
                && $handCard instanceof IHasReactions
                && ($handCard->getReactions()[0] ?? null) instanceof self)
            {
                $this->characterWoundedEvent->cancelDeclinedByCardIds[] = $handCard->Id;
            }
        }
    }

    private function releaseEvent(Game $game, int $characterId, ?int $batchId = null): void
    {
        if ($this->characterWoundedEvent)
        {
            $this->characterWoundedEvent->characterId = $characterId;
            if ($batchId !== null)
            {
                $this->characterWoundedEvent->batchId = $batchId;
            }
            $game->theah->queueEvent($this->characterWoundedEvent);
            $this->characterWoundedEvent = null;
        }
    }

    private function resetSavedState(?Card $owner): void
    {
        $this->performerId = null;
        $this->chosenTargetId = null;
        $this->isCescaCopy = false;
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }
    }

    /**
     * Cesca (Reaction_01008) copy entry: temp Risk is already in hand; skip intercept and open
     * the opposing-target chooser. Synthetic 1-wound is released onto the chosen target after pay.
     * WHY public: Reaction_01008 hosts via copyCard and must jump past EventCharacterBeingWounded.
     */
    public function beginCopy(Game $game, int $performerId): void
    {
        $owner = $this->getOwningCard($game->theah);
        if ($owner === null)
        {
            return;
        }

        // WHY addCardToWorld: createCardInLocation does not register the temp hand card.
        // Without it, sticky performerId is set on an orphan instance while getOwningCard /
        // playerReaction args load a fresh DB card with performerId=null → zero buttons.
        $game->theah->addCardToWorld($owner);

        // Prefer the reaction living on the world card (may differ from $this after DB reload).
        $copy = $owner->getReactionById($this->Id);
        if (! ($copy instanceof self))
        {
            return;
        }

        $copy->isCescaCopy = true;
        $copy->performerId = $performerId;
        $copy->chosenTargetId = null;
        $copy->skipNextEvent = false;
        $copy->deferredWounds = [];
        $copy->replacedWoundEvent = null;

        // WHY synthetic: original intercepted wound already resolved before Cesca's Copy click.
        // Fresh 1-wound from this copy; releaseEvent overwrites characterId with the chosen target.
        $wound = EventFactory::createCharacterBeingWoundedEvent(
            $performerId,
            $owner->Id,
            1,
            $owner->getInjectCode(),
            $copy->Id
        );
        unset($wound->theah);
        $copy->characterWoundedEvent = $wound;

        $owner->IsUpdated = true;
        // WHY immediate persist: beginCopy runs outside runEvents' IsUpdated flush; the
        // following reaction transition may open playerReaction on a new request that
        // rebuilds from DB.
        $game->updateCardObjectInDb($owner);

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $copy->Id);
        $game->theah->queueEvent($transition);
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCard($game->theah);
        if ($owner === null)
        {
            return [false, $game->translate('Invalid card.')];
        }

        $performer = $game->theah->getCharacterById($this->performerId);
        if ($performer === null)
        {
            return [false, $game->translate('Performer not found.')];
        }

        if (! $character->isControlled())
        {
            return [false, $game->translate('You cannot target a character that is not controlled.')];
        }

        if ($character->ControllerId == $owner->ControllerId)
        {
            return [false, $game->translate('You cannot target your own character.')];
        }

        if ($character->Location != $performer->Location)
        {
            return [false, $game->translate('Target character is not at the same location as the performer.')];
        }

        return [true, ''];
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);

        if ($reactionId !== 'decline')
        {
            $characterId = (int) str_replace('redirect-', '', $reactionId);
            $character = $game->theah->getCharacterById($characterId);
            if ($character === null)
            {
                throw new UserException($game->translate('Character not found.'));
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $character);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $this->chosenTargetId = $characterId;
            if ($owner === null)
            {
                throw new UserException($game->translate('Invalid card.'));
            }
            $owner->IsUpdated = true;

            // WHY before pay: these wounds land ahead of the redirect, so a canceler's sweep
            // of events on the target cannot delete them.
            $this->releaseDeferredWounds($game);

            $payEvent = EventFactory::createEnteringPayStateEvent($owner->ControllerId, $owner->Id, Game::PAY_STATE_IN_HAND_REACTION, $this->Id);
            $game->theah->queueEvent($payEvent);

            $payTransition = EventFactory::createReactionPayTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $game->theah->queueEvent($payTransition);
        }
        else
        {
            if ($this->isCescaCopy)
            {
                // WHY: No intercepted opponent wound — Decline just aborts the copy effect.
                $this->characterWoundedEvent = null;
            }
            else
            {
                // WHY: Intercept clones+cancels the wound. Decline must re-release onto the original
                // performer or the opponent's ability fizzles for free (Cross `_02016` fix).
                if ($this->performerId !== null && $owner !== null)
                {
                    $this->markDeclined($game, $owner);
                    $this->releaseEvent($game, $this->performerId);
                }
                $this->releaseDeferredWounds($game);
            }
            $this->resetSavedState($owner);
        }

        $game->gamestate->nextState('done');
    }
}
