<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

/**
 * Action: Move target wounded enemy to your Duelist or Thug's City Location.
 *
 * WHY: Plain RiskAction (heading is Action, not City). No "performer" in print → no
 * RequiresPerformerSelected. "enemy" = opponent-controlled (not same-location opposing).
 * Character → location with Back (04028 seat); CharacterTargeted only at final confirm.
 */
class Action_05Cornered extends RiskAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Move Target Wounded Enemy to Duelist or Thug City Location";
    }

    /**
     * City locations where you control a Duelist or Thug, excluding $excludeLocation.
     *
     * @return list<string>
     */
    private function getValidDestinations(Theah $theah, int $playerId, string $excludeLocation = ''): array
    {
        $owner = $this->getOwningCard($theah);
        $destinations = [];

        foreach ($theah->getCityLocations() as $cityLocation)
        {
            $name = $cityLocation->Name;
            if ($excludeLocation !== '' && $name === $excludeLocation)
            {
                continue;
            }

            $characters = $theah->getCharactersAtLocationByPlayerId($name, $playerId);
            foreach ($characters as $character)
            {
                // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
                if ($character->hasTrait('Duelist', $owner) || $character->hasTrait('Thug', $owner))
                {
                    $destinations[] = $name;
                    break;
                }
            }
        }

        return $destinations;
    }

    /**
     * Wounded enemy characters that have at least one legal Duelist/Thug City destination.
     *
     * @return list<Character>
     */
    private function getValidTargets(Theah $theah, int $playerId): array
    {
        $characters = $theah->getCharactersInPlay();
        return array_values(array_filter(
            $characters,
            function (Character $character) use ($theah, $playerId)
            {
                if (! $character->isControlled() || $character->ControllerId == $playerId)
                {
                    return false;
                }
                if ($character->Wounds <= 0)
                {
                    return false;
                }
                if ($character->cannotMove())
                {
                    return false;
                }
                return count($this->getValidDestinations($theah, $playerId, $character->Location)) > 0;
            }
        ));
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        return count($this->getValidTargets($theah, $playerId)) > 0;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCard($game->theah);
        if ($owner === null)
        {
            return [false, "Risk not found."];
        }

        if (! $character->isControlled() || $character->ControllerId == $owner->ControllerId)
        {
            return [false, "Target must be a wounded enemy."];
        }

        if ($character->Wounds <= 0)
        {
            return [false, "Target must be wounded."];
        }

        if ($character->cannotMove())
        {
            return [false, sprintf("%s cannot move.", $character->Name)];
        }

        if (count($this->getValidDestinations($game->theah, $owner->ControllerId, $character->Location)) == 0)
        {
            return [false, "No Duelist or Thug City location to move them to."];
        }

        return [true, ""];
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Cornered", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Move only when EventCharacterTargeted survives. Cloud Bottle / UL / Maryam
        // cancel that hook — queuing the move beside the location confirm would skip cancel.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $game = $theah->game;
            $owner = $this->getOwningCard($theah);
            $target = $theah->getCharacterById($event->targetId);
            $location = (string)$game->globals->get(Game::CHOSEN_LOCATION);
            if ($owner === null || $target === null || $location === '')
            {
                return;
            }

            $moveEvent = EventFactory::createCardMovingEvent(
                $owner->ControllerId,
                $target->Id,
                $target->Location,
                $location,
                $engage = false,
                $owner->Id,
                $this->Id
            );
            $moveEvent->batchId = $event->batchId ?? $game->getNextEventBatchId();
            $theah->queueEvent($moveEvent);

            // ActionResolved stays unbatched (01160 convention) so a batch strip cannot eat it.
            $theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $owner = $this->getOwningCard($game->theah);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05CORNERED)
        {
            $args['ids'] = array_map(
                fn(Character $c) => $c->Id,
                $this->getValidTargets($game->theah, $owner->ControllerId)
            );
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05CORNERED_2)
        {
            $targetId = (int)$game->globals->get(Game::CHOSEN_TARGET);
            $target = $game->theah->getCharacterById($targetId);

            $args['characterId'] = $targetId;
            $args['locationIds'] = $target !== null
                ? $this->getValidDestinations($game->theah, $owner->ControllerId, $target->Location)
                : [];
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05CORNERED)
        {
            $character = $game->theah->getCharacterById($id);
            if ($character === null)
            {
                throw new UserException("Character not found");
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $character);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $game->globals->set(Game::CHOSEN_TARGET, $character->Id);

            $owner = $this->getOwningCard($game->theah);
            $game->notify->all("message", '${player_name} uses ${card_inject_code} targeting ${character_inject_code}.', [
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "card_inject_code" => $owner->getInjectCode(),
                "character_inject_code" => $character->getInjectCode(),
            ]);

            $game->gamestate->nextState("characterChosen");
        }
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05CORNERED_2)
        {
            $location = $ids[0];

            if ($game->theah->getCityLocation($location) == null)
            {
                throw new UserException("Location not found");
            }

            $owner = $this->getOwningCard($game->theah);
            $targetId = (int)$game->globals->get(Game::CHOSEN_TARGET);
            $target = $game->theah->getCharacterById($targetId);
            if ($target === null)
            {
                throw new UserException("Character not found");
            }

            $validDestinations = $this->getValidDestinations($game->theah, $owner->ControllerId, $target->Location);
            if (! in_array($location, $validDestinations))
            {
                throw new UserException("Location is not a City location with your Duelist or Thug.");
            }

            // WHY: Targeting fires at the FINAL confirm (destination), not at the character pick:
            // the character pick routes straight into the `_2` destination GameState (with Back),
            // so firing earlier would leave a stale targeting event if the player backs out.
            // Same seat as 04028 / 02023.
            $game->globals->set(Game::CHOSEN_LOCATION, $location);

            $game->notify->all("message", '${card_inject_code}: ${player_name} moves ${character_inject_code} to ${location_name}.', [
                "card_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "character_inject_code" => $target->getInjectCode(),
                "location_name" => $location,
            ]);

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

            $game->gamestate->nextState("locationChosen");
        }
    }
}
