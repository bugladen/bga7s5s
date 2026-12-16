<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_03060 extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Heal Two Wounds from Your Participant");
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "control a Sorcerer at this location" is an activation cost — Vissenta can waive.
        // Participant wounds are not a cost — resolve skips heal when actor has none.
        $actor = $game->theah->getDuelRoundActor();
        if ($actor === null)
        {
            return false;
        }

        // WHY: pass the owning card as queryCard so "counts as a ..." characters (Patricia) qualify.
        $owner = $this->getOwningCard($game->theah);
        $characters = $game->theah->getCharactersAtLocation($actor->Location);
        foreach ($characters as $character)
        {
            if ($character->ControllerId != $playerId)
            {
                continue;
            }
            if ($character->hasTrait("Sorcerer", $owner))
            {
                return true;
            }
        }

        return false;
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

        if ($theah->getDuelRoundActor() === null)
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
            $actor = $event->theah->getDuelRoundActor();

            if ($actor === null || $actor->Wounds <= 0)
            {
                return;
            }

            $healEvent = EventFactory::createCharacterBeingHealedEvent(
                $actor->Id,
                $owner->Id,
                2,
                $owner->getInjectCode(),
                $this->Id
            );
            $event->theah->queueEvent($healEvent);
        }
    }
}
