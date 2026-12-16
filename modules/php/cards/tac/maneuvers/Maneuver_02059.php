<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateManeuverValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_02059 extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("3+ Finesse: +1 Riposte");
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "3+ Finesse" is an activation cost (rulebook), not a trait gate.
        // Lives here so Vissenta / IManeuverActivationCostWaiver can waive it.
        $actor = $game->theah->getDuelRoundActor();
        if ($actor === null)
        {
            return false;
        }

        return $actor->ModifiedFinesse >= 3;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $inDuel = $theah->game->globals->get(Game::IN_DUEL, false);
        if (! $inDuel)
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
            $event->explanations[] = sprintf($event->theah->game->translate("%s: Maneuver [%s] adds +1 Riposte."), $owner->getInjectCode(), $this->Name);
        }
    }
}
