<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// City Action: Engage Retainer • Move them and your Diplomat at this location to the
// same adjacent City location.
class Action_05Retainer extends CharacterAction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Engage; Move Retainer and your Diplomat to an adjacent City location";
    }

    /**
     * Your Diplomat at Retainer's location (excludes Retainer — "them and your Diplomat").
     *
     * @return list<Character>
     */
    private function getDiplomats(Theah $theah, Character $owner): array
    {
        // WHY queryCard: Patricia/Serenissima trait fiction only when the ability identifies itself.
        return array_values(array_filter(
            $theah->getCharactersAtLocationByPlayerId($owner->Location, $owner->ControllerId),
            fn(Character $character) =>
                $character->Id != $owner->Id
                && $character->hasTrait("Diplomat", $owner)
                && ! $theah->game->characterIsInDiscardOrLocker($character)
                && (! $owner->cannotMove() || ! $character->cannotMove())
        ));
    }

    /**
     * @return list<string>
     */
    private function getAdjacentDestinations(Theah $theah, Character $owner): array
    {
        return $theah->getAdjacentCityLocations($owner->Location, $includeHome = false);
    }

    private function isEligibleDiplomat(Theah $theah, Character $owner, Character $diplomat): bool
    {
        if ($diplomat->Id == $owner->Id)
        {
            return false;
        }

        if ($diplomat->ControllerId != $owner->ControllerId)
        {
            return false;
        }

        if ($diplomat->Location != $owner->Location)
        {
            return false;
        }

        if ($theah->game->characterIsInDiscardOrLocker($diplomat))
        {
            return false;
        }

        if ($owner->cannotMove() && $diplomat->cannotMove())
        {
            return false;
        }

        return $diplomat->hasTrait("Diplomat", $owner);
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

        // WHY: Engage printed as cost — Retainer must be ready.
        if ($owner->Engaged)
        {
            return false;
        }

        // WHY: Gate on a Diplomat even though Diplomat is after •. Printed "move them and
        // your Diplomat … to the same" is a bundled escort — without a Diplomat the Action
        // would degrade into Engage + solo Retainer move, which is not what the card says.
        if (count($this->getDiplomats($theah, $owner)) === 0)
        {
            return false;
        }

        if (count($this->getAdjacentDestinations($theah, $owner)) === 0)
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Retainer", $this->Id);
            $event->theah->queueEvent($transition);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $owner = $this->getOwningCharacter($game->theah);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05RETAINER)
        {
            $args['performerId'] = $owner->Id;
            // WHY array_values: non-sequential keys JSON-encode as objects; ids.forEach breaks.
            $args['ids'] = array_values(array_map(
                fn(Character $character) => $character->Id,
                $this->getDiplomats($game->theah, $owner)
            ));
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2)
        {
            $diplomatId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $args['performerId'] = $owner->Id;
            $args['diplomatId'] = $diplomatId;
            $args['locationIds'] = $this->getAdjacentDestinations($game->theah, $owner);
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05RETAINER)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $diplomat = $game->theah->getCharacterById($id);
            if ($diplomat === null)
            {
                throw new UserException("Character not found.");
            }

            if (! $this->isEligibleDiplomat($game->theah, $owner, $diplomat))
            {
                throw new UserException("Choose your Diplomat at Retainer's location.");
            }

            if (count($this->getAdjacentDestinations($game->theah, $owner)) === 0)
            {
                throw new UserException("There is no adjacent City location.");
            }

            $game->globals->set(Game::CHOSEN_CARD, $diplomat->Id);

            $game->notify->all("message", '${player_name} uses ${card_inject_code} with Diplomat ${diplomat_inject_code}.', [
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "card_inject_code" => $owner->getInjectCode(),
                "diplomat_inject_code" => $diplomat->getInjectCode(),
            ]);

            $game->gamestate->nextState("diplomatChosen");
        }
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $locationName = $ids[0] ?? '';
            $eligible = $this->getAdjacentDestinations($game->theah, $owner);
            if (! in_array($locationName, $eligible, true))
            {
                throw new UserException("Choose an adjacent City location.");
            }

            // WHY: Re-check Engage cost at confirm — intervening effects may have Engaged Retainer.
            if ($owner->Engaged)
            {
                throw new UserException("Retainer is already Engaged.");
            }

            $diplomatId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $diplomat = $game->theah->getCharacterById($diplomatId);
            if ($diplomat === null || ! $this->isEligibleDiplomat($game->theah, $owner, $diplomat))
            {
                throw new UserException("Choose your Diplomat at Retainer's location.");
            }

            if (! $owner->cannotMove() && ! $diplomat->cannotMove())
            {
                $game->notify->all("message", '${card_inject_code}: ${player_name} engages Retainer and moves them and ${diplomat_inject_code} to ${location}.', [
                    'i18n' => ['location'],
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'diplomat_inject_code' => $diplomat->getInjectCode(),
                    'location' => $locationName,
                ]);
            }
            elseif (! $diplomat->cannotMove())
            {
                $game->notify->all("message", '${card_inject_code}: ${player_name} engages Retainer and moves ${diplomat_inject_code} to ${location} (${card_inject_code} cannot move).', [
                    'i18n' => ['location'],
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'diplomat_inject_code' => $diplomat->getInjectCode(),
                    'location' => $locationName,
                ]);
            }
            elseif (! $owner->cannotMove())
            {
                $game->notify->all("message", '${card_inject_code}: ${player_name} engages Retainer and moves them to ${location} (${diplomat_inject_code} cannot move).', [
                    'i18n' => ['location'],
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'diplomat_inject_code' => $diplomat->getInjectCode(),
                    'location' => $locationName,
                ]);
            }

            // WHY: Engage is the printed cost — pay at final confirm so Back on either step
            // does not leave Retainer Engaged (01044 / Sawbones cost-at-confirm). Unbatched
            // so move cancels do not reverse the cost.
            $engageEvent = EventFactory::createCardEngagedEvent(
                $owner->ControllerId,
                $owner->Id,
                $owner->Id,
                $this->Id
            );
            $game->theah->queueEvent($engageEvent);

            // WHY shared batchId: Depose 04028 — both moves strip together if a late cancel fires.
            $batchId = $game->getNextEventBatchId();

            if (! $owner->cannotMove())
            {
                $moveRetainer = EventFactory::createCardMovingEvent(
                    $owner->ControllerId,
                    $owner->Id,
                    $owner->Location,
                    $locationName,
                    $engage = false,
                    $owner->Id,
                    $this->Id
                );
                $moveRetainer->batchId = $batchId;
                $game->theah->queueEvent($moveRetainer);
            }

            if (! $diplomat->cannotMove())
            {
                $moveDiplomat = EventFactory::createCardMovingEvent(
                    $owner->ControllerId,
                    $diplomat->Id,
                    $diplomat->Location,
                    $locationName,
                    $engage = false,
                    $owner->Id,
                    $this->Id
                );
                $moveDiplomat->batchId = $batchId;
                $game->theah->queueEvent($moveDiplomat);
            }

            // ActionResolved stays unbatched (01160 convention).
            $game->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));

            $game->gamestate->nextState("locationChosen");
        }
    }
}
