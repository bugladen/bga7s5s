<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Molotova extends CardReaction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "En garde Volya after you lose control of a location";
    }

    public function getReactionDescription(Theah $theah): string
    {
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return parent::getReactionDescription($theah) . '${you} may En garde Volya: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, 'En Garde', 'enGarde');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (! $this->isAvailable())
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

        // WHY: City Reaction — Volya must be in the City.
        if (! $event->theah->cardInCity($owner))
        {
            return;
        }

        // WHY: En Garde is a no-op when already ready — skip Pass-only prompt.
        if (! $owner->Engaged)
        {
            return;
        }

        $lostControl = false;

        // WHY: previousControllerId is stamped in EventHub before Controller is cleared /
        // overwritten (hub-before-cards). playerId on Uncontrolled is the causer and is
        // NOT always the loser (Glass passes the pressuring player).
        if ($event instanceof EventLocationBecomesUncontrolled
            && $event->previousControllerId == $owner->ControllerId)
        {
            $lostControl = true;
        }

        if ($event instanceof EventLocationClaimed
            && $event->previousControllerId == $owner->ControllerId
            && $event->playerId != $owner->ControllerId)
        {
            $lostControl = true;
        }

        if (! $lostControl)
        {
            return;
        }

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        $event->theah->queueEvent($transition);
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId == 'enGarde')
        {
            $owner = $this->getOwningCharacter($game->theah);
            if ($owner === null)
            {
                $game->gamestate->nextState('done');
                return;
            }

            // WHY createCardEngardedEvent (not Engaged): Engarde sets Engaged=false
            // (Yevgeni Reaction_01116a / Stash). EventCardEngaged engages.
            $engardeEvent = EventFactory::createCardEngardedEvent(
                $owner->ControllerId,
                $owner->Id,
                $owner->Id,
                $this->Id
            );
            $game->theah->queueEvent($engardeEvent);

            $game->notify->all('message', '${reaction_inject_code}: ${player_name} En gardes Volya after losing control of a location.', [
                'reaction_inject_code' => $owner->getInjectCode(),
                'player_name' => $game->getPlayerNameById($owner->ControllerId),
            ]);

            $this->setUsed($game->theah, true);
        }

        $game->gamestate->nextState('done');
    }
}
