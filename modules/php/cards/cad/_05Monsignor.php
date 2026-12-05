<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Monsignor;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventApproachCharacterPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Monsignor extends Character implements IHasActions
{
    use ActionTrait;

    // WHY: Variable excess capped per opposing character — Giacinto/Seadog flat −1 cannot
    // restore the right amount when leave. Keyed by character Id; survives via IsUpdated.
    /** @var array<int, int> */
    public array $CappedAmounts = [];

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Monsignor Bascalle";
        $this->Title = "Perfidious Priest";
        $this->Image = "05Monsignor.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 5;

        $this->initializeFaction("Vodacce");

        $this->Resolve = 5;
        $this->Combat = 2;
        $this->Finesse = 1;
        $this->Influence = 2;

        $this->Traits = [
            "Villain",
            "Priest",
            "Zealot",
            "Spy",
            "Castille"
        ];

        $this->Text = "<p>Opposing characters' [Influence] cannot exceed their base [Influence].</p>
<p><b>Covert Action:</b> Target an enemy <b>Sorcerer</b>, <b>Academic</b>, or <b>Zealot</b> • Move them to this location.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Monsignor(),
        ];
    }

    private function isMonsignorInPlay(Theah $theah): bool
    {
        return $this->ControllerId > 0 && ! $theah->game->characterIsInDiscardOrLocker($this);
    }

    private function isOpposingCharacter(Character $character): bool
    {
        return $character->ControllerId != 0
            && $this->ControllerId > 0
            && $character->isNotControlledByPlayer($this->ControllerId);
    }

    /**
     * @return list<Character>
     */
    private function getOpposingAtLocation(Theah $theah, string $location, ?EventCardMoved $moveEvent = null): array
    {
        if ($this->ControllerId == 0)
        {
            return [];
        }

        // WHY: LOCATION_PLAYER_HOME is shared across players — opposing at Home is empty.
        if ($location == Game::LOCATION_PLAYER_HOME)
        {
            return [];
        }

        $opposing = [];
        foreach ($theah->getCharactersAtLocation($location) as $character)
        {
            // WHY: EventCardMoved fires before DB updates — exclude movers leaving $location.
            if ($moveEvent !== null
                && $character->Id == $moveEvent->cardId
                && $moveEvent->fromLocation == $location
                && $moveEvent->toLocation != $location)
            {
                continue;
            }

            if ($this->isOpposingCharacter($character))
            {
                $opposing[$character->Id] = $character;
            }
        }

        // WHY: Same stale-DB reason — a character moving IN is not listed at $location yet.
        if ($moveEvent !== null
            && $moveEvent->toLocation == $location
            && $moveEvent->fromLocation != $location)
        {
            $movingCard = $theah->getCardById($moveEvent->cardId);
            if ($movingCard instanceof Character && $this->isOpposingCharacter($movingCard))
            {
                $opposing[$movingCard->Id] = $movingCard;
            }
        }

        return array_values($opposing);
    }

    /**
     * Clamp opposing ModifiedInfluence to printed Influence. Tracks how much was
     * reduced so leave/Silence can restore the exact excess (not a flat −1).
     */
    private function syncCapForCharacter(Character $character, Theah $theah): void
    {
        if ($character->DashedInfluence)
        {
            $this->clearCapForCharacter($character, $theah);
            return;
        }

        $applied = $this->CappedAmounts[$character->Id] ?? 0;
        // True Influence without this aura's stamp (hub already applied our prior delta).
        $trueInfluence = $character->ModifiedInfluence + $applied;
        $desired = max(0, $trueInfluence - $character->Influence);
        $delta = $desired - $applied;

        if ($delta != 0)
        {
            $newInfluence = max(0, $character->ModifiedInfluence - $delta);
            $modifiedEvent = EventFactory::createCharacterInfluenceModifiedEvent(
                $this->ControllerId,
                $character->Id,
                $character->ModifiedInfluence,
                $newInfluence,
                $this->getInjectCode()
            );
            $theah->queueEvent($modifiedEvent);
            // WHY: Keep ModifiedInfluence aligned with CappedAmounts before EventHub
            // flushes — otherwise a second sync (or test takeQueuedEvents) treats the
            // still-high chip as fresh excess on top of the pending stamp.
            $character->ModifiedInfluence = $newInfluence;
        }

        if ($desired > 0)
        {
            if (! $character->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION))
            {
                $character->addCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);
                $theah->game->notify->all("monsignorInfluenceCapStarted", '', [
                    "cardId" => $character->Id,
                ]);
            }
            $this->CappedAmounts[$character->Id] = $desired;
        }
        else
        {
            if ($character->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION))
            {
                $character->removeCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);
                $theah->game->notify->all("monsignorInfluenceCapEnded", '', [
                    "cardId" => $character->Id,
                ]);
            }
            unset($this->CappedAmounts[$character->Id]);
        }

        $character->IsUpdated = true;
        $this->IsUpdated = true;
        $theah->game->updateCardObjectInDb($character);
    }

    private function clearCapForCharacter(Character $character, Theah $theah): void
    {
        $applied = $this->CappedAmounts[$character->Id] ?? 0;

        if ($applied > 0)
        {
            $newInfluence = $character->ModifiedInfluence + $applied;
            $modifiedEvent = EventFactory::createCharacterInfluenceModifiedEvent(
                $this->ControllerId,
                $character->Id,
                $character->ModifiedInfluence,
                $newInfluence,
                $this->getInjectCode()
            );
            $theah->queueEvent($modifiedEvent);
            // WHY: Mirror syncCap — restore chip immediately so CappedAmounts stays truthful.
            $character->ModifiedInfluence = $newInfluence;
        }

        if ($character->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION))
        {
            $character->removeCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION);
            $theah->game->notify->all("monsignorInfluenceCapEnded", '', [
                "cardId" => $character->Id,
            ]);
            $theah->game->updateCardObjectInDb($character);
        }

        unset($this->CappedAmounts[$character->Id]);
        $this->IsUpdated = true;
    }

    private function applyCapsAtLocation(Theah $theah, string $location, ?EventCardMoved $moveEvent = null): void
    {
        if (! $this->isMonsignorInPlay($theah) || $location == Game::LOCATION_PLAYER_HOME)
        {
            return;
        }

        foreach ($this->getOpposingAtLocation($theah, $location, $moveEvent) as $character)
        {
            $this->syncCapForCharacter($character, $theah);
        }
    }

    private function clearCapsAtLocation(Theah $theah, string $location, ?EventCardMoved $moveEvent = null): void
    {
        if ($location == Game::LOCATION_PLAYER_HOME)
        {
            return;
        }

        foreach ($this->getOpposingAtLocation($theah, $location, $moveEvent) as $character)
        {
            $this->clearCapForCharacter($character, $theah);
        }
    }

    private function removeFromAllCappedCharacters(Theah $theah): void
    {
        foreach (array_keys($this->CappedAmounts) as $characterId)
        {
            $character = $theah->getCharacterById((int) $characterId);
            if ($character !== null)
            {
                $this->clearCapForCharacter($character, $theah);
            }
            else
            {
                unset($this->CappedAmounts[$characterId]);
                $this->IsUpdated = true;
            }
        }

        // WHY: Stale stamps without CappedAmounts entry (tests / Silence edge) — clear by condition.
        foreach ($theah->getCharactersInPlay() as $character)
        {
            if ($character->hasCondition(Game::MONSIGNOR_INFLUENCE_CAP_CONDITION))
            {
                $this->clearCapForCharacter($character, $theah);
            }
        }
    }

    // WHY: Fate's Silence blanks via Theah core-only dispatch — stamped Influence caps
    // would otherwise stick on opposing characters (Giacinto / Seadog seat).
    public function onAbilitiesBlanked(Theah $theah): void
    {
        $this->removeFromAllCappedCharacters($theah);
    }

    public function onAbilitiesUnblanked(Theah $theah): void
    {
        if ($this->isMonsignorInPlay($theah) && $this->Location != Game::LOCATION_PLAYER_HOME)
        {
            $this->applyCapsAtLocation($theah, $this->Location);
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventCharacterDestroyed && $event->characterId == $this->Id)
        {
            $this->removeFromAllCappedCharacters($event->theah);
            return;
        }

        if ($event instanceof EventCardSentToLocker && $event->cardId == $this->Id)
        {
            $this->removeFromAllCappedCharacters($event->theah);
            return;
        }

        if ($this->abilitiesAreBlanked())
        {
            return;
        }

        if (! $this->isMonsignorInPlay($event->theah))
        {
            return;
        }

        if ($event instanceof EventCardMoved && $event->cardId == $this->Id)
        {
            $this->clearCapsAtLocation($event->theah, $event->fromLocation, $event);
            $this->applyCapsAtLocation($event->theah, $event->toLocation, $event);
            return;
        }

        if ($event instanceof EventCardMoved && $event->cardId != $this->Id)
        {
            if ($this->Location == Game::LOCATION_PLAYER_HOME)
            {
                return;
            }

            if ($event->fromLocation == $this->Location)
            {
                $character = $event->theah->getCharacterById($event->cardId);
                if ($character !== null && $this->isOpposingCharacter($character))
                {
                    $this->clearCapForCharacter($character, $event->theah);
                }
            }

            if ($event->toLocation == $this->Location)
            {
                $character = $event->theah->getCharacterById($event->cardId);
                if ($character !== null && $this->isOpposingCharacter($character))
                {
                    $this->syncCapForCharacter($character, $event->theah);
                }
            }

            return;
        }

        if ($event instanceof EventCharacterMustered && $event->characterId == $this->Id)
        {
            $this->applyCapsAtLocation($event->theah, $event->location);
            return;
        }

        if ($event instanceof EventApproachCharacterPlayed && $event->characterId == $this->Id)
        {
            // WHY: Approach lands at Home — no opposing cap there (shared HOME location).
            return;
        }

        if ($event instanceof EventCharacterRecruited
            || ($event instanceof EventCharacterMustered && $event->characterId != $this->Id)
            || ($event instanceof EventApproachCharacterPlayed && $event->characterId != $this->Id))
        {
            if ($this->Location == Game::LOCATION_PLAYER_HOME)
            {
                return;
            }

            $character = $event->theah->getCharacterById($event->characterId);
            if ($character !== null
                && $character->Location == $this->Location
                && $this->isOpposingCharacter($character))
            {
                $this->syncCapForCharacter($character, $event->theah);
            }

            return;
        }

        // WHY: Cap is dynamic — a +N Influence mid-aura must be re-absorbed. Skip our own
        // inject Reason so the queued clamp does not recurse. Hub runs first
        // (runEventHubAfterCards=false) so ModifiedInfluence already matches NewInfluence.
        if ($event instanceof EventCharacterInfluenceModified)
        {
            if ($event->Reason === $this->getInjectCode())
            {
                return;
            }

            if ($this->Location == Game::LOCATION_PLAYER_HOME)
            {
                return;
            }

            $character = $event->theah->getCharacterById($event->CharacterId);
            if ($character !== null
                && $character->Location == $this->Location
                && $this->isOpposingCharacter($character))
            {
                $this->syncCapForCharacter($character, $event->theah);
            }

            return;
        }

        // WHY: addAttachment / removeAttachment mutate ModifiedInfluence without emitting
        // EventCharacterInfluenceModified (Dandy Crystal Eye trap). Re-sync the host.
        if ($event instanceof EventAttachmentEquipped || $event instanceof EventAttachmentUnequipped)
        {
            if ($this->Location == Game::LOCATION_PLAYER_HOME)
            {
                return;
            }

            $character = $event->theah->getCharacterById($event->characterId);
            if ($character !== null
                && $character->Location == $this->Location
                && $this->isOpposingCharacter($character))
            {
                $this->syncCapForCharacter($character, $event->theah);
            }
        }
    }
}
