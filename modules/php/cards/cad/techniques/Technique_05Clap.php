<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_05Clap extends Technique
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Wound the equipped character • Wound the adversary";
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        // WHY: Covert Technique that wounds the adversary needs a duel-round opponent
        // (Pocketknife / Pattern E). Challenge Accept path is out of scope.
        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        $attachment = $this->getOwningAttachment($theah);
        if ($attachment === null || ! $attachment->isAttached())
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($owner === null || $actor === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

        // WHY: Covert — only at uncontrolled City locations (Corncob / Pocketknife).
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $cityLocation = $theah->getCityLocation($owner->Location);
        if ($cityLocation === null || $cityLocation->isControlled())
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            $attachment = $this->getOwningAttachment($event->theah);
            $owner = $this->getOwningCharacter($event->theah);
            if ($attachment === null || $owner === null || ! $attachment->isAttached())
            {
                return;
            }

            // WHY: Cost left of • — wound equipped character first (Daniella 03013).
            // sourceId = attachment (attachment-hosted technique).
            $selfWound = EventFactory::createCharacterBeingWoundedEvent(
                $owner->Id,
                $attachment->Id,
                1,
                $attachment->getInjectCode(),
                $this->Id
            );
            $event->theah->queueEvent($selfWound);

            // WHY: Effect right of • — skip if adversary is gone (L→R if possible).
            $adversary = $event->theah->getDuelRoundOpponent();
            if ($adversary === null)
            {
                return;
            }

            $adversaryWound = EventFactory::createCharacterBeingWoundedEvent(
                $adversary->Id,
                $attachment->Id,
                1,
                $attachment->getInjectCode(),
                $this->Id
            );
            $event->theah->queueEvent($adversaryWound);
        }
    }
}
