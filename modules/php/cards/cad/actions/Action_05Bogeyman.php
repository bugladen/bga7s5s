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
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_05Bogeyman extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Issue a Combat Challenge to Opposing Wounded Character";
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);

        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        // WHY no !Engaged gate: print has no Engage cost. Engaged Il Ragno remains eligible
        // (Sanjay / CAD Valeri / Keelhaul trichotomy c).
        if (! $owner->canChallenge($theah) || $owner->DashedCombat)
        {
            return false;
        }

        return count($this->getEligibleTargets($theah, $owner)) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($event->playerId, $owner->Id, "05Bogeyman", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Gate hub-exit on EventCharacterTargeted surviving so Vittoria/UL/
        // Premonition can redirect or cancel at the printed targeting moment
        // (Sanjay Action_03037 / Dabney Action_05DabneyUS01).
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $game = $event->theah->game;
            $owner = $this->getOwningCharacter($event->theah);
            $target = $event->theah->getCharacterById($event->targetId);
            if ($target == null)
            {
                return;
            }

            // Sync after Vittoria/DI redirect so the challenge defender matches.
            $game->globals->set(Game::CHOSEN_PERFORMER, $owner->Id);
            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);
            $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
            // WHY BOGEYMAN_CHALLENGE_TYPE (kept out of stIssueChallenge's auto-engage
            // list): no Engage printed. NORMAL_CHALLENGE_TYPE would auto-engage him.
            $game->globals->set(Game::CHALLENGE_TYPE, Game::BOGEYMAN_CHALLENGE_TYPE);

            // WHY: Decline/Pass re-delivers targeting — strip a prior hub-exit first.
            $event->theah->deleteQueuedTransitionsNamed("05Bogeyman_2");
            $transitionEvent = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Bogeyman_2", $this->Id);
            $event->theah->queueEvent($transitionEvent);
        }
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCharacter($game->theah);

        if ($character->ControllerId == $owner->ControllerId || $character->ControllerId == 0)
        {
            return [false, "Target must be controlled by an opponent."];
        }

        if ($character->Location != $owner->Location)
        {
            return [false, "Target must be at Il Ragno's location."];
        }

        if ($character->Wounds <= 0)
        {
            return [false, "Target must be wounded."];
        }

        if (! $game->theah->challengeCanBeIssued($owner->Id, $character->Id, Game::STAT_COMBAT))
        {
            return [false, "That character cannot be issued a Combat challenge."];
        }

        return [true, ""];
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $args['performerId'] = $owner->Id;

            $targets = $this->getEligibleTargets($game->theah, $owner);
            // WHY: array_values so JSON is a dense array — associative keys become objects and break forEach.
            $args['ids'] = array_values(array_map(fn($character) => $character->Id, $targets));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN)
        {
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException("Invalid character.");
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $owner = $this->getOwningCharacter($game->theah);

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            // WHY: Fire targeting alone here. Challenge hub-exit is queued from
            // handleEvent only when EventCharacterTargeted is not canceled.
            // batchId: UL / Maryam / Vittoria deleteEventBatch on cancel so
            // Pass/Decline re-emit is clean (Dabney Action_05DabneyUS01).
            $batchId = $game->getNextEventBatchId();
            $targetedEvent = EventFactory::createCharacterTargetedEvent(
                $owner->ControllerId,
                $target->Id,
                $owner->Id,
                $this->Id
            );
            $targetedEvent->batchId = $batchId;
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            // createActionResolvedEvent is queued by the challenge resolution flow.

            $game->gamestate->nextState("targetChosen");
            return;
        }
    }

    /**
     * Opposing wounded characters at Il Ragno's location that can be challenged.
     */
    private function getEligibleTargets(Theah $theah, Character $owner): array
    {
        $opposing = $theah->getOpposingCharactersAtLocation($owner->Location, $owner->ControllerId);
        return array_values(array_filter(
            $opposing,
            fn($character) => $character->Wounds > 0
                && $theah->challengeCanBeIssued($owner->Id, $character->Id, Game::STAT_COMBAT)
        ));
    }
}
