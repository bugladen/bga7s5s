<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_01033 extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Move Adversary Home");
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "more Influence" is an activation cost — Vissenta can waive.
        $actor = $game->theah->getDuelRoundActor();
        if ($actor === null)
        {
            return false;
        }

        $adversary = $game->theah->getCharacterById($game->theah->getDuelOpponentId($actor->Id));
        if ($adversary === null || $game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        return $actor->ModifiedInfluence > $adversary->ModifiedInfluence;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        $adversaryId = $theah->getDuelOpponentId($actor->Id);
        $adversary = $theah->getCharacterById($adversaryId);

        // WHY: Effect moves the adversary — not a cost; hide when already destroyed.
        if ($theah->game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        return $this->activationCostsMetOrWaivable($theah, $playerId);
    }

    // WHY: Same shape as Maneuver_01164 — keep the maneuver button visible when the
    // adversary is Harpooned so the player can attempt it and see why it failed.
    // Checks the adversary (this maneuver moves them home), not the actor.
    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventManeuverActivated && $event->maneuverId == $this->Id)
        {
            $adversary = $event->theah->getDuelRoundOpponent();
            if ($adversary !== null
                && $event->theah->game->globals->get(Game::IN_DUEL, false)
                && $adversary->hasCondition(Game::HARPOON_CONDITION))
            {
                throw new UserException(sprintf($event->theah->game->translate("%s is Harpooned and cannot move for the remainder of the duel."), $adversary->Name));
            }

            // WHY: Same activate-time shape as Harpoon — this maneuver moves the adversary
            // Home, which Lodestone (_03065) blocks. Fail at activate so the player sees
            // why instead of a silently-dropped queued move.
            if ($adversary !== null
                && $adversary->hasCondition(Game::LODESTONE_CONDITION))
            {
                throw new UserException(sprintf($event->theah->game->translate("Lodestone prevents opponents from moving %s Home."), $adversary->Name));
            }

            if ($adversary !== null
                && $adversary->hasCondition(Game::SHACKLES_CONDITION))
            {
                throw new UserException(sprintf($event->theah->game->translate("%s is Shackled and cannot move."), $adversary->Name));
            }
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $actor = $event->theah->getDuelRoundActor();
            $adversaryId = $event->theah->getDuelOpponentId($actor->Id);
            $adversary = $event->theah->getCharacterById($adversaryId);

            $owner = $this->getOwningCard($event->theah);
            $moveEvent = EventFactory::createCardMovingEvent($adversary->ControllerId, $adversary->Id, $adversary->Location, Game::LOCATION_PLAYER_HOME, false, $owner->Id, $this->Id);
            $event->theah->queueEvent($moveEvent);
        }

        // EventManeuverCanceled handler not needed
    }
}
