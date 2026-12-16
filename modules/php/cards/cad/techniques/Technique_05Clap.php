<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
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

        $attachment = $this->getOwningAttachment($theah);
        if ($attachment === null || ! $attachment->isAttached())
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        // WHY: Group 2 — "adversary" in effect only (right of •). Soft-gate actor==owner
        // when IN_DUEL (04017 shape); outside duel (challenge TechniqueAvailable), performer
        // is already the host via getAvailableCharacterTechniques.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $actor->Id !== $owner->Id)
            {
                return false;
            }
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

            // WHY: Cost left of • — wound equipped character always, even on challenge
            // Resolve before Accept (cost must be paid; GaryFlipped destroy-cost shape).
            $selfWound = EventFactory::createCharacterBeingWoundedEvent(
                $owner->Id,
                $attachment->Id,
                1,
                $attachment->getInjectCode(),
                $this->Id
            );
            $event->theah->queueEvent($selfWound);

            // WHY: Effect right of • — adversary wound in duel fires immediately.
            // Challenge path defers to EventGenerateChallengeThreat (Accept-gated below).
            if ($event->inDuel)
            {
                $adversary = $event->theah->getDuelRoundOpponent();
                if ($adversary !== null)
                {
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

        // WHY: Challenge adversary wound — Accept-gated so Refuse does not wound the
        // adversary (cost self-wound already paid on Resolve above). Gate on
        // CHALLENGE_ACCEPTED (Intervene sets this without EventChallengeAccepted).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview
                && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $attachment = $this->getOwningAttachment($event->theah);
                if ($attachment !== null)
                {
                    $adversaryId = $event->adversaryId;
                    if (! $adversaryId)
                    {
                        $adversaryId = (int) $event->theah->game->globals->get(Game::CHOSEN_TARGET, 0);
                    }

                    if ($adversaryId)
                    {
                        $adversaryWound = EventFactory::createCharacterBeingWoundedEvent(
                            $adversaryId,
                            $attachment->Id,
                            1,
                            $attachment->getInjectCode(),
                            $this->Id
                        );
                        $event->theah->queueEvent($adversaryWound);
                    }
                }
            }
        }
    }
}
