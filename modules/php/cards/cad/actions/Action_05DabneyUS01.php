<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_05DabneyUS01 extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = "Move to Adjacent Location; Issue Combat Challenge (Non-Leader)";
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $theah->cardInCity($owner) || $owner->cannotMove())
        {
            return false;
        }

        // WHY: No Engage / En Garde printed — engaged Valeri remains eligible (trichotomy c).
        if (! $owner->canChallenge($theah))
        {
            return false;
        }

        // WHY: PTv0.5.1 — "Target … • Move … Then challenge". Target is the cost (left of •),
        // so availability requires a challengeable opposing non-Leader at an adjacent City.
        // Contrast PTv0.5 location-first L→R (move always) — that print had no target cost.
        $adjacentLocations = $theah->getAdjacentCityLocations($owner->Location, $includeHome = false);
        foreach ($adjacentLocations as $adjacentLocation)
        {
            $opposingCharacters = $theah->getCharactersAtLocation($adjacentLocation);
            // WHY: Same gate in availability, args ids, and isValidTargetForAbility so UI
            // and server agree. Also require ChallengeIssued would succeed (Diplomatic Envoy
            // / Patricia / …) — otherwise Valeri moves, lands on ActivateTechnique with Back
            // locked, and soft-locks.
            $opposingCharacters = array_filter(
                $opposingCharacters,
                fn($c) => $c->isNotControlledByPlayer($playerId)
                    && ! $c->hasTrait("Leader")
                    && $theah->challengeCanBeIssued($owner->Id, $c->Id, Game::STAT_COMBAT)
            );
            if (count($opposingCharacters) > 0)
            {
                return true;
            }
        }

        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05DabneyUS01", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Come Hither (01162) / Amour (01104) pattern — gate move on
        // EventCharacterTargeted surviving. Challenge transition waits for EventCardMoved
        // (below) so a re-delivered targeting event cannot stack a second hub-exit
        // "05DabneyUS01_2" beside an unconsumed first one. Also fires "when targeted"
        // *before* technique activation overwrites TRANSITION_INTERNAL_ID (Premonition
        // journal 2026-09-05-07), so Vittoria can react with a Thug still in hand.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $game = $event->theah->game;
            $owner = $this->getOwningCharacter($event->theah);
            $target = $event->theah->getCharacterById($event->targetId);
            if ($target == null)
            {
                return;
            }

            // Sync after Vittoria/DI redirect so move destination and challenge defender match.
            $game->globals->set(Game::CHOSEN_PERFORMER, $owner->Id);
            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);
            $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
            // WHY: Dedicated type — not unrefusable (refuse allowed). Kept so ActivateTechnique
            // Back stays blocked after the move lands. Do not reuse VALERI_MIKHAILOV
            // (no-intervene) or STAND_YOUR_GROUND (scheme-owned / unrefusable). Keep OFF
            // stIssueChallenge auto-engage list (no Engage printed).
            $game->globals->set(Game::CHALLENGE_TYPE, Game::VALERI_CHALLENGE_TYPE);

            $batchId = $event->batchId ?? $game->getNextEventBatchId();

            // WHY: Decline/Pass re-delivers targeting — strip prior move/transition emit first.
            $event->theah->deleteEventBatch($batchId);
            $event->theah->deleteQueuedTransitionsNamed("05DabneyUS01_2");

            if ($owner->cannotMove())
            {
                $event->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
                return;
            }

            // WHY: Engage not printed — move without engaging (contrast base Valeri 01123 engage=true).
            $moveEvent = EventFactory::createCardMovingEvent(
                $owner->ControllerId,
                $owner->Id,
                $owner->Location,
                $target->Location,
                false,
                $owner->Id,
                $this->Id
            );
            $moveEvent->batchId = $batchId;
            $event->theah->queueEvent($moveEvent);
        }

        // WHY: Hub-exit after the move actually lands — not beside EventCharacterTargeted.
        // Queuing "05DabneyUS01_2" in the targeting handler left a duplicate in the events
        // table through ACTIVATE_TECHNIQUE; stIssueChallenge then entered 4530 and GS1'd.
        if ($event instanceof EventCardMoved && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner == null || $event->cardId != $owner->Id)
            {
                return;
            }

            $event->theah->deleteQueuedTransitionsNamed("05DabneyUS01_2");
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05DabneyUS01_2", $this->Id);
            $event->theah->queueEvent($transition);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05DABNEYUS01)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $args['performerId'] = $owner->Id;

            $adjacentLocations = $game->theah->getAdjacentCityLocations($owner->Location, $includeHome = false);
            $charactersIds = [];
            foreach ($adjacentLocations as $adjacentLocation)
            {
                $opposingCharacters = $game->theah->getCharactersAtLocation($adjacentLocation);
                $opposingCharacters = array_filter(
                    $opposingCharacters,
                    fn($c) => $c->isNotControlledByPlayer($owner->ControllerId)
                        && ! $c->hasTrait("Leader")
                        && $game->theah->challengeCanBeIssued($owner->Id, $c->Id, Game::STAT_COMBAT)
                );
                foreach ($opposingCharacters as $opposingCharacter)
                {
                    $charactersIds[] = $opposingCharacter->Id;
                }
            }

            // WHY: array_values so JSON is a dense array — associative keys become objects and break forEach.
            $args['ids'] = array_values($charactersIds);
        }

        return $args;
    }

    // WHY: Same gate as Andriana Action_02001. "05DabneyUS01_2" is TRANSITION_PRIORITY (9),
    // so CardMoved reactions (Soline Reaction_03040, pri 6) resolve first and can yank the
    // target off Valeri's landing spot before TECHNIQUE_AVAILABLE. stTechniqueAvailable
    // calls this and challengeSkipped when false — challenge requires same location.
    // Also re-check ChallengeIssued legality (Diplomatic Envoy etc.): Valeri always has a
    // Technique, so an illegal issue would soft-lock on ActivateTechnique with Back blocked.
    public function shouldIssueChallenge(Game $game): bool
    {
        $owner = $this->getOwningCharacter($game->theah);
        $targetId = (int) $game->globals->get(Game::CHOSEN_TARGET);
        $target = $game->theah->getCharacterById($targetId);

        if ($owner === null || $target === null)
        {
            return false;
        }

        if ($target->Location !== $owner->Location)
        {
            return false;
        }

        return $game->theah->challengeCanBeIssued($owner->Id, $target->Id);
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCharacter($game->theah);
        if ($character->ControllerId == $owner->ControllerId || $character->ControllerId == 0)
        {
            return [false, "Target must be controlled by an opponent."];
        }

        if ($character->hasTrait("Leader"))
        {
            return [false, "Target must be a non-Leader character."];
        }

        $locations = $game->theah->getAdjacentCityLocations($owner->Location, $includeHome = false);
        if (! in_array($character->Location, $locations))
        {
            return [false, "Target character is not at an adjacent location"];
        }

        if (! $game->theah->challengeCanBeIssued($owner->Id, $character->Id, Game::STAT_COMBAT))
        {
            return [false, "That character cannot be issued a Combat challenge."];
        }

        return [true, ""];
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05DABNEYUS01)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException("Character not found");
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            // WHY: Fire targeting alone here. Move + challenge transition are queued from
            // handleEvent only when EventCharacterTargeted is not canceled (see above).
            // batchId: UL / Maryam / Vittoria deleteEventBatch on cancel so Pass/Decline
            // re-emit is clean (Amour Action_01104 / Giacinto Action_01205).
            $batchId = $game->getNextEventBatchId();
            $targetedEvent = EventFactory::createCharacterTargetedEvent($owner->ControllerId, $target->Id, $owner->Id, $this->Id);
            $targetedEvent->batchId = $batchId;
            $game->theah->queueEvent($targetedEvent);

            // createActionResolvedEvent() is queued by the challenge resolution flow,
            // or by stTechniqueAvailable → challengeSkipped when shouldIssueChallenge fails.

            $game->gamestate->nextState("opponentChosen");
        }
    }
}
