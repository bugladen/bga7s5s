<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Steward extends CardReaction
{
    private string $pressureLocation = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Add +1 to your pressure total at this location";
    }

    public function getReactionDescription(Theah $theah): string
    {
        $base = parent::getReactionDescription($theah);
        $location = $this->pressureLocation !== '' ? $this->pressureLocation : 'this location';
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return $base . sprintf('${you} may add +1 to your total for the pressure at %s: ', $location);
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, 'Add +1', 'use');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (! ($event instanceof EventPressureOccuring) || ! $this->isAvailable())
        {
            return;
        }

        $owner = $this->getOwningCharacter($event->theah);
        if ($owner === null || ! $owner->isControlled())
        {
            return;
        }

        if ($event->theah->game->characterIsInDiscardOrLocker($owner))
        {
            return;
        }

        // WHY: "at this location" — pressure site must match Steward. Plain Reaction
        // (not City) so Home is legal if a pressure somehow fires there.
        if ($event->location !== $owner->Location)
        {
            return;
        }

        $this->pressureLocation = $event->location;
        $owner->IsUpdated = true;

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        $event->theah->queueEvent($transition);
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);

        if ($reactionId === 'use' && $this->pressureLocation !== '')
        {
            // WHY: Loyal / Wardog — flag read later in pressureLocation() after reactions resolve.
            $game->setGlobalFlag(Game::PRESSURE_TYPE, Game::STEWARD_PRESSURE_TYPE);
            $game->globals->set(Game::STEWARD_PLAYER_ID, $owner->ControllerId);

            $game->notify->all("message", '${reaction_inject_code}: ${player_name} adds +1 to their total for the pressure at ${location}.', [
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "location" => $this->pressureLocation,
            ]);

            $this->setUsed($game->theah, true);
        }

        $this->pressureLocation = '';
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState("done");
    }
}
