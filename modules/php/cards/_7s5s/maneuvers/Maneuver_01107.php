<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_01107 extends Maneuver
{
    private bool $WillDieFromWound;
    private bool $AdversaryId;
    private string $AdversaryLocation;
    
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Wound Adversary");
        $this->WillDieFromWound = false;
        $this->AdversaryId = 0;
        $this->AdversaryLocation = "";
    }

    public function meetsActivationCosts(Game $game, int $playerId): bool
    {
        // WHY: Left-of-• "wounded during this duel" is an activation cost — Vissenta can waive.
        $actor = $game->theah->getDuelRoundActor();
        if ($actor === null)
        {
            return false;
        }

        return $game->theah->duelParticipantWoundsTaken($actor->Id) > 0;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        $adversaryId = $theah->getDuelOpponentId($actor->Id);
        $adversary = $theah->getCharacterById($adversaryId);
        // WHY: Effect wounds the adversary — not a cost; hide when already destroyed.
        if ($theah->game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        return $this->activationCostsMetOrWaivable($theah, $playerId);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $actor = $event->theah->getDuelRoundActor();
            $adversaryId = $event->theah->getDuelOpponentId($actor->Id);
            $adversary = $event->theah->getCharacterById($adversaryId);

            $owner = $this->getOwningCard($event->theah);
            $this->WillDieFromWound = ($adversary->ModifiedResolve - $adversary->Wounds == 1);
            $this->AdversaryId = $adversaryId;
            $this->AdversaryLocation = $adversary->Location;
            $owner->IsUpdated = true;

            $woundEvent = EventFactory::createCharacterBeingWoundedEvent($adversary->Id, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
            $event->theah->queueEvent($woundEvent);
        }

        if ($event instanceof EventCharacterDestroyed && $this->WillDieFromWound && $this->AdversaryId == $event->characterId)
        {
            $actor = $event->theah->getDuelRoundActor();

            if ($event->theah->canLocationBeClaimedBy($actor->ControllerId, $this->AdversaryLocation))
            {
                $claimEvent = EventFactory::createLocationClaimedEvent($actor->ControllerId, $actor->Id, $this->AdversaryLocation);
                $event->theah->queueEvent($claimEvent);
            }
            else
            {
                $event->theah->game->notify->all("message", clienttranslate('${location} cannot be claimed.'), [
                    'i18n' => ['location'],
                    'location' => $this->AdversaryLocation,
                ]);
            }
        }

        if ($event instanceof EventManeuverCanceled && $event->maneuverId == $this->Id)
        {
            $this->WillDieFromWound = false;
            $this->AdversaryId = 0;
            $this->AdversaryLocation = "";
            $owner = $this->getOwningCard($event->theah);
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventDuelEndOfRound && $this->WillDieFromWound)
        {
            $owner = $this->getOwningCard($event->theah);
            $this->WillDieFromWound = false;
            $this->AdversaryId = 0;
            $this->AdversaryLocation = "";
            $owner->IsUpdated = true;
        }
    }
}