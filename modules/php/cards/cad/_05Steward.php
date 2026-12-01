<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Steward;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventApproachCharacterPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Steward extends Character implements IHasReactions
{
    use ReactionTrait;

    // WHY: Track what this passive granted so removeTrait only undoes our stamps
    // (Diplomat/Merchant may also arrive from other sources — do not strip those).
    public bool $GrantedDiplomat = false;
    public bool $GrantedMerchant = false;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Steward";
        $this->Title = "";
        $this->Image = "05Steward.v4.3.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 24;

        $this->initializeFaction("Montaigne");

        $this->Resolve = 2;
        $this->Combat = 1;
        $this->Finesse = 0;
        $this->Influence = 0;

        $this->Traits = [
            "Valet",
            "Clerk",
            "Montaigne"
        ];

        $this->Text = "<p><b>Attendant</b> (This character cannot be included in any decks, and is placed out of play when destroyed)</p>
<p>While you control a <b>Diplomat</b> or <b>Merchant</b> at Steward's location, they gain that trait.</p>
<p><b>Reaction:</b> When a pressure is initiated at this location • Add +1 to your total.</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Steward(),
        ];
    }

    // WHY: Attendant — structural deck rule (Orel / Damned / Brute shape). Always false;
    // not Silence-blankable. Faction decks already reject non-Brute Characters.
    public function canEnterApproachDeck(): bool
    {
        return false;
    }

    /**
     * Attendant: cancel locker destroy and park a fresh copy in Purgatory (out of play).
     *
     * WHY cancel + recreate (Timebomb / EventHub destroy shape): hub would send to locker
     * and wipe state; we need the wipe without the locker destination so Dandy can remuster
     * from out of play. WHY Purgatory: Snow White findOutOfPlay already treats !cardInPlay
     * world cards (Purgatory) as remuster fodder. WHY ControllerId=0: leave-play — keep
     * OwnerId for remuster ownership.
     */
    private function placeOutOfPlay(Theah $theah, string $reason): void
    {
        $game = $theah->game;

        $ownerId = $this->OwnerId;
        $controllerId = $this->ControllerId;
        $fromLocation = $this->Location;
        $inject = $this->getInjectCode();

        if (! $this->IsDying)
        {
            $this->unEquipAllAttachments($theah);
        }

        $wasChallengeParticipant = $this->hasCondition(Game::DUEL_CHALLENGER)
            || $this->hasCondition(Game::DUEL_DEFENDER);
        $inDuel = (bool) $game->globals->get(Game::IN_DUEL, false);

        $game->moveCard($this->Id, Game::LOCATION_PURGATORY, 0, $this);

        $fresh = $game->instantiateCard('05Steward', $this->Id);
        $fresh->OwnerId = $ownerId;
        $fresh->ControllerId = 0;
        $fresh->Location = Game::LOCATION_PURGATORY;
        $fresh->IsUpdated = true;
        $theah->addCardToWorld($fresh);

        $game->notify->all("cardRemovedFromPlay", '${steward_inject_code} is destroyed and placed out of play due to: ${reason}', [
            'steward_inject_code' => $inject,
            'cardId' => $fresh->Id,
            'toLocation' => Game::LOCATION_PURGATORY,
            'fromLocation' => $fromLocation,
            'reason' => $reason,
            'playerId' => $controllerId,
        ]);

        if ($wasChallengeParticipant && ! $inDuel)
        {
            $game->clearChallengeParticipantMarkers(
                (int) $game->globals->get(Game::CHOSEN_PERFORMER, 0),
                (int) $game->globals->get(Game::CHOSEN_TARGET, 0)
            );
        }
    }

    /**
     * @return array{diplomat:bool,merchant:bool}
     */
    private function controlledTraitPresence(Theah $theah, string $location, ?EventCardMoved $moveEvent = null, ?int $controllerIdOverride = null): array
    {
        $controllerId = $controllerIdOverride ?? $this->ControllerId;
        $hasDiplomat = false;
        $hasMerchant = false;

        if ($controllerId == 0)
        {
            return ['diplomat' => false, 'merchant' => false];
        }

        if ($location == Game::LOCATION_PLAYER_HOME)
        {
            $characters = $theah->getCharactersAtHomeByPlayerId($controllerId);
        }
        else
        {
            $characters = $theah->getCharactersAtLocation($location);
        }

        foreach ($characters as $character)
        {
            // WHY: Exclude Steward — granted Diplomat would self-sustain after the source leaves.
            if ($character->Id == $this->Id)
            {
                continue;
            }

            // WHY: EventCardMoved fires before DB updates — a card moving OUT is still listed.
            if ($moveEvent !== null
                && $character->Id == $moveEvent->cardId
                && $moveEvent->fromLocation == $location
                && $moveEvent->toLocation != $location)
            {
                continue;
            }

            if ($character->ControllerId != $controllerId)
            {
                continue;
            }

            if ($character->hasTrait("Diplomat"))
            {
                $hasDiplomat = true;
            }
            if ($character->hasTrait("Merchant"))
            {
                $hasMerchant = true;
            }
        }

        // WHY: Same stale-DB reason — a source moving IN is not listed yet.
        if ($moveEvent !== null
            && $moveEvent->toLocation == $location
            && $moveEvent->fromLocation != $location
            && $moveEvent->cardId != $this->Id)
        {
            $movingCard = $theah->getCardById($moveEvent->cardId);
            if ($movingCard instanceof Character && $movingCard->ControllerId == $controllerId)
            {
                if ($movingCard->hasTrait("Diplomat"))
                {
                    $hasDiplomat = true;
                }
                if ($movingCard->hasTrait("Merchant"))
                {
                    $hasMerchant = true;
                }
            }
        }

        return ['diplomat' => $hasDiplomat, 'merchant' => $hasMerchant];
    }

    private function syncGrantedTraits(Theah $theah, string $location, ?EventCardMoved $moveEvent = null, ?int $controllerIdOverride = null): void
    {
        if ($theah->game->characterIsInDiscardOrLocker($this) || $this->Location == Game::LOCATION_PURGATORY)
        {
            return;
        }

        $controllerId = $controllerIdOverride ?? $this->ControllerId;
        if ($controllerId == 0)
        {
            return;
        }

        $presence = $this->controlledTraitPresence($theah, $location, $moveEvent, $controllerId);

        if ($presence['diplomat'] && ! $this->GrantedDiplomat)
        {
            $this->addTrait($theah->game, "Diplomat");
            $this->GrantedDiplomat = true;
            $this->IsUpdated = true;
        }
        else if (! $presence['diplomat'] && $this->GrantedDiplomat)
        {
            $this->removeTrait($theah->game, "Diplomat");
            $this->GrantedDiplomat = false;
            $this->IsUpdated = true;
        }

        if ($presence['merchant'] && ! $this->GrantedMerchant)
        {
            $this->addTrait($theah->game, "Merchant");
            $this->GrantedMerchant = true;
            $this->IsUpdated = true;
        }
        else if (! $presence['merchant'] && $this->GrantedMerchant)
        {
            $this->removeTrait($theah->game, "Merchant");
            $this->GrantedMerchant = false;
            $this->IsUpdated = true;
        }
    }

    private function clearGrantedTraits(Theah $theah): void
    {
        if ($this->GrantedDiplomat)
        {
            $this->removeTrait($theah->game, "Diplomat");
            $this->GrantedDiplomat = false;
            $this->IsUpdated = true;
        }
        if ($this->GrantedMerchant)
        {
            $this->removeTrait($theah->game, "Merchant");
            $this->GrantedMerchant = false;
            $this->IsUpdated = true;
        }
    }

    // WHY: Fate's Silence skips handleEvent — granted Diplomat/Merchant would stick.
    public function onAbilitiesBlanked(Theah $theah): void
    {
        $this->clearGrantedTraits($theah);
    }

    public function onAbilitiesUnblanked(Theah $theah): void
    {
        if ($this->IsDying || $theah->game->characterIsInDiscardOrLocker($this))
        {
            return;
        }
        $this->syncGrantedTraits($theah, $this->Location);
    }

    public function handleEvent(Event $event)
    {
        // WHY: runEventHubAfterCards=true on Destroy — cancel before hub locker recreate
        // (Timebomb shape). Blanked Steward destroys to locker normally (Theah skips us).
        if ($event instanceof EventCharacterDestroyed && $event->characterId == $this->Id)
        {
            $event->canceled = true;
            $this->placeOutOfPlay($event->theah, $event->reason);
            return;
        }

        parent::handleEvent($event);

        if ($this->abilitiesAreBlanked())
        {
            return;
        }

        if ($event instanceof EventCardMoved && $event->cardId == $this->Id)
        {
            $this->syncGrantedTraits($event->theah, $event->toLocation, $event);
        }

        if ($event instanceof EventCardMoved && $event->cardId != $this->Id && $event->toLocation == $this->Location)
        {
            if ($event->toLocation != Game::LOCATION_PLAYER_HOME
                || $event->theah->getCardById($event->cardId)->ControllerId == $this->ControllerId)
            {
                $this->syncGrantedTraits($event->theah, $this->Location, $event);
            }
        }

        if ($event instanceof EventCardMoved && $event->cardId != $this->Id && $event->fromLocation == $this->Location)
        {
            if ($event->fromLocation != Game::LOCATION_PLAYER_HOME
                || $event->theah->getCardById($event->cardId)->ControllerId == $this->ControllerId)
            {
                $this->syncGrantedTraits($event->theah, $this->Location, $event);
            }
        }

        if ($event instanceof EventCharacterMustered && ($event->characterId == $this->Id || $event->location == $this->Location))
        {
            $this->syncGrantedTraits($event->theah, $event->characterId == $this->Id ? $event->location : $this->Location);
        }

        if ($event instanceof EventApproachCharacterPlayed && $event->characterId == $this->Id)
        {
            // WHY: ControllerId may not yet be on the in-memory card — use event playerId.
            $this->syncGrantedTraits($event->theah, Game::LOCATION_PLAYER_HOME, null, $event->playerId);
        }

        if ($event instanceof EventApproachCharacterPlayed
            && $event->characterId != $this->Id
            && $this->Location == Game::LOCATION_PLAYER_HOME
            && $event->playerId == $this->ControllerId)
        {
            $this->syncGrantedTraits($event->theah, Game::LOCATION_PLAYER_HOME);
        }

        if ($event instanceof EventCharacterDestroyed && $event->characterId != $this->Id)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character !== null && $character->Location == $this->Location)
            {
                $this->syncGrantedTraits($event->theah, $this->Location);
            }
        }

        if ($event instanceof EventCharacterRecruited)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character !== null && $character->Location == $this->Location)
            {
                $this->syncGrantedTraits($event->theah, $this->Location);
            }
        }
    }
}
