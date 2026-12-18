<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateCombatCardStats;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;

class _01169 extends Risk
{
    private bool $EscapeDuel = false;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Not Today");
        $this->Image = "01169.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 169;
        
        $this->WealthCost = 0;
        $this->Riposte = 0;
        $this->DashedRiposte = true;
        $this->Parry = 5;
        $this->Thrust = 0;
        $this->DashedThrust = true;

        $this->Traits = [
            clienttranslate('Ad Hoc'),
        ];

        $this->Text = clienttranslate("<p><b>Forced:</b> When your round ends • Wound your participant and move them Home engaged.</p>");

        $this->resetCard();

        $this->EscapeDuel = false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventDuelCalculateCombatCardStats && $event->combatCardId == $this->Id)
        {
            $this->EscapeDuel = true;
            $this->IsUpdated = true;
        }

        if ($event instanceof EventDuelEndOfRound && $this->EscapeDuel)
        {
            $this->EscapeDuel = false;
            $this->IsUpdated = true;

            $game = $event->theah->game;
            $actor = $event->theah->getDuelRoundActor();

            if (! $game->characterIsInDiscardOrLocker($actor))
            {
                $cannotMove = $actor->hasCondition(Game::HARPOON_CONDITION) || $actor->hasCondition(Game::SHACKLES_CONDITION);

                if ($cannotMove)
                {
                    $game->notify->all("message", clienttranslate('${card_inject_code} activates: ${character_name} is wounded (cannot move Home).'), [
                        "card_inject_code" => $this->getInjectCode(),
                        "character_name" => $actor->Name,
                    ]);
                }
                else
                {
                    $game->notify->all("message", clienttranslate('${card_inject_code} activates: ${character_name} is wounded and is moved to Home.'), [
                        "card_inject_code" => $this->getInjectCode(),
                        "character_name" => $actor->Name,
                    ]);
                }
    
                // WHY: abilityId = card Id (Joern / Stranahan). Forced on the Risk class.
                $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                    $actor->Id,
                    $this->Id,
                    1,
                    $this->getInjectCode(),
                    (string) $this->Id
                );
                $event->theah->queueEvent($woundEvent);

                if (! $cannotMove)
                {
                    // WHY: LOW_PRIORITY so the MEDIUM wound → destroy chain drains first. Same-priority
                    // FIFO let CardMoving/CardMoved run before CharacterDestroyed; a lethal wound then
                    // briefly parked the corpse at Home, and Friends at Court (_01080) snapshot that.
                    $moveEvent = EventFactory::createCardMovingEvent($actor->ControllerId, $actor->Id, $actor->Location, Game::LOCATION_PLAYER_HOME, true, $this->Id);
                    $moveEvent->priority = Event::LOW_PRIORITY;
                    $event->theah->queueEvent($moveEvent);
                }
            }
        }

        // WHY: EventCardMoving.runEventHubAfterCards — cancel before hub queues CardMoved so a
        // destroyed participant is not dragged Home out of the locker/discard.
        if ($event instanceof EventCardMoving
            && ! $event->canceled
            && $event->sourceId == $this->Id)
        {
            $character = $event->theah->getCharacterById($event->cardId);
            if ($character instanceof Character
                && ($character->IsDying || $event->theah->game->characterIsInDiscardOrLocker($character)))
            {
                $event->canceled = true;
            }
        }
    }

    public function cancelEscape()
    {
        $this->EscapeDuel = false;
        $this->IsUpdated = true;
    }
}