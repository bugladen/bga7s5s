<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ICardAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_03031 extends RiskReaction
{
    private ?EventCardEngaged $engagedEvent = null;
    private ?EventCardMoving $cardMovingEvent = null;
    private ?EventCharacterBeingWounded $characterWoundedEvent = null;
    private ?EventCharacterIntervened $characterIntervenedEvent = null;

    // WHY: "Your performer ... suffers those effects instead" covers every effect the same
    // ability has on the protected character, in their original order. The per-type slots
    // above are only read for games saved before this list existed.
    /** @var list<EventCardEngaged|EventCardMoving|EventCharacterBeingWounded> */
    private array $heldEvents = [];

    // WHY: Reaction prompts run after every queued effect. Mass effects (Divine Discipline)
    // deliver several eligible events before the first prompt opens, so effects on other
    // characters wait here instead of overwriting the held ones.
    /** @var list<Event> */
    private array $deferredEvents = [];

    // WHY: Another reaction answered before pay can overwrite the shared REACTION_ID.
    private ?int $chosenPerformerId = null;

    // Still used for interventions and for games saved before cancelDeclinedByCardIds.
    private bool $skipNextEvent = false;

    private ?string $savedAbilityId = null;
    private ?int $savedSourceId = null;
    private ?int $targetCharacterId = null;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Redirect Opponent Ability to Performer at Location");
    }

    public function getReactionDescription(Theah $theah): string
    {
        $target = $this->targetCharacterId !== null ? $theah->getCharacterById($this->targetCharacterId) : null;
        if ($target !== null)
        {
            // WHY: With several characters affected, the player needs to know which one
            // this prompt protects.
            return parent::getReactionDescription($theah) . sprintf(
                $theah->game->translate('${you} may choose a performer to suffer the effects instead of %s: '),
                $target->Name
            );
        }

        return parent::getReactionDescription($theah) . $theah->game->translate('${you} may redirect the ability to your performer at this location: ');
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $owner = $this->getOwningCard($theah);
        $targetCharacter = $theah->getCharacterById($this->targetCharacterId);
        if ($targetCharacter === null)
        {
            return $array;
        }

        $performers = $theah->getCharactersAtLocationByPlayerId($targetCharacter->Location, $owner->ControllerId);
        $performers = array_filter($performers, fn($character) => $character->Id != $this->targetCharacterId);
        foreach ($performers as $performer)
        {
            $array[] = $this->createButtonProperty($theah->game, $performer->Name, "redirect-$performer->Id");
        }

        $array[] = $this->createButtonProperty($theah->game, "Decline", "decline");

        return $array;
    }

    private function shouldReactToEvent(Theah $theah, int $sourceId, string $abilityId, ?int $targetCharacterId = null): bool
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

        $targetCharacter = $theah->getCharacterById($targetCharacterId);
        if ($targetCharacter === null || $targetCharacter->ControllerId != $owner->ControllerId)
        {
            return false;
        }

        $performersAtLocation = $theah->getCharactersAtLocationByPlayerId($targetCharacter->Location, $owner->ControllerId);
        $performersAtLocation = array_filter($performersAtLocation, fn($character) => $character->Id != $targetCharacter->Id);
        if (count($performersAtLocation) == 0)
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
        // Shield Rite Reaction_04058 / Cascade Reaction_02059 / Kaspar _03014).
        // Latent sibling flagged in journal 2026-10-03-04 — now reported with Léontine
        // leftover threat vanishing after Decline.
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
            return $owningCard !== null && $owningCard->ControllerId != $ownerPlayerId && $owningCard->ControllerId != 0;
        }

        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (($event instanceof EventCardEngaged
                || $event instanceof EventCardMoving
                || $event instanceof EventCharacterBeingWounded)
            && $this->isAvailable() && ! $event->canceled)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner === null || ! ($owner->Location == Game::LOCATION_HAND))
            {
                return;
            }

            if (in_array($owner->Id, $event->cancelDeclinedByCardIds))
            {
                return;
            }

            $characterId = $event instanceof EventCharacterBeingWounded ? $event->characterId : $event->cardId;
            if ($this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId, $characterId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                $clone = clone $event;
                unset($clone->theah);

                if ($this->isHolding())
                {
                    if ($this->chosenPerformerId !== null)
                    {
                        return;
                    }

                    if ($this->characterIntervenedEvent === null
                        && $characterId == $this->targetCharacterId
                        && $event->sourceId == $this->savedSourceId
                        && $event->abilityId == $this->savedAbilityId)
                    {
                        $this->heldEvents[] = $clone;
                    }
                    else
                    {
                        $this->deferredEvents[] = $clone;
                    }
                    $owner->IsUpdated = true;
                    $event->canceled = true;
                    return;
                }

                $this->heldEvents = [$clone];
                $this->savedAbilityId = $event->abilityId;
                $this->savedSourceId = $event->sourceId;
                $this->targetCharacterId = $characterId;
                $owner->IsUpdated = true;
                $event->canceled = true;

                $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                $event->theah->queueEvent($reactionTransitionEvent);
            }
        }

        if ($event instanceof EventCharacterIntervened && $this->isAvailable() && ! $event->canceled)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner === null || ! ($owner->Location == Game::LOCATION_HAND))
            {
                return;
            }

            $intervener = $event->theah->getCharacterById($event->newTargetId);
            if ($intervener === null || $intervener->ControllerId != $owner->ControllerId)
            {
                return;
            }

            if ($this->skipNextEvent)
            {
                $this->skipNextEvent = false;
                $owner->IsUpdated = true;
                return;
            }

            $performersAtLocation = $event->theah->getCharactersAtLocationByPlayerId($intervener->Location, $owner->ControllerId);
            $performersAtLocation = array_filter($performersAtLocation, fn($character) => $character->Id != $intervener->Id);
            if (count($performersAtLocation) > 0 && ! $this->isHolding())
            {
                $this->characterIntervenedEvent = clone $event;
                unset($this->characterIntervenedEvent->theah);
                $this->targetCharacterId = $intervener->Id;
                $owner->IsUpdated = true;
                $event->canceled = true;

                $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                $event->theah->queueEvent($reactionTransitionEvent);
            }
        }

        if ($event instanceof EventRiskReactionTriggered && $event->internalId == $this->Id)
        {
            if ($event->reactionId != 'decline' || $this->chosenPerformerId !== null)
            {
                $game = $event->theah->game;
                $owner = $this->getOwningCard($event->theah);
                $characterId = $this->chosenPerformerId ?? (int) str_replace("redirect-", "", $event->reactionId);
                $this->chosenPerformerId = null;
                $character = $game->theah->getCharacterById($characterId);

                $game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} used Reaction to redirect the ability to ${character_inject_code}.'), [
                    "reaction_inject_code" => $owner->getInjectCode(),
                    "player_name" => $game->getPlayerNameById($owner->ControllerId),
                    "character_inject_code" => $character->getInjectCode(),
                ]);

                $ability = $this->loadAbility($game->theah);
                if ($ability)
                {
                    [$isValid, ] = $ability->isValidTargetForAbility($game, $character);
                    if ($isValid)
                    {
                        $this->releaseEvent($game, $characterId);
                    }
                    else
                    {
                        $game->notify->all("message", clienttranslate('${character_inject_code} is not a valid target for the ability. The ability has been canceled.'), [
                            "character_inject_code" => $character->getInjectCode(),
                        ]);
                        $this->cancelEvents($game);
                    }
                }
                else
                {
                    // WHY: Card text is effect-based ("would wound, move, or engage"), not "targets".
                    // Non-targeting abilities still emit these events; redirect without isValidTargetForAbility.
                    $this->releaseEvent($game, $characterId);
                }

                $this->setUsed($game->theah, true);
            }
        }
    }

    private function isHolding(): bool
    {
        return count($this->heldEvents) > 0
            || $this->engagedEvent !== null
            || $this->cardMovingEvent !== null
            || $this->characterWoundedEvent !== null
            || $this->characterIntervenedEvent !== null;
    }

    private function releaseEvent(Game $game, int $characterId)
    {
        foreach ($this->heldEvents as $held)
        {
            if ($held instanceof EventCharacterBeingWounded)
            {
                $held->characterId = $characterId;
            }
            else
            {
                $held->cardId = $characterId;
            }
            $game->theah->queueEvent($held);
        }
        $this->heldEvents = [];

        if ($this->engagedEvent)
        {
            $this->engagedEvent->cardId = $characterId;
            $game->theah->queueEvent($this->engagedEvent);
            $this->engagedEvent = null;
        }

        if ($this->cardMovingEvent)
        {
            $this->cardMovingEvent->cardId = $characterId;
            $game->theah->queueEvent($this->cardMovingEvent);
            $this->cardMovingEvent = null;
        }

        if ($this->characterWoundedEvent)
        {
            $this->characterWoundedEvent->characterId = $characterId;
            $game->theah->queueEvent($this->characterWoundedEvent);
            $this->characterWoundedEvent = null;
        }

        if ($this->characterIntervenedEvent)
        {
            $intervener = $game->theah->getCharacterById($this->targetCharacterId);
            $intervener->removeCondition(Game::DUEL_DEFENDER);

            $performer = $game->theah->getCharacterById($characterId);
            $performer->addCondition(Game::DUEL_DEFENDER);

            $game->globals->set(Game::CHOSEN_TARGET, $performer->Id);

            $this->characterIntervenedEvent->oldTargetId = $intervener->Id;
            $this->characterIntervenedEvent->newTargetId = $performer->Id;
            $game->theah->queueEvent($this->characterIntervenedEvent);
            $this->characterIntervenedEvent = null;
        }
    }

    private function loadAbility(Theah $theah): ?IAbilityThatTargetsCharacters
    {
        if ($this->savedSourceId !== null && $this->savedAbilityId !== null)
        {
            $source = $theah->getCardById($this->savedSourceId);
            if ($source)
            {
                $ability = $source->getAbilityById($this->savedAbilityId);
                if ($ability instanceof IAbilityThatTargetsCharacters)
                {
                    return $ability;
                }
            }

            $action = $theah->getInPlayActionById($this->savedAbilityId);
            if ($action instanceof IAbilityThatTargetsCharacters)
            {
                return $action;
            }
        }
        return null;
    }

    private function cancelEvents(Game $game): void
    {
        $this->heldEvents = [];
        $this->engagedEvent = null;
        $this->cardMovingEvent = null;
        $this->characterWoundedEvent = null;
        $this->characterIntervenedEvent = null;
        // WHY: Do not set CHALLENGE_CANCELLED. Altruistic only redirects wound/move/
        // engage — never holds ChallengeIssued. An unconditional flag here poisoned
        // the next hub-exit challenge at stTechniqueAvailable (same Vittoria /
        // UL lesson, journal 2026-10-19 / Sanjay report).
    }

    private function releaseDeferredEvents(Game $game): void
    {
        foreach ($this->deferredEvents as $deferred)
        {
            $game->theah->queueEvent($deferred);
        }
        $this->deferredEvents = [];
    }

    private function releaseOriginal(Game $game, ?Card $owner): void
    {
        if (! $this->isHolding())
        {
            return;
        }

        if (count($this->heldEvents) > 0 && $owner !== null)
        {
            $declinedBy = [$owner->Id];
            // WHY: A second copy in hand would otherwise offer the identical choice again.
            foreach ($game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $owner->ControllerId) as $handCard)
            {
                if ($handCard->Id != $owner->Id
                    && $handCard instanceof IHasReactions
                    && ($handCard->getReactions()[0] ?? null) instanceof self)
                {
                    $declinedBy[] = $handCard->Id;
                }
            }
            foreach ($this->heldEvents as $held)
            {
                $held->cancelDeclinedByCardIds = array_merge($held->cancelDeclinedByCardIds, $declinedBy);
            }
        }
        else
        {
            $this->skipNextEvent = true;
        }

        $this->chosenPerformerId = null;
        $this->releaseEvent($game, $this->targetCharacterId);
        $this->releaseDeferredEvents($game);
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }
    }

    // WHY: Night of Drinking deletes EventRiskReactionTriggered. Canceling the replacement
    // means the held effects were never replaced, so the original character suffers them.
    public function revertCancellation(Theah $theah): void
    {
        $this->releaseOriginal($theah->game, $this->getOwningCard($theah));
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);
        if ($reactionId != 'decline')
        {
            $this->chosenPerformerId = (int) str_replace("redirect-", "", $reactionId);
            $owner->IsUpdated = true;
            $this->releaseDeferredEvents($game);

            $payEvent = EventFactory::createEnteringPayStateEvent($owner->ControllerId, $owner->Id, Game::PAY_STATE_IN_HAND_REACTION, $this->Id);
            $game->theah->queueEvent($payEvent);

            $payTransition = EventFactory::createReactionPayTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $game->theah->queueEvent($payTransition);
        }
        else
        {
            // WHY: Decline means "do not redirect," not "cancel the effect." Cancel-first
            // already nullified the original; without re-release, wound/move/engage vanish
            // permanently. Intervene already released here; wound/move/engage must too
            // (Shield Rite Reaction_04058 / Cascade Reaction_02059 Decline shape).
            $this->releaseOriginal($game, $owner);
        }

        $game->gamestate->nextState('done');
    }
}
