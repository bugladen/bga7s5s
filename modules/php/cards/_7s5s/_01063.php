<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01063;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01063Swap;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _01063 extends Character
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Bastien Girard");
        $this->Image = "01063.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 63;

        $this->initializeFaction("Montaigne");
        $this->Title = clienttranslate("Worldly Wit");
        $this->Resolve = 3;
        $this->Combat = 2;
        $this->Finesse = 4;
        $this->Influence = 1;

        $this->Traits = [
            clienttranslate("Duelist"),
            clienttranslate("Musketeer"),
            clienttranslate("Montaigne"),
        ];

        $this->Text = clienttranslate("<p>Your characters at Bastien's location gain \"<b>Technique:</b> Swap this character with a Musketeer at this location.\"</p><p><b>Technique:</b> When your round ends, if Bastien was not wounded during it, wound the adversary. (Issuing a challenge is not a round of a duel.)</p>");

        $this->resetCard();

        $this->Techniques = [
            new Technique_01063Swap(),
            new Technique_01063(),
        ];

    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // WHY: Leave-play clear must run even if blanked (destroy/locker while Silence still on).
        if ($event instanceof EventCharacterDestroyed && $event->characterId == $this->Id)
        {
            $this->clearGrantedSwapTechniques($event->theah);
            return;
        }

        if ($event instanceof EventCardSentToLocker && $event->cardId == $this->Id)
        {
            $this->clearGrantedSwapTechniques($event->theah);
            return;
        }

        if ($this->abilitiesAreBlanked())
        {
            return;
        }

        if ($event instanceof EventCharacterRecruited)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character->Id != $this->Id &&
                $character->ControllerId == $this->ControllerId &&
                $character->Location == $this->Location &&
                $character->Location != Game::LOCATION_PLAYER_HOME)
            {
                $this->addSwapTechnique($character, $event->theah->game);
            }
        }

        // WHY: Muster does not emit EventCardMoved. Hub updates Location before cards
        // handle EventCharacterMustered, so $this->Location / $event->location are
        // authoritative here. Without this, mustering Bastien onto an occupied city
        // location (e.g. Action_01072 with Odette already there) never grants the
        // swap aura — EventCardMoved's "Bastien arrived" branch never runs.
        if ($event instanceof EventCharacterMustered)
        {
            if ($event->characterId == $this->Id)
            {
                if ($event->location != Game::LOCATION_PLAYER_HOME)
                {
                    $characters = $event->theah->getCharactersAtLocation($event->location);
                    $characters = array_filter($characters, fn($character) =>
                        $character->Id != $this->Id &&
                        $character->ControllerId == $this->ControllerId);

                    foreach ($characters as $character)
                    {
                        $this->addSwapTechnique($character, $event->theah->game);
                    }
                }
            }
            else if ($event->location == $this->Location &&
                $event->location != Game::LOCATION_PLAYER_HOME)
            {
                $character = $event->theah->getCharacterById($event->characterId);
                if ($character->ControllerId == $this->ControllerId)
                {
                    $this->addSwapTechnique($character, $event->theah->game);
                }
            }
        }

        // WHY: Destroyed / CardSentToLocker leave-play clear moved to top of handleEvent
        // (blanked-destroy ordering). Skip self when stripping — Bastien mounts Swap natively.

        if ($event instanceof EventCardMoved)
        {
            //Handle the case where Bastien is moved to a new location.
            if ($event->cardId == $this->Id)
            {
                //Remove the technique from any characters in the old location.
                if ($event->fromLocation != Game::LOCATION_PLAYER_HOME)
                {
                    $characters = $event->theah->getCharactersAtLocation($event->fromLocation);
                    $characters = array_filter($characters, fn($character) => 
                        $character->Id != $this->Id && 
                        $character->ControllerId == $this->ControllerId);

                    foreach ($characters as $character)
                    {
                        $this->removeSwapTechnique($character, $event->theah->game);
                    }
                }

                //Add the technique to any characters in the new location.
                if ($event->toLocation != Game::LOCATION_PLAYER_HOME)
                {
                    $characters = $event->theah->getCharactersAtLocation($event->toLocation);
                    $characters = array_filter($characters, fn($character) => 
                        $character->Id != $this->Id && 
                        $character->ControllerId == $this->ControllerId);
                    foreach ($characters as $character)
                    {
                        $this->addSwapTechnique($character, $event->theah->game);
                    }
                }
            }
            //Handle the case where character is moved to Bastien's location.
            // WHY: EventCardMoved fires for every card (city events, attachments, etc.).
            // getCardById + ControllerId-only gate TypeErrors on Character-typed helpers
            // when Early Morning Arrangements (_03cd20) leaves a city location for Home.
            else if ($event->toLocation == $this->Location && $event->toLocation != Game::LOCATION_PLAYER_HOME)
            {
                $character = $event->theah->getCharacterById($event->cardId);
                if ($character && $character->ControllerId == $this->ControllerId)
                {
                    $this->addSwapTechnique($character, $event->theah->game);
                }
            }
            //Handle the case where character is moved from Bastien's location.
            else if ($event->fromLocation == $this->Location && $event->fromLocation != Game::LOCATION_PLAYER_HOME)
            {
                $character = $event->theah->getCharacterById($event->cardId);
                if ($character && $character->ControllerId == $this->ControllerId)
                {
                    $this->removeSwapTechnique($character, $event->theah->game);
                }
            }
        }
    }

    private function addSwapTechnique(Character $character, Game $game): void
    {
        if (!($character instanceof IHasTechniques)) return;

        $game->notify->all('message', clienttranslate('${owner_inject_code} grants a technique to ${character_inject_code}.'), [
            'owner_inject_code' => $this->getInjectCode(),
            'character_inject_code' => $character->getInjectCode(),
        ]);

        $technique = new Technique_01063Swap();
        $technique->setId("Technique_01063Swap");
        $technique->setOwnerId($character->Id);
        $character->addTechnique($technique, $game);
        $character->IsUpdated = true;
    }

    private function removeSwapTechnique(Character $character, Game $game): void
    {
        if (!($character instanceof IHasTechniques)) return;

        $technique = $character->getTechniqueByClassId("Technique_01063Swap");
        if ($technique)
        {
            $game->notify->all('message', clienttranslate('${owner_inject_code} revokes a technique from ${character_inject_code}.'), [
                'owner_inject_code' => $this->getInjectCode(),
                'character_inject_code' => $character->getInjectCode(),
            ]);

            $character->removeTechnique($technique, $game);
            $character->IsUpdated = true;
        }
    }

    private function clearGrantedSwapTechniques(Theah $theah): void
    {
        $controllerId = $this->ControllerId;
        if ($controllerId <= 0)
        {
            return;
        }

        foreach ($theah->getCharactersInPlayByPlayerId($controllerId) as $character)
        {
            if ($character->Id == $this->Id)
            {
                continue;
            }

            $this->removeSwapTechnique($character, $theah->game);
        }
    }

    // WHY: Fate's Silence skips handleEvent — granted Swap Techniques on allies stick.
    public function onAbilitiesBlanked(Theah $theah): void
    {
        $this->clearGrantedSwapTechniques($theah);
    }

    public function onAbilitiesUnblanked(Theah $theah): void
    {
        if ($this->IsDying || $this->ControllerId <= 0 || $theah->game->characterIsInDiscardOrLocker($this))
        {
            return;
        }
        if ($this->Location == Game::LOCATION_PLAYER_HOME)
        {
            return;
        }

        foreach ($theah->getCharactersAtLocation($this->Location) as $character)
        {
            if ($character->Id == $this->Id || $character->ControllerId != $this->ControllerId)
            {
                continue;
            }
            if ($character instanceof IHasTechniques && $character->getTechniqueByClassId("Technique_01063Swap"))
            {
                continue;
            }
            $this->addSwapTechnique($character, $theah->game);
        }
    }
}