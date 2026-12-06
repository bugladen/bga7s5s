<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Auroraa;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Aurorab;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Aurora extends Scheme implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Aurora";
        $this->Image = "05Aurora.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        // WHY: Scaffold CardNumber=13. Collides with Wildcall stub 13, but Aurora needs
        // no GameState ids (trivial resolve + button reactions), so no States.php clash.
        $this->CardNumber = 13;

        $this->initializeFaction("Eisen");

        $this->Initiative = 18;
        $this->PanacheModifier = 0;

        $this->Traits = [
            "Bargain",
            "Market",
        ];

        $this->Text = "<p>Add a Renown to [The Grand Bazaar] and [The City Forum].</p>
<hr />
<p>Unequipped enemies at [The City Docks] have -1 [Influence].</p>
<p><b>Reaction:</b> When equipping an attachment, if you control [The City Docks] • It has -1 cost.</p>
<p><b>Reaction:</b> When equipping an attachment, if you control [The City Docks] • It has -1 cost.</p>";

        $this->resetCard();

        // WHY: Two printed Reactions are identical; separate classes so setOwnerId Ids
        // stay unique (ClassId is the unqualified class name).
        $this->Reactions = [
            new Reaction_05Auroraa(),
            new Reaction_05Aurorab(),
        ];
    }

    // WHY: Continuous aura only while the scheme is the day's revealed scheme at Home.
    private function isSchemeInPlay(): bool
    {
        return $this->Location == Game::LOCATION_PLAYER_HOME;
    }

    private function isEnemy(Character $character): bool
    {
        return $character->ControllerId != 0
            && $this->ControllerId > 0
            && $character->isNotControlledByPlayer($this->ControllerId);
    }

    /**
     * WHY: helpers.md — "Unequipped" = count(Attachments) == 0 (not a trait).
     */
    private function isUnequipped(Character $character): bool
    {
        return count($character->Attachments) == 0;
    }

    private function isEligibleForDebuff(Character $character): bool
    {
        return $this->isEnemy($character)
            && $character->Location == Game::LOCATION_CITY_DOCKS
            && $this->isUnequipped($character)
            && ! $character->IsDying;
    }

    private function applyInfluenceReduction(Character $character, Theah $theah): void
    {
        if ($character->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
        {
            return;
        }

        if ($theah->game->characterIsInDiscardOrLocker($character))
        {
            return;
        }

        $modifiedEvent = EventFactory::createCharacterInfluenceModifiedEvent(
            $this->ControllerId,
            $character->Id,
            $character->ModifiedInfluence,
            $character->ModifiedInfluence - 1,
            $this->getInjectCode()
        );
        $theah->queueEvent($modifiedEvent);

        $character->addCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION);
        $theah->game->updateCardObjectInDb($character);

        $theah->game->notify->all("auroraInfluenceReductionStarted", '', [
            "cardId" => $character->Id,
        ]);
    }

    private function removeInfluenceReduction(Character $character, Theah $theah): void
    {
        if (! $character->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
        {
            return;
        }

        if ($theah->game->characterIsInDiscardOrLocker($character))
        {
            // WHY: Locker rows are not in $theah->cards — write +1 directly so a later
            // Muster does not inherit the scheme's -1 after we are gone (Contempt idiom).
            $character->ModifiedInfluence = $character->ModifiedInfluence + 1;
        }
        else
        {
            $modifiedEvent = EventFactory::createCharacterInfluenceModifiedEvent(
                $this->ControllerId,
                $character->Id,
                $character->ModifiedInfluence,
                $character->ModifiedInfluence + 1,
                $this->getInjectCode()
            );
            $theah->queueEvent($modifiedEvent);
        }

        $character->removeCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION);
        $theah->game->updateCardObjectInDb($character);

        $theah->game->notify->all("auroraInfluenceReductionEnded", '', [
            "cardId" => $character->Id,
        ]);
    }

    private function applyDebuffsAtDocks(Theah $theah): void
    {
        if (! $this->isSchemeInPlay())
        {
            return;
        }

        foreach ($theah->getCharactersAtLocation(Game::LOCATION_CITY_DOCKS) as $character)
        {
            if ($this->isEligibleForDebuff($character))
            {
                $this->applyInfluenceReduction($character, $theah);
            }
        }
    }

    private function clearAuraFromAllAffected(Theah $theah): void
    {
        foreach ($theah->getCharactersInPlay() as $character)
        {
            $this->removeInfluenceReduction($character, $theah);
        }

        foreach ($theah->game->loadPlayersBasicInfos() as $playerId => $player)
        {
            $lockerName = $theah->game->getPlayerLockerName($playerId);
            foreach ($theah->getCardObjectsAtLocation($lockerName) as $card)
            {
                if ($card instanceof Character)
                {
                    $this->removeInfluenceReduction($card, $theah);
                }
            }
        }
    }

    /**
     * Recompute who should hold the Docks unequipped-enemy stamp.
     * Apply missing stamps; remove stamps that no longer qualify.
     */
    private function resyncDebuffsAtDocks(Theah $theah, ?int $excludeDestroyedId = null): void
    {
        if (! $this->isSchemeInPlay())
        {
            $this->clearAuraFromAllAffected($theah);
            return;
        }

        $shouldDebuffIds = [];
        foreach ($theah->getCharactersAtLocation(Game::LOCATION_CITY_DOCKS) as $character)
        {
            if ($excludeDestroyedId !== null && $character->Id == $excludeDestroyedId)
            {
                continue;
            }

            if ($this->isEligibleForDebuff($character))
            {
                $shouldDebuffIds[$character->Id] = true;
                $this->applyInfluenceReduction($character, $theah);
            }
        }

        foreach ($theah->getCharactersInPlay() as $character)
        {
            if (! $character->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
            {
                continue;
            }
            if (isset($shouldDebuffIds[$character->Id]))
            {
                continue;
            }
            $this->removeInfluenceReduction($character, $theah);
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveScheme && $event->scheme->Id == $this->Id)
        {
            $game = $event->theah->game;

            $game->notify->all("message", '${scheme_inject_code} now resolves. Renown will be added to The Grand Bazaar and The City Forum.', [
                "scheme_inject_code" => $this->getInjectCode(),
            ]);

            $bazaar = EventFactory::createRenownAddedToLocationEvent(
                $this->ControllerId,
                Game::LOCATION_CITY_BAZAAR,
                1,
                $this->getInjectCode()
            );
            $event->theah->queueEvent($bazaar);

            $forum = EventFactory::createRenownAddedToLocationEvent(
                $this->ControllerId,
                Game::LOCATION_CITY_FORUM,
                1,
                $this->getInjectCode()
            );
            $event->theah->queueEvent($forum);

            // WHY: Scheme is already at Home when ResolveScheme fires — apply aura now.
            $this->applyDebuffsAtDocks($event->theah);
        }

        if ($event instanceof EventCardSentToLocker && $event->cardId == $this->Id)
        {
            $this->clearAuraFromAllAffected($event->theah);
            return;
        }

        if (! $this->isSchemeInPlay())
        {
            return;
        }

        // WHY: EventCardMoved has runEventHubAfterCards=true — Location is still OLD.
        // Use from/to for eligibility; exclude movers leaving Docks via Seadog idiom.
        if ($event instanceof EventCardMoved)
        {
            $character = $event->theah->getCharacterById($event->cardId);
            if ($character === null)
            {
                return;
            }

            if ($event->fromLocation == Game::LOCATION_CITY_DOCKS
                && $event->toLocation != Game::LOCATION_CITY_DOCKS
                && $character->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
            {
                $this->removeInfluenceReduction($character, $event->theah);
            }

            if ($event->toLocation == Game::LOCATION_CITY_DOCKS
                && $event->fromLocation != Game::LOCATION_CITY_DOCKS)
            {
                // WHY: Location still from-loc during handleEvent — check unequipped + enemy
                // against live Attachments (move does not equip), using toLocation gate.
                if ($this->isEnemy($character) && $this->isUnequipped($character) && ! $character->IsDying)
                {
                    $this->applyInfluenceReduction($character, $event->theah);
                }
            }

            return;
        }

        // WHY: Hub runs Equipped/Unequipped before cards — Attachments already updated.
        if ($event instanceof EventAttachmentEquipped || $event instanceof EventAttachmentUnequipped)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character === null || $character->Location != Game::LOCATION_CITY_DOCKS)
            {
                return;
            }

            if ($this->isEligibleForDebuff($character))
            {
                $this->applyInfluenceReduction($character, $event->theah);
            }
            elseif ($character->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
            {
                $this->removeInfluenceReduction($character, $event->theah);
            }

            return;
        }

        if ($event instanceof EventCharacterDestroyed)
        {
            $destroyed = $event->theah->getCharacterById($event->characterId);
            if ($destroyed !== null && $destroyed->hasCondition(Game::AURORA_INFLUENCE_REDUCTION_CONDITION))
            {
                $this->removeInfluenceReduction($destroyed, $event->theah);
            }
            $this->resyncDebuffsAtDocks($event->theah, $event->characterId);
            return;
        }

        if ($event instanceof EventCharacterRecruited || $event instanceof EventCharacterMustered)
        {
            $this->resyncDebuffsAtDocks($event->theah);
        }
    }
}
