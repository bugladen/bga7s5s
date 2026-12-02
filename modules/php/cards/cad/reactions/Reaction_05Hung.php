<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Hung extends CardReaction
{
    private string $location = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Count only characters equipped with Attire";
    }

    public function getReactionDescription(Theah $theah): string
    {
        $base = parent::getReactionDescription($theah);
        $location = $this->location !== '' ? $this->location : 'the pressured location';
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return $base . sprintf('${you} may count only characters equipped with Attire at %s: ', $location);
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, 'Count only Attire', 'use');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventPressureOccuring && $this->isAvailable())
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner == null)
            {
                return;
            }

            // WHY: "your performer's location" = pressure where you have a Merchant performer.
            // Not "you must be the pressuring player" — Meeting of the Minds / Loyal same shape.
            if ($this->countMerchantsAtLocation($event->theah, $owner->ControllerId, $event->location) < 1)
            {
                return;
            }

            $this->location = $event->location;
            $owner->IsUpdated = true;

            $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $event->theah->queueEvent($transition);
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);

        if ($reactionId === 'use' && $this->location !== '')
        {
            // WHY: Flag is read in pressureLocation() after reactions resolve (Claude / Meritee filter shape).
            $game->setGlobalFlag(Game::PRESSURE_TYPE, Game::MEASURE_OF_A_MAN_PRESSURE_TYPE);

            $game->notify->all("message", '${reaction_inject_code}: ${player_name} used Reaction to count only characters equipped with Attire for this Pressure at ${location}.', [
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "location" => $this->location,
            ]);

            $this->setUsed($game->theah, true);
        }

        $this->location = '';
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState("done");
    }

    private function countMerchantsAtLocation(Theah $theah, int $playerId, string $location): int
    {
        $count = 0;
        foreach ($theah->getCharactersAtLocation($location) as $character)
        {
            if ($character->ControllerId == $playerId && $character->hasTrait("Merchant"))
            {
                $count++;
            }
        }

        return $count;
    }
}
