<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasManeuvers;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_02043a extends Technique
{
    public bool $maneuverPerformed = false;
    public string $lastManeuverId = '';
    public bool $pendingLockerSend = false;
    public string $lockerCombatCardId = '';
    public string $clonedManeuverId = '';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Copy Maneuver effects, send combat card to The Locker");
        $this->ResetOnDuelEnd = false;
        $this->ResetOnDayEnd = true;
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

        if (! $this->maneuverPerformed)
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        if ($actor === null)
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null || $actor->Id != $owner->Id)
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveManeuver)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner === null)
            {
                return;
            }

            $actor = $event->theah->getDuelRoundActor();
            if ($actor !== null && $actor->Id == $owner->Id)
            {
                $this->maneuverPerformed = true;
                $this->lastManeuverId = $event->maneuverId;
                $owner->IsUpdated = true;
            }
        }

        // WHY: Duel-only Resolve — copies a combat card's maneuver effects, which needs a duel round.
        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id && $event->inDuel)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner === null)
            {
                return;
            }

            $game = $event->theah->game;
            $owner->IsUpdated = true;

            // WHY: Create a temporary clone of the maneuver on this character rather
            // than re-firing EventResolveManeuver on the original. The clone gets its
            // own unique ID (via setOwnerId) so the original isn't re-activated. The
            // clone's resolve event activates its internal state (e.g. IsActive for
            // Maneuver_02039), and because it's registered on this character via
            // addManeuver, it receives EventDuelEndOfRound through normal Card dispatch
            // and fires its delayed effect independently of the original.
            //
            // WHY NOT also mirror R/P/T through EventDuelCalculateTechniqueValues:
            // The clone's EventDuelCalculateManeuverValues is the sole combat-value
            // path for the copy. Dual-pathing (technique channel + clone calc) made
            // the Technique column show a confusing duplicate thrust while the last
            // maneuver recalc (pre-accumulation fix) wiped ending threat back to a
            // single application. Delayed/non-RPT effects still come from the clone.
            $combatCards = $event->theah->getCombatCardsForCurrentRound();
            $originalManeuver = null;
            foreach ($combatCards as $combatCard)
            {
                if ($combatCard->ControllerId == $owner->ControllerId)
                {
                    // WHY: Defer the locker send until EventDuelEndOfRound so that
                    // maneuvers with delayed effects (e.g. Maneuver_02039) can still
                    // fire their end-of-round handlers while the card is in the line.
                    $this->pendingLockerSend = true;
                    $this->lockerCombatCardId = $combatCard->Id;

                    if ($combatCard instanceof IHasManeuvers)
                    {
                        $originalManeuver = $combatCard->getManeuverById($this->lastManeuverId);
                    }
                    break;
                }
            }

            if ($originalManeuver !== null && $owner instanceof IHasManeuvers)
            {
                $clonedManeuver = new (get_class($originalManeuver))();
                $clonedManeuver->setOwnerId($owner->Id);
                $owner->addManeuver($clonedManeuver, $game, false);
                $this->clonedManeuverId = $clonedManeuver->Id;

                $adversaryId = $event->theah->getDuelOpponentId($owner->Id);

                // WHY: Some maneuvers (e.g. Maneuver_01135) trigger their state
                // transition from EventManeuverActivated, not EventResolveManeuver.
                // Queue Activated first so the clone's transition handler fires and
                // the player can interact with the copied maneuver's choice state.
                $activateEvent = EventFactory::createManeuverActivatedEvent($owner->ControllerId, $owner->Id, $clonedManeuver->Id);
                $event->theah->eventCheck($activateEvent);
                $event->theah->queueEvent($activateEvent);

                $resolveEvent = EventFactory::createResolveManeuverEvent($owner->ControllerId, $adversaryId, $clonedManeuver->Id);
                $event->theah->eventCheck($resolveEvent);
                $event->theah->queueEvent($resolveEvent);

                $calcEvent = EventFactory::createDuelCalculateManeuverValuesEvent($owner->Id, $adversaryId, $clonedManeuver->Id);
                $event->theah->eventCheck($calcEvent);
                $event->theah->queueEvent($calcEvent);
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->pendingLockerSend = false;
            $this->lockerCombatCardId = '';
            $this->removeClonedManeuver($event->theah);
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }

        if ($event instanceof EventDuelEndOfRound && $this->pendingLockerSend)
        {
            $this->pendingLockerSend = false;
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner !== null)
            {
                $lockerEvent = EventFactory::createCardSentToLockerEvent($owner->ControllerId, $this->lockerCombatCardId);
                $event->theah->queueEvent($lockerEvent);
            }
        }

        if ($event instanceof EventDuelEnd && $this->pendingLockerSend)
        {
            $this->pendingLockerSend = false;
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner !== null)
            {
                $lockerEvent = EventFactory::createCardSentToLockerEvent($owner->ControllerId, $this->lockerCombatCardId);
                $event->theah->queueEvent($lockerEvent);
            }
        }

        if ($event instanceof EventDuelNewRound || $event instanceof EventDuelEnd)
        {
            $this->removeClonedManeuver($event->theah);
            $this->maneuverPerformed = false;
            $this->lastManeuverId = '';
            $this->pendingLockerSend = false;
            $this->lockerCombatCardId = '';

            $owner = $this->getOwningCharacter($event->theah);
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }
    }

    private function removeClonedManeuver(Theah $theah): void
    {
        if ($this->clonedManeuverId === '')
        {
            return;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner !== null && $owner instanceof IHasManeuvers)
        {
            $maneuver = $owner->getManeuverById($this->clonedManeuverId);
            if ($maneuver !== null)
            {
                $owner->removeManeuver($maneuver, $theah->game, false);
            }
        }
        $this->clonedManeuverId = '';
    }
}
