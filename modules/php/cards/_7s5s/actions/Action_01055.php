<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskCityAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRangedAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_01055 extends RiskCityAction implements IAbilityThatTargetsCharacters, IRangedAbility
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = "Move Opposing Charater to Adjacent Location";
        $this->RequiresPerformerSelected = true;
    }

    private function getValidPerformers(int $playerId, Theah $theah): array
    {
        $characters = $theah->getCharactersInCityByPlayerId($playerId);

        $validPerformers = [];
        foreach ($characters as $character)
        {
            $opposingCharacters = $theah->getCharactersAtLocation($character->Location);
            $opposingCharacters = array_filter($opposingCharacters, fn($c) => $c->isNotControlledByPlayer($playerId) && ! $c->cannotMove());

            // WHY: countsAsEquippedWithRangedWeapon — real Weapon+Ranged, or a
            // controller fiction override, for this player's ability checks.
            if ($character->countsAsEquippedWithRangedWeapon($theah, $playerId) && (count($opposingCharacters) > 0))
            {
                $validPerformers[] = $character;
            }
        }

        return $validPerformers;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if ( ! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $validPerformers = $this->getValidPerformers($playerId, $theah);

        return count($validPerformers) > 0;
    }

    public function getPerformersForAction(int $playerId, Theah $theah): array
    {
        return $this->getValidPerformers($playerId, $theah);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId === $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTransitionEvent($event->playerId, $owner->Id, "01055", $this->Id);
            $event->theah->queueEvent($transition);
        }

        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $game = $theah->game;
            $owner = $this->getOwningCard($theah);
            $target = $theah->getCharacterById($event->targetId);
            $performer = $theah->getCharacterById((int)$game->globals->get(Game::CHOSEN_PERFORMER));
            $location = (string)$game->globals->get(Game::CHOSEN_LOCATION);
            if ($owner === null || $target === null || $performer === null || $location === '')
            {
                return;
            }

            $moveEvent = EventFactory::createCardMovingEvent($performer->ControllerId, $target->Id, $target->Location, $location, $engage = false, $owner->Id, $this->Id);
            $moveEvent->batchId = $event->batchId ?? $game->getNextEventBatchId();
            $theah->queueEvent($moveEvent);

            // RangedAbilityPlayed / ActionResolved stay unbatched (01049 / 01160 convention) so a
            // racing deleteEventBatch cannot strip the resolve.
            $theah->queueEvent(EventFactory::createRangedAbilityPlayedEvent($owner->ControllerId, $owner->Id, $this->Id, $performer->Id, $target->Id, $location));
            $theah->queueEvent(EventFactory::createActionResolvedEvent($performer->ControllerId));
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_DRAMA_PLAYER_TURN_01055)
        {
            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);
    
            $args["performerId"] = $performer->Id;

            $characters = $game->theah->getCardObjectsAtLocation($performer->Location);
            $characters = array_values(array_filter($characters, fn($character) => $character instanceof Character && $character->isNotControlledByPlayer($performer->ControllerId) && ! $character->cannotMove()));

            $args["characterIds"] = array_map(fn($character) => $character->Id, $characters);
        }

        if ($state === States::HIGH_DRAMA_PLAYER_TURN_01055_2)
        {
            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);
    
            $args["performerId"] = $performer->Id;

            $targetId = $game->globals->get(Game::CHOSEN_TARGET);
            $target = $game->theah->getCharacterById($targetId);

            $args["targetId"] = $target->Id;

            $args["locationIds"] = $game->theah->getAdjacentCityLocations($target->Location, $includeHome = false);
        }

        return $args;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $game->theah->getCharacterById($performerId);

        if ($character->ControllerId == $performer->ControllerId)
        {
            return [false, $game->translate("You cannot move one of your own characters.")];
        }

        if ($performer->Location != $character->Location)
        {
            return [false, $game->translate("You cannot move a character that is at a different location.")];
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

        if ($state === States::HIGH_DRAMA_PLAYER_TURN_01055)
        {
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException($game->translate("Character not found."));
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            $game->gamestate->nextState("characterChosen");
        }
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state === States::HIGH_DRAMA_PLAYER_TURN_01055_2)
        {
            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);

            $targetId = $game->globals->get(Game::CHOSEN_TARGET);
            $target = $game->theah->getCharacterById($targetId);

            $location = $ids[0];
            $locations = $game->theah->getAdjacentCityLocations($target->Location, $includeHome = false);
            if (!in_array($location, $locations))
            {
                throw new UserException(sprintf($game->translate("Location %s is not adjacent to %s."), $location, $target->Location));
            }

            $owner = $this->getOwningCard($game->theah);

            // WHY: Targeting fires at the FINAL confirm (destination), not at the character pick:
            // the character pick routes straight into the `_2` destination GameState (with Back),
            // so firing earlier would leave a stale targeting event if the player backs out.
            // The destination rides CHOSEN_LOCATION so handleEvent can emit the move only when
            // EventCharacterTargeted survives (Cloud Bottle / UL cancel it). Same seat as 04028.
            $game->globals->set(Game::CHOSEN_LOCATION, $location);

            $targetedEvent = EventFactory::createCharacterTargetedEvent($performer->ControllerId, $target->Id, $owner->Id, $this->Id);
            $targetedEvent->batchId = $game->getNextEventBatchId();
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            $game->notify->all("message", clienttranslate('${player_name} chose to have ${performer_inject_code} move ${target_inject_code} to ${location_name}.'), [
                "i18n" => ["location_name", "performer_inject_code"],
                "player_name" => $game->getPlayerNameById($performer->ControllerId),
                "performer_inject_code" => $performer->getInjectCode(),
                "target_inject_code" => $target->getInjectCode(),
                "location_name" => $location
            ]);

            $game->gamestate->nextState("locationChosen");
        }
    }   

}