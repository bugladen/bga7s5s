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
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationPressureResult;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// Action: Engage Claude • Pressure your Valet's location with Influence. If successful, claim it. Unlimited.
class Action_05Dandy43a extends CharacterAction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Engage; Pressure Valet's location with Influence; claim";
    }

    /**
     * Controlled Valets in a City location (Home has no claimable City pressure site).
     *
     * @return list<Character>
     */
    private function getValetsInCity(Theah $theah, Character $owner): array
    {
        $valets = [];
        foreach ($theah->getCharactersInPlayByPlayerId($owner->ControllerId) as $character)
        {
            // WHY queryCard: Serenissima/Patricia trait fiction (checklist 18b).
            if (! $character->hasTrait("Valet", $owner))
            {
                continue;
            }
            if (! $theah->cardInCity($character))
            {
                continue;
            }
            $valets[] = $character;
        }

        return $valets;
    }

    /**
     * Unique City locations among controlled Valets.
     *
     * @return list<string>
     */
    private function getValetLocations(Theah $theah, Character $owner): array
    {
        $locations = [];
        foreach ($this->getValetsInCity($theah, $owner) as $valet)
        {
            $locations[$valet->Location] = true;
        }

        return array_keys($locations);
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        // WHY: Engage printed — must be En Garde. Plain Action (Home legal).
        if ($owner->Engaged)
        {
            return false;
        }

        if (! $owner->canPressure(Game::STAT_INFLUENCE))
        {
            return false;
        }

        return count($this->getValetsInCity($theah, $owner)) > 0;
    }

    private function beginPressure(Theah $theah, Character $owner, string $location): void
    {
        $game = $theah->game;

        $game->globals->set(Game::PRESSURING_PLAYER, $owner->ControllerId);
        // WHY: resolvePressureLocation returns performer->Location when CHOSEN_PERFORMER
        // is set. Valet site can differ from Claude — clear performer and use
        // CHOSEN_LOCATION (Pack Tactics / Action_03054 destroy path).
        $game->globals->set(Game::CHOSEN_PERFORMER, 0);
        $game->globals->set(Game::CHOSEN_LOCATION, $location);
        $game->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
        $game->globals->set(Game::PRESSURE_STAT, Game::STAT_INFLUENCE);

        $engageEvent = EventFactory::createCardEngagedEvent(
            $owner->ControllerId,
            $owner->Id,
            $owner->Id,
            $this->Id
        );
        $theah->queueEvent($engageEvent);

        $pressureStats = $theah->getPressureStats($owner, $location, Game::STAT_INFLUENCE);
        $pressureOccuring = EventFactory::createPressureOccuringEvent(
            $owner->ControllerId,
            $owner->Id,
            $location,
            $pressureStats
        );
        $theah->queueEvent($pressureOccuring);

        $transition = EventFactory::createTransitionEvent(
            $owner->ControllerId,
            $owner->Id,
            "pressureLocation",
            $this->Id
        );
        $theah->queueEvent($transition);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $locations = $this->getValetLocations($event->theah, $owner);

            if (count($locations) === 0)
            {
                $event->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
                $this->setUsed($event->theah, false);
                return;
            }

            if (count($locations) === 1)
            {
                $this->beginPressure($event->theah, $owner, $locations[0]);
                return;
            }

            // Multiple Valet sites — pick which Valet's location to pressure.
            $transition = EventFactory::createTransitionEvent(
                $owner->ControllerId,
                $owner->Id,
                "05Dandy43a",
                $this->Id
            );
            $event->theah->queueEvent($transition);
        }

        if ($event instanceof EventLocationPressureResult && $event->abilityId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);

            if ($event->success)
            {
                if ($event->theah->canLocationBeClaimedBy($owner->ControllerId, $event->location))
                {
                    $claimEvent = EventFactory::createLocationClaimedEvent(
                        $owner->ControllerId,
                        $owner->Id,
                        $event->location
                    );
                    $event->theah->queueEvent($claimEvent);
                }
                else
                {
                    $event->theah->game->notify->all("message", '${location} cannot be claimed.', [
                        'i18n' => ['location'],
                        'location' => $event->location,
                    ]);
                }
            }

            $event->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
            // WHY: Unlimited — central confirm sets Used=true; clear so it stays available.
            $this->setUsed($event->theah, false);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05DANDY43A)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $args['performerId'] = $owner->Id;
            $args['ids'] = array_values(array_map(
                fn(Character $valet) => $valet->Id,
                $this->getValetsInCity($game->theah, $owner)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state != States::HIGH_DRAMA_PLAYER_TURN_05DANDY43A)
        {
            return;
        }

        $owner = $this->getOwningCharacter($game->theah);
        if ($owner->Engaged)
        {
            throw new UserException("Claude is already engaged.");
        }

        $valet = $game->theah->getCharacterById($id);
        $eligible = $this->getValetsInCity($game->theah, $owner);
        $eligibleIds = array_map(fn(Character $character) => $character->Id, $eligible);
        if ($valet === null || ! in_array($valet->Id, $eligibleIds, true))
        {
            throw new UserException("Choose one of your Valets in the City.");
        }

        $this->beginPressure($game->theah, $owner, $valet->Location);
        $game->gamestate->nextState("done");
    }
}
