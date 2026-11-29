<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRangedAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_02054 extends Technique implements IRangedAbility
{
    public bool $AdversarySufferedWound = false;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Adversary may suffer a wound. If not, +1 Parry");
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

        // WHY: Card targets "your adversary" for the wound choice. Absent-Adversary
        // (rulebook) — participants must share a location to affect each other; hide
        // the technique when the adversary has fled rather than offer a no-op wound.
        $owner = $this->getOwningCharacter($theah);
        $adversary = $theah->getDuelRoundOpponent();
        if ($owner === null || $adversary === null)
        {
            return false;
        }

        return $owner->Location === $adversary->Location;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            $owner->IsUpdated = true;

            $adversary = $event->theah->getCharacterById($event->adversaryId);
            $transition = EventFactory::createTechniqueTransitionEvent($adversary->ControllerId, $owner->Id, "02054", $this->Id);
            $event->theah->queueEvent($transition);
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            if (! $this->AdversarySufferedWound)
            {
                $owner = $this->getOwningCard($event->theah);
                $event->parry += 1;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds +1 Parry because the adversary did not suffer a wound."), $owner->getInjectCode(), $this->Name);
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventDuelNewRound || $event instanceof EventDuelEnd)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            if ($owner)
            {
                $owner->IsUpdated = true;
            }
        }
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_02054)
        {
            $owner = $this->getOwningCard($game->theah);
            // WHY: getDuelOpponentId expects a duel participant character id
            // (challenger_id/defender_id), not a player ControllerId. Passing
            // ControllerId never matches, so it always returns challenger_id —
            // often wounding the wrong character (same bug as Maneuver_01110).
            $actor = $game->theah->getDuelRoundActor();
            $adversaryId = $game->theah->getDuelOpponentId($actor->Id);
            $adversary = $game->theah->getCharacterById($adversaryId);

            if ($id == 1)
            {
                $this->AdversarySufferedWound = true;
                $owner->IsUpdated = true;
                // WHY: nextState → stRunEvents rebuilds the city from DB before
                // runEvents. IsUpdated is only flushed at the end of each event,
                // so without an immediate write AdversarySufferedWound is lost
                // and +1 Parry still applies after they chose the wound.
                $game->updateCardObjectInDb($owner);

                $woundEvent = EventFactory::createCharacterBeingWoundedEvent($adversaryId, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
                $game->theah->queueEvent($woundEvent);

                $game->notify->all("message", clienttranslate('${player_name} has chosen to suffer a wound.'), [
                    "player_name" => $game->getPlayerNameById($adversary->ControllerId),
                ]);
            }

            if ($id == 2)
            {
                $game->notify->all("message", clienttranslate('${player_name} has declined to suffer a wound. +1 Parry.'), [
                    "player_name" => $game->getPlayerNameById($adversary->ControllerId),
                ]);
            }

            $performer = $this->getOwningCharacter($game->theah);
            $rangedAbilityPlayedEvent = EventFactory::createRangedAbilityPlayedEvent($owner->ControllerId, $owner->Id, $this->Id, $performer->Id, $adversaryId, $adversary->Location);
            $game->theah->queueEvent($rangedAbilityPlayedEvent);
        }

        $game->gamestate->nextState();
    }
}
