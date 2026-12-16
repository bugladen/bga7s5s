<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_05Glass51 extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Wound the Adversary if they have equal or more Renown";
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "adversary has equal or more Renown" is an activation cost — Vissenta can waive.
        $adversary = $game->theah->getDuelRoundOpponent();
        if ($adversary === null || $game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        // WHY: Renown is a player resource (rulebook) — compare controllers via getPlayerReknown.
        // "Equal or more" → >= (not Influence `>` on participants like Maneuver_05Glass).
        $adversaryRenown = $game->getPlayerReknown($adversary->ControllerId);
        $myRenown = $game->getPlayerReknown($playerId);
        return $adversaryRenown >= $myRenown;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $adversary = $theah->getDuelRoundOpponent();
        if ($adversary === null)
        {
            return false;
        }

        // WHY: Wound is the only payoff — hide when adversary already destroyed.
        if ($theah->game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        return $this->activationCostsMetOrWaivable($theah, $playerId);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventManeuverCanceled handler not needed

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $adversary = $event->theah->getDuelRoundOpponent();

            $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                $adversary->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $event->theah->eventCheck($woundEvent);
            $event->theah->queueEvent($woundEvent);
        }
    }
}
