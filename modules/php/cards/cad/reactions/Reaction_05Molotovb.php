<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Molotovb extends CardReaction
{
    private string $pressureLocation = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Succeed even if tied when you initiate a pressure at this location";
    }

    public function getReactionDescription(Theah $theah): string
    {
        $base = parent::getReactionDescription($theah);
        $location = $this->pressureLocation !== '' ? $this->pressureLocation : 'this location';
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return $base . sprintf('${you} may succeed even if tied for the pressure at %s: ', $location);
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, 'Succeed on Ties', 'use');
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

        // WHY: Covert Reaction — only at uncontrolled City locations (Seadog / Wardogb / FunkyCheese).
        if (! $event->theah->cardInCity($owner))
        {
            return;
        }

        $cityLocation = $event->theah->getCityLocation($owner->Location);
        if ($cityLocation === null || $cityLocation->isControlled())
        {
            return;
        }

        // WHY: "When you initiate a pressure at this location" — initiator + site gates.
        if ($event->playerId != $owner->ControllerId)
        {
            return;
        }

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
            if ($owner === null)
            {
                $game->gamestate->nextState('done');
                return;
            }

            // WHY: Covert still required at resolve — claim mid-reaction must not complete.
            if (! $game->theah->cardInCity($owner))
            {
                throw new UserException('Volya must be at an uncontrolled City location.');
            }
            $cityLocation = $game->theah->getCityLocation($owner->Location);
            if ($cityLocation === null || $cityLocation->isControlled())
            {
                throw new UserException('Volya must be at an uncontrolled City location.');
            }

            // WHY: Dedicated win-ties bit — do not reuse OREL_WIN_TIES (Orel is passive +
            // initiator-scoped on the same card as a +1 aura). Read later in pressureLocation().
            $game->setGlobalFlag(Game::PRESSURE_TYPE, Game::MOLOTOV_WIN_TIES_PRESSURE_TYPE);

            $game->notify->all('message', '${reaction_inject_code}: ${player_name} will succeed even if tied for the pressure at ${location}.', [
                'reaction_inject_code' => $owner->getInjectCode(),
                'player_name' => $game->getPlayerNameById($owner->ControllerId),
                'location' => $this->pressureLocation,
            ]);

            $this->setUsed($game->theah, true);
        }

        $this->pressureLocation = '';
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState('done');
    }
}
