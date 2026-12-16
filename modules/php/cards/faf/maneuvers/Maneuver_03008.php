<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateManeuverValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_03008 extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("+1 Riposte, Draw Card");
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "more Influence" is an activation cost — Vissenta can waive.
        $actor = $game->theah->getDuelRoundActor();
        $adversary = $game->theah->getDuelRoundOpponent();
        if ($actor === null || $adversary === null)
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

        // Gambling Maneuver: actor must have gambled for their combat card this round.
        if (! $theah->game->globals->get(Game::DUEL_GAMBLED, false))
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        $adversary = $theah->getDuelRoundOpponent();
        if ($actor === null || $adversary === null)
        {
            return false;
        }

        return $this->activationCostsMetOrWaivable($theah, $playerId);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventManeuverCanceled handler not needed

        if ($event instanceof EventDuelCalculateManeuverValues && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $event->riposte += 1;
            $event->explanations[] = sprintf($event->theah->game->translate("%s adds 1 Riposte."), $owner->getInjectCode());
        }

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $drawEvent = EventFactory::createCardDrawnEvent($event->playerId, sprintf($event->theah->game->translate("%s Maneuver effect"), $owner->getInjectCode()));
            $event->theah->queueEvent($drawEvent);
        }
    }
}
