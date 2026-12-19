<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

abstract class Card
{
    public int $Id; 
    public int $OwnerId;
    public int $ControllerId;
    public string $Name;
    public string $Image;
    public string $CardBackImage = "";
    public string $ExpansionName;
    public int $ExpansionNumber;
    public int $CardNumber;
    public string $Faction;
    public Array $Factions = [];
    public bool $Engaged;
    public Array $Traits = [];
    public Array $ModifiedTraits = [];

    // WHY: Two-sided cards (e.g. Rena) need both faces in hover. FlippedImage alone
    // is not enough to opt in — empty string is normal for single-sided cards.
    public string $FlippedImage = "";
    public bool $IsDoubleSided = false;

    public string $Text = "";
    public Array $Conditions = [];

    public string $Location;
    public bool $IsUpdated;
    public int $Reknown;
    public bool $FaceDown = false;
    public int $InPlayXImageOffset = 0;

    public function __construct()
    {
        $this->Id = 0;
        $this->OwnerId = 0;
        $this->ControllerId = 0;
        $this->Name = "";
        $this->Image = "";
        $this->ExpansionName = "";
        $this->ExpansionNumber = 0;
        $this->CardNumber = 0;
        $this->initializeFaction("Neutral");
        $this->Engaged = false;

        $this->FlippedImage = "";
        $this->IsDoubleSided = false;

        $this->Location = "";
        $this->IsUpdated = false;
        $this->Reknown = 0;
    }

    public function setId($id)
    {
        $this->Id = $id;
        if ($this instanceof IHasTechniques) {
            $this->updateTechniqueOwnerIds($id);
        }
        if ($this instanceof IHasManeuvers) {
            $this->updateManeuverOwnerIds($id);
        }
        if ($this instanceof IHasActions) {
            $this->updateActionOwnerIds($id);
        }
        if ($this instanceof IHasReactions) {
            $this->updateReactionOwnerIds($id);
        }
    }

    public function argsFromCard(Game $game, int $state, string $stateName, string $internalId): array 
    {
        $args = [];

        if ($stateName == "playerReaction" && $this instanceof IHasReactions) 
            $this->updateArgsFromReaction($game, $args, $state, $stateName, $internalId);

        if ($stateName == "playerPayForReaction" && $this instanceof IHasReactions) 
            $this->updatePayForArgsFromReaction($game, $args, $state, $stateName, $internalId);

        if ($this instanceof IHasActions) 
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $args += $action->getArgsFromAction($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($internalId);
            if ($technique)
            {
                $args += $technique->getArgsFromTechnique($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($internalId);
            if ($maneuver)
            {
                $args += $maneuver->getArgsFromManeuver($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($internalId);
            if ($reaction)
            {
                $args += $reaction->getArgsFromReaction($game, $state, $stateName);
            }
        }

        return $args; 
    }

    public function actFromCardRevealHand(Game $game, int $state, string $stateName, string $internalId): void
    {
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->actFromActionRevealHand($game, $state, $stateName);
            }
        }
    }

    public function actFromCardPass(Game $game, int $state, string $stateName, string $internalId): void 
    { 
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->actFromActionPass($game, $state);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($internalId);
            if ($technique)
            {
                $technique->actFromTechniquePass($game, $state);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($internalId);
            if ($maneuver)
            {
                $maneuver->actFromManeuverPass($game, $state);
            }
        }

        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($internalId);
            if ($reaction)
            {
                $reaction->actFromReactionPass($game, $state);
            }
        }
    }

    public function actFromCardWithId(Game $game, int $state, string $stateName, string $internalId, int $id): void 
    { 
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->actFromActionWithId($game, $state, $stateName, $id);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($internalId);
            if ($technique)
            {
                $technique->actFromTechniqueWithId($game, $state, $stateName, $id);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($internalId);
            if ($maneuver)
            {
                $maneuver->actFromManeuverWithId($game, $state, $stateName, $id);
            }
        }

        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($internalId);
            if ($reaction)
            {
                $reaction->actFromReactionWithId($game, $state, $stateName, $id);
            }
        }
    }

