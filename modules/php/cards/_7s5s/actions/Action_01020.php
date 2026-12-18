<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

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

class Action_01020 extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Destroy Dante, Move Character");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if ( ! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $characters = $theah->getCharactersInPlay();
        $characters = array_filter($characters, fn($character) => $character->Id != $owner->Id && $character->Location != $owner->Location && ! $character->cannotMove());

        return count($characters) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $transition = EventFactory::createTransitionEvent($event->playerId, $this->OwnerId, "01020", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Move + ActionResolved only when EventCharacterTargeted survives. Cloud Bottle /
        // UL cancel that hook. Destroying Dante is the COST (before •) and stays in
        // actFromActionWithId — it always happens even if the targeting is canceled.
        // Destination rides CHOSEN_LOCATION because Dante may already be destroyed by the
        // time this hook runs (destroy is queued ahead of CharacterTargeted).
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $game = $theah->game;
            $owner = $this->getOwningCharacter($theah);
            $target = $theah->getCharacterById($event->targetId);
            $location = (string)$game->globals->get(Game::CHOSEN_LOCATION, '');
            if ($owner === null || $target === null || $location === '')
            {
                return;
            }

            $batchId = $event->batchId ?? $game->getNextEventBatchId();

            $moveEvent = EventFactory::createCardMovingEvent($owner->ControllerId, $target->Id, $target->Location, $location, false, $owner->Id, $this->Id);
            $moveEvent->batchId = $batchId;
            $theah->queueEvent($moveEvent);

            // ActionResolved stays unbatched (01160 convention) so a batch strip cannot eat it.
            $theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01020)
        {
            $owner = $this->getOwningCharacter($game->theah);

            $args["performerId"] = $owner->Id;

            $characters = $game->theah->getCharactersInPlay();
            $characters = array_values(array_filter($characters, fn($character) => $character->Id != $owner->Id && $character->Location != $owner->Location && ! $character->cannotMove()));

            $args["ids"] = array_map(fn($character) => $character->Id, $characters);
        }

        return $args;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCharacter($game->theah);
        if ($character->Location == $owner->Location)
        {
            return [false, $game->translate("Target character is at the same location as Dante")];
        }

        if ($character->cannotMove())
        {
            return [false, sprintf($game->translate("%s cannot move."), $character->Name)];
        }

        return [true, ""];
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01020)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException(sprintf($game->translate("Invalid target character id: %d"), $id));
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            // WHY: Destroy Dante above is the cost (rulebook: additional costs before • are paid
            // before effects). Move + ActionResolved emit from handleEvent only when
            // EventCharacterTargeted survives — Cloud Bottle cancels effects, not costs.
            // CHOSEN_LOCATION captures Dante's city slot before destroy relocates him.
            $game->globals->set(Game::CHOSEN_LOCATION, $owner->Location);

            $owner->unEquipAllAttachments($game->theah);
            $destroyEvent = EventFactory::createCharacterDestroyedEvent($owner->ControllerId, $owner->Id, $owner->getInjectCode());
            $game->theah->queueEvent($destroyEvent);

            $targetedEvent = EventFactory::createCharacterTargetedEvent($owner->ControllerId, $target->Id, $owner->Id, $this->Id);
            $targetedEvent->batchId = $game->getNextEventBatchId();
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            $game->gamestate->nextState("characterChosen");
        }
    }

}