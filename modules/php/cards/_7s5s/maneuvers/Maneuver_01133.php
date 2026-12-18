<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ISorcererAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_01133 extends Maneuver implements ISorcererAbility
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Move Both Participants to Adjacent Location");
    }

    // WHY: Keep the maneuver button visible when either participant cannot move so
    // the player can attempt it and see why it failed (Maneuver_01033 / Maneuver_01164
    // shape). Without an activate-time gate, actFromManeuverWithIds queues two separate
    // moves: queueEvent drops only the Harpooned/Shackled participant and moves the
    // other, splitting the duel across two locations.
    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventManeuverActivated && $event->maneuverId == $this->Id)
        {
            $inDuel = $event->theah->game->globals->get(Game::IN_DUEL, false);
            $actor = $event->theah->getDuelRoundActor();
            $adversary = $event->theah->getDuelRoundOpponent();

            foreach ([$actor, $adversary] as $participant)
            {
                if ($participant === null)
                {
                    continue;
                }
                if ($inDuel && $participant->hasCondition(Game::HARPOON_CONDITION))
                {
                    throw new UserException(sprintf(
                        $event->theah->game->translate("%s is Harpooned and cannot move for the remainder of the duel."),
                        $participant->Name
                    ));
                }
                if ($participant->hasCondition(Game::SHACKLES_CONDITION))
                {
                    throw new UserException(sprintf(
                        $event->theah->game->translate("%s is Shackled and cannot move."),
                        $participant->Name
                    ));
                }
            }
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventManeuverCanceled handler not needed

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transitionEvent = EventFactory::createTransitionEvent($event->playerId, $owner->Id, "01133", $this->Id);
            $event->theah->queueEvent($transitionEvent);
        }
    }

    public function getArgsFromManeuver(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromManeuver($game, $state, $stateName);

        if ($state == States::DUEL_RESOLVE_MANEUVER_01133)
        {
            $actor = $game->theah->getDuelRoundActor();
            $args["locationIds"] = $game->theah->getAdjacentCityLocations($actor->Location, $includeHome = false);
        }

        return $args;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
        return $actor->hasTrait("Sorcerer", $this->getOwningCard($theah));
    }

    public function actFromManeuverWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromManeuverWithIds($game, $state, $stateName, $ids);

        if ($state == States::DUEL_RESOLVE_MANEUVER_01133)
        {
            $location = $ids[0];
            $actor = $game->theah->getDuelRoundActor();
            $locations = $game->theah->getAdjacentCityLocations($actor->Location, $includeHome = false);
            if (! in_array($location, $locations))
            {
                throw new \BgaUserException(sprintf($game->translate("Location %s is not adjacent to %s."), $location, $actor->Name));
            }

            $owner = $this->getOwningCard($game->theah);
            $adversaryId = $game->theah->getDuelOpponentId($actor->Id);
            $adversary = $game->theah->getCharacterById($adversaryId);

            $moveActor = EventFactory::createCardMovingEvent($owner->ControllerId, $actor->Id, $actor->Location, $location, $engage = false, $owner->Id, $this->Id);
            $moveAdversary = EventFactory::createCardMovingEvent($owner->ControllerId, $adversary->Id, $adversary->Location, $location, $engage = false, $owner->Id, $this->Id);

            // WHY eventCheck both before queueing either: if one participant cannot move
            // (Harpoon/Shackles), neither may move — otherwise the duel splits across locations.
            $game->theah->eventCheck($moveActor);
            $game->theah->eventCheck($moveAdversary);

            $game->notify->all("message", clienttranslate('${player_name} has chosen to move both participants to ${location_name}.'), [
                "i18n" => ["location_name"],
                "player_name" => $game->getPlayerNameById($actor->ControllerId),
                "location_name" => $location,
            ]);

            $sorceryStartEvent = EventFactory::createSorcererAbilityStartEvent($owner->ControllerId, $owner->Id, $this->Id, $actor->Id);
            $game->theah->queueEvent($sorceryStartEvent);

            $game->theah->queueEvent($moveActor);
            $game->theah->queueEvent($moveAdversary);

            $sorceryPlayedEvent = EventFactory::createSorcererAbilityPlayedEvent($owner->ControllerId, $owner->Id, $this->Id, $actor->Id);
            $game->theah->queueEvent($sorceryPlayedEvent);

            $game->gamestate->nextState();
        }
    }
}