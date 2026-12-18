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

// Covert Action: Target an enemy Sorcerer, Academic, or Zealot • Move them to this location.
class Action_05Monsignor extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Covert: Move Enemy Sorcerer/Academic/Zealot Here";
    }

    private function isCovertSite(Theah $theah, Character $owner): bool
    {
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $cityLocation = $theah->getCityLocation($owner->Location);
        return $cityLocation !== null && ! $cityLocation->isControlled();
    }

    private function hasEligibleTrait(Character $character): bool
    {
        return $character->hasTrait("Sorcerer")
            || $character->hasTrait("Academic")
            || $character->hasTrait("Zealot");
    }

    /**
     * WHY: "enemy" = different controller (Wardog) — not co-located "opposing". Exclude
     * characters already at Monsignor's location (move would be a no-op).
     *
     * @return list<Character>
     */
    private function getEligibleTargets(Theah $theah, Character $owner): array
    {
        $eligible = [];
        foreach ($theah->getCharactersInPlay() as $character)
        {
            if ($character->ControllerId == 0 || $character->ControllerId == $owner->ControllerId)
            {
                continue;
            }

            if ($character->Location == $owner->Location)
            {
                continue;
            }

            if (! $this->hasEligibleTrait($character))
            {
                continue;
            }

            if ($character->cannotMove())
            {
                continue;
            }

            $eligible[] = $character;
        }

        return $eligible;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $this->isCovertSite($theah, $owner))
        {
            return false;
        }

        // WHY: Target is left of • (cost) — gate availability on ≥1 legal enemy trait holder.
        return count($this->getEligibleTargets($theah, $owner)) > 0;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCharacter($game->theah);

        if ($character->ControllerId == 0 || $character->ControllerId == $owner->ControllerId)
        {
            return [false, "Target must be an enemy character."];
        }

        if ($character->Location == $owner->Location)
        {
            return [false, "Target is already at this location."];
        }

        if (! $this->hasEligibleTrait($character))
        {
            return [false, "Target must be a Sorcerer, Academic, or Zealot."];
        }

        if ($character->cannotMove())
        {
            return [false, sprintf("%s cannot move.", $character->Name)];
        }

        return [true, ""];
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Monsignor", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Move only when targeting survives (Cloud Bottle / UL / Maryam cancel).
        // Same seat as Action_02023 — ActionResolved stays unbatched so a batch strip
        // cannot eat it.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $game = $theah->game;
            $owner = $this->getOwningCharacter($theah);
            $target = $theah->getCharacterById($event->targetId);
            if ($owner === null || $target === null)
            {
                return;
            }

            // WHY: Covert recheck at resolve — claim mid-flow must not leave a free pull.
            if (! $this->isCovertSite($theah, $owner))
            {
                $theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
                return;
            }

            $moveEvent = EventFactory::createCardMovingEvent(
                $owner->ControllerId,
                $target->Id,
                $target->Location,
                $owner->Location,
                $engage = false,
                $owner->Id,
                $this->Id
            );
            $moveEvent->batchId = $event->batchId ?? $game->getNextEventBatchId();
            $theah->queueEvent($moveEvent);

            $theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05MONSIGNOR)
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

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05MONSIGNOR)
        {
            $owner = $this->getOwningCharacter($game->theah);

            if (! $this->isCovertSite($game->theah, $owner))
            {
                throw new UserException("Monsignor Bascalle must be at an uncontrolled City location.");
            }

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

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            // WHY: Fire targeting alone here. Move + ActionResolved queue from handleEvent
            // only when EventCharacterTargeted is not canceled. batchId: UL / Maryam /
            // Vittoria deleteEventBatch on cancel so Pass/Decline re-emit is clean.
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

            $game->gamestate->nextState("targetChosen");
        }
    }
}
