<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_01036 extends Technique
{
    private bool $MoveDaniela;
    private string $MoveLocation;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Move to Adjacent Location");
        $this->ResetOnDuelEnd = false;
        $this->ResetOnDayEnd = true;

        $this->MoveDaniela = false;
        $this->MoveLocation = "";
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
            return false;

        $inDuel = $theah->game->globals->get(Game::IN_DUEL, false);
        return $inDuel;
    }

    // WHY: Same shape as Technique_01063Swap — keep the technique button visible when
    // Harpooned so the player can attempt it and see why it failed. Move is deferred to
    // EndOfRound; without this check they could lock in a location and only fail later.
    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventTechniqueActivated && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner !== null
                && $event->theah->game->globals->get(Game::IN_DUEL, false)
                && $owner->hasCondition(Game::HARPOON_CONDITION))
            {
                throw new UserException(sprintf($event->theah->game->translate("%s is Harpooned and cannot move for the remainder of the duel."), $owner->Name));
            }

            if ($owner !== null
                && $owner->hasCondition(Game::SHACKLES_CONDITION))
            {
                throw new UserException(sprintf($event->theah->game->translate("%s is Shackled and cannot move."), $owner->Name));
            }
        }
    }

    public function handleEvent(Event $event)
    { 
        parent::handleEvent($event); 

        // WHY: Duel-only Resolve. "01036" is only registered on the duel hub, so a Dame of Swords
        // copy on a Challenge (inDuel=false) must not queue it. Challenge copy is a known no-op.
        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id && $event->inDuel)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transitionEvent = EventFactory::createTransitionEvent($event->playerId, $owner->Id, "01036", $this->Id);
            $event->theah->queueEvent($transitionEvent);
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->MoveDaniela = false;
            $this->MoveLocation = "";
            $owner = $this->getOwningCharacter($event->theah);
            $owner->IsUpdated = true;
        }

        // WHY: Move on EventDuelEndOfRound AFTER stDuelEndOfRound commits adversary
        // pool threat (location check while still co-located). Fleeing must not wipe
        // leftover adversary threat — see stDuelEndOfRound ordering.
        if ($event instanceof EventDuelEndOfRound && $this->MoveDaniela)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $event->theah->game->notify->all("message", clienttranslate('${technique_inject_code}: ${player_name} triggers Technique and moves to ${location}.'), [
                "i18n" => ["location"],
                "technique_inject_code" => $owner->getInjectCode(),
                "player_name" => $event->theah->game->getPlayerNameById($owner->ControllerId),
                "location" => $this->MoveLocation,
            ]);

            $daniella = $this->getOwningCharacter($event->theah);
            $moveEvent = EventFactory::createCardMovingEvent($daniella->ControllerId, $daniella->Id, $daniella->Location, $this->MoveLocation, $engage = false, $daniella->Id, $this->Id);
            $event->theah->queueEvent($moveEvent);

            $this->MoveDaniela = false;
            $this->MoveLocation = "";
            $daniella->IsUpdated = true;
        }

        if ($event instanceof EventDuelEnd && $this->MoveDaniela)
        {
            $this->MoveDaniela = false;
            $this->MoveLocation = "";
            $daniella = $this->getOwningCharacter($event->theah);
            $daniella->IsUpdated = true;
        }
    }

    public function getArgsFromTechnique(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromTechnique($game, $state, $stateName);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_01036)
        {
            $daniella = $this->getOwningCharacter($game->theah);
            $args["locationIds"] = $game->theah->getAdjacentCityLocations($daniella->Location, $includeHome = false);
   
        }

        return $args;
    }

    public function actFromTechniqueWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromTechniqueWithIds($game, $state, $stateName, $ids);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_01036)
        {
            $location = $ids[0];
            $daniella = $this->getOwningCharacter($game->theah);
    
            $locations = $game->theah->getAdjacentCityLocations($daniella->Location, $includeHome = false);
            if (! in_array($location, $locations))
            {
                throw new \BgaUserException(sprintf($game->translate('Location is not adjacent to %s.'), $daniella->Name));
            }
    
            $this->MoveDaniela = true;
            $this->MoveLocation = $location;
            $game->updateCardObjectInDb($daniella);

            $game->gamestate->nextState();
        }
    }
}