    public function actFromCardWithIds(Game $game, int $state, string $stateName, string $internalId, array $ids): void 
    { 
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->actFromActionWithIds($game, $state, $stateName, $ids);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($internalId);
            if ($technique)
            {
                $technique->actFromTechniqueWithIds($game, $state, $stateName, $ids);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($internalId);
            if ($maneuver)
            {
                $maneuver->actFromManeuverWithIds($game, $state, $stateName, $ids);
            }
        }

        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($internalId);
            if ($reaction)
            {
                $reaction->actFromReactionWithIds($game, $state, $stateName, $ids);
            }
        }
    }

    public function actFromCardWithActionId(Game $game, int $state, string $stateName, string $internalId, int $actionSourceId, string $actionId): void
    {
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->actFromActionWithActionId($game, $state, $stateName, $actionSourceId, $actionId);
            }
        }
    }

    public function getAbilityById($id): ?ICardAbility
    {
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($id);
            if ($action)
                return $this->getActionById($id);
        }
        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($id);
            if ($technique)
                return $this->getTechniqueById($id);
        }
        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($id);
            if ($maneuver)
                return $this->getManeuverById($id);
        }
        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($id);
            if ($reaction)
                return $this->getReactionById($id);
        }

        return null;
    }

    public function stateFromCard(Game $game, int $state, string $stateName, string $internalId): void
    {
        if ($this instanceof IHasActions)
        {
            $action = $this->getActionById($internalId);
            if ($action)
            {
                $action->stateFromAction($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            $technique = $this->getTechniqueById($internalId);
            if ($technique)
            {
                $technique->stateFromTechnique($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            $maneuver = $this->getManeuverById($internalId);
            if ($maneuver)
            {
                $maneuver->stateFromManeuver($game, $state, $stateName);
            }
        }

        if ($this instanceof IHasReactions)
        {
            $reaction = $this->getReactionById($internalId);
            if ($reaction)
            {
                $reaction->stateFromReaction($game, $state, $stateName);
            }
        }
    }

    public function getEquipDiscount(Theah $theah, Character $performer, Attachment $attachment, Array &$explanations): int 
    { 
        // WHY: Fate's Silence blanks the Character's own Reactions — do not apply their equip discounts.
        if ($this instanceof Character && $this->abilitiesAreBlanked())
        {
            return 0;
        }

        $discount = 0;
        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                $discount += $reaction->getEquipDiscount($theah, $performer, $attachment, $explanations);
            }
        }

        return $discount;
    }

    public function getParleyDiscount(Theah $theah, Character $performer, bool $parleying, Array &$explanations) : int { return 0; }

    public function getNumberOfGambleCardsToReveal(Theah $theah, Character $actor, Array &$explanations): int 
    {
        // WHY: Fate's Silence blanks the Character's own Reactions/Maneuvers/Techniques.
        if ($this instanceof Character && $this->abilitiesAreBlanked())
        {
            return 0;
        }

        $count = 0;
        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                $count += $reaction->getNumberOfGambleCardsToReveal($theah, $actor, $explanations);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            foreach ($this->getManeuvers() as $maneuver)
            {
                $count += $maneuver->getNumberOfGambleCardsToReveal($theah, $actor, $explanations);
            }
        }

        if ($this instanceof IHasTechniques)
        {
            foreach ($this->getTechniques() as $technique)
            {
                $count += $technique->getNumberOfGambleCardsToReveal($theah, $actor, $explanations);
            }
        }

        return $count;
    }

    public function getPlayBruteDiscount(Theah $theah, Character $brute): int { return 0; }

    public function eventCheck(Event $event)
    {
        // WHY: Fate's Silence blanks the character's text box — ability objects on the
        // Character must not eventCheck. Attachment cards keep their own ability loops.
        if ($this instanceof Character && $this->abilitiesAreBlanked())
        {
            return;
        }

        if ($this instanceof IHasTechniques) {
            foreach ($this->getTechniques() as $technique) {
                $technique->eventCheck($event);
            }
        }
        if ($this instanceof IHasManeuvers) {
            foreach ($this->getManeuvers() as $maneuver) {
                $maneuver->eventCheck($event);
            }
        }
        if ($this instanceof IHasActions) {
            foreach ($this->getActions() as $action) {
                $action->eventCheck($event);
            }
        }
        if ($this instanceof IHasReactions) {
            foreach ($this->getReactions() as $reaction) {
                $reaction->eventCheck($event);
            }
        }
    }
    
    public function handleEvent(Event $event)
    {
        // WHY: Same blanking gate as eventCheck — skip Action/Reaction/Technique/Maneuver
        // objects owned by a silenced Character. See Character::abilitiesAreBlanked.
        if ($this instanceof Character && $this->abilitiesAreBlanked())
        {
            return;
        }

        if ($this instanceof IHasTechniques) {
            foreach ($this->getTechniques() as $technique) {
                $technique->handleEvent($event);
            }
        }
        
        if ($this instanceof IHasManeuvers) {
            foreach ($this->getManeuvers() as $maneuver) {
                $maneuver->handleEvent($event);
            }
        }

        if ($this instanceof IHasActions) {
            foreach ($this->getActions() as $action) {
                $action->handleEvent($event);
            }
        }
        if ($this instanceof IHasReactions) {
            foreach ($this->getReactions() as $reaction) {
                $reaction->handleEvent($event);
            }
        }
    }

    public function addCondition($condition)
    {
        $this->Conditions[] = $condition;
        $this->IsUpdated = true;
    }

    public function hasCondition($condition)
    {
        return in_array($condition, $this->Conditions);
    }

    public function removeCondition($condition)
    {
        $this->Conditions = array_values(array_filter($this->Conditions, fn($c) => $c != $condition ));
        $this->IsUpdated = true;
    }

    public function getParryModification(Theah $theah): int
    {
        return 0;
    }

    public function getPressureStats(Theah $theah, ?Character $performer, string $location, Array &$pressureTypes): void {}
    
    public function getPropertyArray(Game $game)
    {
        $properties = [
            'id' => $this->Id,
            'ownerId' => $this->OwnerId,
            'controllerId' => $this->ControllerId,
            'name' => $this->Name,
            'image' => $this->Image,
            'flippedImage' => $this->FlippedImage,
            'isDoubleSided' => $this->IsDoubleSided,
            'faction' => $this->getFactionForPropertyDisplay(),
            'location' => $this->Location,
            'engaged' => $this->Engaged,
            'reknown' => $this->Reknown,
            'faceDown' => $this->FaceDown,
            'cardBackImage' => $this->CardBackImage,
            'text' => $this->Text,
            'expansionName' => $this->ExpansionName,
            'cardNumber' => $this->CardNumber,
            'inPlayXImageOffset' => $this->InPlayXImageOffset,
        ];

        $properties['type'] = 'Card';

        //Hack to prevent older games from breaking
        if (empty($this->ModifiedTraits))
            $this->ModifiedTraits = $this->Traits;

        $properties['traits'] = array_values(array_unique($this->ModifiedTraits));
        $properties['conditions'] = array_values($this->Conditions);

        if ($this instanceof IWealthCost) $this->addWealthCostProperties($properties);
        if ($this instanceof ICityDeckCard) $this->addCityProperties($properties);
        if ($this instanceof IFactionCard) $this->addFactionProperties($properties);
        if ($this instanceof IHasTechniques) $this->addTechniqueProperties($game, $properties);
        if ($this instanceof IHasManeuvers) $this->addManeuverProperties($game, $properties);
        if ($this instanceof IHasActions) $this->addActionProperties($game, $properties);
        if ($this instanceof IHasReactions) $this->addReactionProperties($game, $properties);

        return $properties;
    }

    public function getActionFromHandDiscount(Theah $theah, ?Character $performer, CardAction $requestedAction, Array &$explanations): int
    {
        $discount = 0;
        if ($this instanceof IHasActions)
        {
            foreach ($this->getActions() as $action)
            {
                $discount += $action->getActionFromHandDiscount($theah, $performer, $requestedAction, $explanations);
            }
        }

        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                $discount += $reaction->getActionFromHandDiscount($theah, $performer, $requestedAction, $explanations);
            }
        }

        return $discount;
    }

    public function getReactionFromHandDiscount(Theah $theah, CardReaction $requestedReaction, Array &$explanations): int
    {
        $discount = 0;
        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                $discount += $reaction->getReactionFromHandDiscount($theah, $requestedReaction, $explanations);
            }
        }

        return $discount;
    }

    public function getManeuverFromCombatCardDiscount(Theah $theah, Card $combatCard, Array &$explanations): int
    {
        $discount = 0;
        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                $discount += $reaction->getManeuverFromCombatCardDiscount($theah, $combatCard, $explanations);
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            foreach ($this->getManeuvers() as $maneuver)
            {
                $discount += $maneuver->getManeuverFromCombatCardDiscount($theah, $combatCard, $explanations);
            }
        }
        return $discount;
    }

    public function hasTrait(string $trait, ?Card $queryCard = null): bool
    {
        //Hack to prevent older games from breaking
        if (empty($this->ModifiedTraits))
            $this->ModifiedTraits = $this->Traits;

        return in_array($trait, $this->ModifiedTraits);
    }

    public function isControlled(): bool
    {
        return $this->ControllerId != 0;
    }

    public function isNotControlledByPlayer(int $playerId): bool
    {
        return $this->isControlled() && $this->ControllerId != $playerId;
    }

    public function addTrait(Game $game, string $trait, bool $quietly = false): void
    {
        //Hack to prevent older games from breaking
        if (empty($this->ModifiedTraits))
            $this->ModifiedTraits = $this->Traits;

        // WHY: addTrait appends without dedup. Observers (Rosine Influence aura, etc.)
        // must only see a Theah event when the trait is newly present — otherwise a
        // second grant re-fires auras that are already live.
        $newlyGained = ! in_array($trait, $this->ModifiedTraits, true);

        $this->ModifiedTraits[] = $trait;
        $this->IsUpdated = true;

        if (! $quietly)
        {
            $game->notify->all("traitAdded", clienttranslate('${character_inject_code} gains [${trait}].'), [
                "character_inject_code" => $this->getInjectCode(),
                    "characterId" => $this->Id,
                    'trait' => $trait
                ]);
        }

        // WHY: Client traitAdded notify alone never enters the card handleEvent loop.
        // Temporary grants (Action_03013 Daniella, Reaction_03013a, Wilhelm, equip
        // attachments) need observers to react without a move/muster.
        if ($newlyGained)
        {
            $game->theah->queueEvent(EventFactory::createCharacterTraitAddedEvent(
                $this->ControllerId,
                $this->Id,
                $trait
            ));
        }
    }

    public function removeTrait(Game $game, string $trait): void
    {
        //Hack to prevent older games from breaking
        if (empty($this->ModifiedTraits))
            $this->ModifiedTraits = $this->Traits;

        $index = array_search($trait, $this->ModifiedTraits);
        $removed = $index !== false;
        if ($removed)
        {
            unset($this->ModifiedTraits[$index]);
        }
        $this->ModifiedTraits = array_values($this->ModifiedTraits);
        $this->IsUpdated = true;

        $game->notify->all("traitRemoved", clienttranslate('${character_inject_code} loses [${trait}].'), [
            "character_inject_code" => $this->getInjectCode(),
            "characterId" => $this->Id,
            'trait' => $trait,
        ]);

        // WHY: Mirror TraitAdded — only when an entry was actually removed so
        // observers can drop auras when the last Sorcerer (etc.) grant ends.
        // Fire even if hasTrait is still true (duplicate entries / printed+temp);
        // listeners re-check hasTrait / opposing counts themselves.
        if ($removed)
        {
            $game->theah->queueEvent(EventFactory::createCharacterTraitRemovedEvent(
                $this->ControllerId,
                $this->Id,
                $trait
            ));
        }
    }

    public function hasManeuversAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if ($this instanceof IHasManeuvers)
        {
            foreach ($this->getManeuvers() as $maneuver)
            {
                if ($maneuver->isAvailableToPlayer($playerId, $theah))
                {
                    return true;
                }
            }
        }

        return false;
    }

    //This will return a string that can be used to inject the card tooltip into the game log on the client
    public function getCardType(): string
    {
        if ($this instanceof Character) return 'Character';
        if ($this instanceof Scheme) return 'Scheme';
        if ($this instanceof Risk) return 'Risk';
        if ($this instanceof Attachment) return 'Attachment';
        return 'Card';
    }

    public function getInjectCode(): string
    {
        return sprintf('[%d:%s:%s(%s)]', $this->Id, $this->getCardType(), $this->Name, $this->Image);
    }

    public function resetCard()
    {
        $this->ModifiedTraits = $this->Traits;
    }

    /**
     * Clear CardAbilityTrait::$Used on all attached abilities.
     *
     * WHY: Cards entering a discard pile or locker (or recycling from discard to
     * deck mid-day before EventDuskEndOfDay) leave play and must not keep stale
     * Used=true if retrieved/redrawn before dusk (or on a later day for Locker /
     * City Discard, which buildCity() does not load for EventDuskEndOfDay).
     * When $theah is provided, queues the matching *Used(..., false) event so
     * client cardProperties/tooltips stay in sync. Pass null for silent clears
     * (e.g. cards recycled inside a deck).
     *
     * @return bool true if any ability was cleared
     */
    public function clearAbilityUsedFlags(?Theah $theah = null): bool
    {
        $cleared = false;

        if ($this instanceof IHasActions)
        {
            foreach ($this->getActions() as $action)
            {
                if ($action->Used)
                {
                    $action->Used = false;
                    $cleared = true;
                    if ($theah !== null)
                    {
                        $theah->queueEvent(EventFactory::createActionUsedEvent($this->ControllerId, $this->Id, $action->Id, false));
                    }
                }
            }
        }

        if ($this instanceof IHasReactions)
        {
            foreach ($this->getReactions() as $reaction)
            {
                if ($reaction->Used)
                {
                    $reaction->Used = false;
                    $cleared = true;
                    if ($theah !== null)
                    {
                        $theah->queueEvent(EventFactory::createReactionUsedEvent($this->ControllerId, $this->Id, $reaction->Id, false));
                    }
                }
            }
        }

        if ($this instanceof IHasManeuvers)
        {
            foreach ($this->getManeuvers() as $maneuver)
            {
                if ($maneuver->Used)
                {
                    $maneuver->Used = false;
                    $cleared = true;
                    if ($theah !== null)
                    {
                        $theah->queueEvent(EventFactory::createManeuverUsedEvent($this->ControllerId, $this->Id, $maneuver->Id, false));
                    }
                }
            }
        }

        if ($this instanceof IHasTechniques)
        {
            foreach ($this->getTechniques() as $technique)
            {
                if ($technique->Used)
                {
                    $technique->Used = false;
                    $cleared = true;
                    if ($theah !== null)
                    {
                        $theah->queueEvent(EventFactory::createTechniqueUsedEvent($this->ControllerId, $this->Id, $technique->Id, false));
                    }
                }
            }
        }

        return $cleared;
    }

    public function addFaction(string $faction): void
    {
        if (!in_array($faction, $this->Factions))
        {
            $this->Factions[] = $faction;
            $this->IsUpdated = true;
        }
    }

    public function hasFaction(string $faction): bool
    {
        //Hack to prevent older games from breaking
        if (empty($this->Factions))
            $this->Factions = [ $this->Faction ];

        return in_array($faction, $this->Factions);
    }

    public function initializeFaction(string $faction): void
    {
        $this->Factions = [];
        $this->Factions[] = $faction;
    }

    public function getFactionForPropertyDisplay(): string
    {
        //Hack to prevent older games from breaking
        if (empty($this->Factions))
        {
            return $this->Faction;
        }

        return $this->Factions[0];
    }
}