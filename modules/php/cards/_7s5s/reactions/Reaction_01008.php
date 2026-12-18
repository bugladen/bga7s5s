<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01008;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01012;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01030;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01068;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01076;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01085;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01132;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01133;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01134;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01172;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01133;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02045;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02001;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02045;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\Action;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\actions\Action_04010;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\maneuvers\Maneuver_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04010;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Teapot;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03009;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03029;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03032;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03060;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ICardAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ISorcererAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasManeuvers;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IWealthCost;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02008;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02010;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02051;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\reactions\Reaction_02001;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\reactions\Reaction_03007;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTurnEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01008 extends CardReaction
{
    public int $sourceId;
    public string $sourceAbilityId;
    public int $sourceTargetId = 0;
    public int $sourcePerformerId = 0;

    public Array $copiedActions = [];
    public Array $copiedCards = [];
    public Array $copiedReactions = [];
    public Array $copiedManeuvers = [];

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Copy Sorcerer Ability Just Played");
        $this->sourceId = 0;
        $this->sourceAbilityId = "";
        $this->sourceTargetId = 0;
        $this->sourcePerformerId = 0;
    }

    public function getReactionDescription(Theah $theah): string
    {
        return parent::getReactionDescription($theah). $theah->game->translate('${you} may choose to copy the Sorcerer Ability Just Played: ');
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $source = $theah->getCardById($this->sourceId);
        $ability = $source->getAbilityById($this->sourceAbilityId);
        
        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Copy') . " [" . $ability->Name . "]", 'copyAbility');
        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Pass'), 'pass');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventSorcererAbilityPlayed && $this->isAvailable())
        {
            $cesca = $this->getOwningCharacter($event->theah);
            $source = $event->theah->getCardById($event->sourceId);
            $ability = $source->getAbilityById($event->abilityId);

            //From Rules Team: the ability MUST say "target character" or similar wording in the card text in order for this reaction to trigger
            $abilityTargetedCharacterAtHerLocation = $ability instanceof IAbilityThatTargetsCharacters && $event->targetId != 0 && $event->targetLocation == $cesca->Location;

            //If the ability is from the cesca herself, or she is the performer, or the ability targeted a character at her location
            //Also gate on isCopyable: don't open the copy window for abilities Cesca can't actually copy (she'd pay the wound cost for nothing)
            if (($source?->Id == $cesca->Id || $event->performerId == $cesca->Id || $abilityTargetedCharacterAtHerLocation) && $this->isCopyable($ability))
            {
                $this->sourceId = $event->sourceId;
                $this->sourceAbilityId = $event->abilityId;
                $this->sourceTargetId = $event->targetId;
                $this->sourcePerformerId = $event->performerId;
                $cesca->IsUpdated = true;
                $reactionEvent = EventFactory::createReactionTransitionEvent($cesca->ControllerId, $cesca->Id, $this->Id);
                $event->theah->queueEvent($reactionEvent);
            }
        }

        if ($event instanceof EventCharacterTargeted && $this->isAvailable())
        {
            $cesca = $this->getOwningCharacter($event->theah);
            $source = $event->theah->getCardById($event->sourceId);
            if ($source)
            {
                $ability = $source->getAbilityById($event->abilityId);

                //EventCharacterTargeted only fires for IAbilityThatTargetsCharacters; restrict here to Sorcerer abilities since this reaction only copies Sorcerer abilities.
                if ($ability instanceof ISorcererAbility)
                {
                    $target = $event->targetId != 0 ? $event->theah->getCardById($event->targetId) : null;
                    $targetedCharacterAtHerLocation = $target && $target->Location == $cesca->Location;

                    //"performer == cesca" path is not detectable here (EventCharacterTargeted has no performerId); it remains handled by EventSorcererAbilityPlayed above.
                    //Also gate on isCopyable: don't open the copy window for abilities Cesca can't actually copy (she'd pay the wound cost for nothing)
                    if (($source->Id == $cesca->Id || $targetedCharacterAtHerLocation) && $this->isCopyable($ability))
                    {
                        $this->sourceId = $event->sourceId;
                        $this->sourceAbilityId = $event->abilityId;
                        $this->sourceTargetId = $event->targetId;
                        // EventCharacterTargeted has no performerId — Reaction copies that need it
                        // (e.g. Reaction_04058) rely on the SorcererAbilityPlayed branch above.
                        $this->sourcePerformerId = 0;
                        $cesca->IsUpdated = true;
                        $reactionEvent = EventFactory::createReactionTransitionEvent($cesca->ControllerId, $cesca->Id, $this->Id);
                        $event->theah->queueEvent($reactionEvent);
                    }
                }
            }
        }

        if ($event instanceof EventPlayerTurnEnd)
        {
            $cesca = $this->getOwningCharacter($event->theah);
            foreach ($this->copiedActions as $action)
            {
                if ($cesca instanceof IHasActions)
                {
                    $cesca->removeAction($action, $event->theah->game);
                }
            }
            $this->copiedActions = [];

            $game = $event->theah->game;
            foreach ($this->copiedCards as $cardId)
            {
                $card = $game->getCardObjectFromDb($cardId);
                if ($card)
                {
                    $deck = $game->getGameDeckObject();
                    if ($card->Location == Game::LOCATION_HAND)
                    {
                        $game->notify->all("cardRemovedFromHand", clienttranslate('Private: Temporary copy of ${card_inject_code} removed from your hand.'), [
                            "card_inject_code" => $card->getInjectCode(),
                            "playerId" => $cesca->ControllerId,
                            "cardId" => $card->Id,
                            'handCount' => count($deck->getPlayerHand($cesca->ControllerId)),
                        ]);
                    }

                    $discardPileName = $game->getPlayerDiscardDeckName($cesca->ControllerId);
                    if ($card->Location == $discardPileName)
                    {
                        $event = EventFactory::createCardRemovedFromPlayerDiscardPileEvent($cesca->ControllerId, $card->Id);
                        $game->theah->queueEvent($event);
                    }
                    $game->moveCard($card->Id, Game::LOCATION_PERMANENTLY_HIDDEN, 0, $card);
                }
                
            }
            $this->copiedCards = [];

            foreach ($this->copiedReactions as $reaction)
            {
                $cesca->removeReaction($reaction, $event->theah->game);
            }
            $this->copiedReactions = [];

            foreach ($this->copiedManeuvers as $maneuver)
            {
                if ($cesca instanceof IHasManeuvers)
                {
                    $cesca->removeManeuver($maneuver, $event->theah->game);
                }
            }
            $this->copiedManeuvers = [];

            $cesca->IsUpdated = true;
        }

    }

    //Allow-list of Sorcerer abilities Cesca actually knows how to copy.
    //Used to gate the trigger in handleEvent so she isn't offered a copy that would charge her the
    //1-wound cost (lines 187-189) for no effect. Keep this in sync with the instanceof branches in performReaction.
    private function isCopyable(?ICardAbility $ability): bool
    {
        // WHY: Action_01025 (Fate's Burden), Action_01161 (Boon), and Action_04008 (Fate's Silence)
        // are excluded — card text says "This ability cannot be copied."
        // Reaction_03012 (Subtle) is excluded — changing an already-Influence challenge to Influence
        // is a pure no-op and would charge Cesca 1 wound for nothing.
        // Action_01154 (Attachment) engages Cesca as a cost before SorcererAbilityPlayed fires,
        // so she cannot pay its Engage cost on the copy.
        return $ability instanceof Action_01008
            || $ability instanceof Action_01012
            || $ability instanceof Action_01030
            || $ability instanceof Action_01068
            || $ability instanceof Action_01076
            || $ability instanceof Action_01085
            || $ability instanceof Action_01132
            || $ability instanceof Action_01133
            || $ability instanceof Action_01134
            || $ability instanceof Action_01172
            || $ability instanceof Action_02001
            || $ability instanceof Action_02008
            || $ability instanceof Action_02010
            || $ability instanceof Action_02045
            || $ability instanceof Action_02051
            || $ability instanceof Action_03009
            || $ability instanceof Action_03029
            || $ability instanceof Action_03032
            || $ability instanceof Action_03060
            || $ability instanceof Action_04010
            || $ability instanceof Maneuver_01133
            || $ability instanceof Maneuver_04058
            || $ability instanceof Reaction_02001
            || $ability instanceof Reaction_03007
            || $ability instanceof Reaction_04010
            || $ability instanceof Reaction_04058
            || $ability instanceof Reaction_05Teapot;
    }

    private function announceReaction(Game $game, ICardAbility $ability): void
    {
        $game->notify->all("message", clienttranslate('${character_inject_code}: ${player_name} used Reaction to copy the Sorcerer Ability [${ability_name}]'), [
            "i18n" => ["ability_name"],
            "character_inject_code" => $this->getOwningCharacter($game->theah)->getInjectCode(),
            "player_name" => $game->getActivePlayerName(),
            "ability_name" => $ability->Name,
        ]);
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId == "copyAbility")
        {
            $source = $game->theah->getCardById($this->sourceId);
            $ability = $source->getAbilityById($this->sourceAbilityId);
            $cesca = $this->getOwningCharacter($game->theah);

            //Wound Cesca as cost of copying the ability
            $woundEvent = EventFactory::createCharacterBeingWoundedEvent($cesca->Id, $cesca->Id, 1, $cesca->getInjectCode(), $this->Id);
            $game->theah->queueEvent($woundEvent);

            $copyAction = false;
            $copyManeuver = false;
            $cardCopied = false;
            $action = null;
            $maneuver = null;

            //Cesca's own ability to Reveal Top Card of your Faction Deck
            if ($ability instanceof Action_01008)
            {
                $event = EventFactory::createTransitionEvent($cesca->ControllerId, $cesca->Id, "01008", $ability->Id);
                $game->theah->queueEvent($event);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //Sibella Scarpa
            if ($ability instanceof Action_01012)
            {
                $copyAction = true;
                $action = new Action_01012();
                $action->setId("Action_01012");
                $action->setOwnerId($cesca->Id);
                if ($cesca instanceof IHasActions) $cesca->addAction($action, $game);
            }

            //Fates' Burden cannot be copied

            //Pull the Strand
            if ($ability instanceof Action_01030)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01030", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01030");
            }

            //Léontine Giroux
            if ($ability instanceof Action_01068)
            {
                $copyAction = true;
                $action = new Action_01068();
                $action->setId("Action_01068");
                $action->setOwnerId($cesca->Id);
                if ($cesca instanceof IHasActions) $cesca->addAction($action, $game);
            }

            //Blood Mark
            if ($ability instanceof Action_01076)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01076", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01076");
            }

            //Porté Travel
            if ($ability instanceof Action_01085)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01085", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01085");
            }

            //Matuska's Command
            if ($ability instanceof Action_01132)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01132", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01132");
            }

            //Matushka's Efficiency
            if ($ability instanceof Action_01133)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01133", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01133");
            }

            //Matushka's Sight
            if ($ability instanceof Action_01134)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01134", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01134");
            }

            //Boon cannot be copied

            //Pull
            if ($ability instanceof Action_01172)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "01172", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_01172");
            }

            //Adriana Dondolo
            if ($ability instanceof Action_02001)
            {
                $copyAction = true;
                $action = new Action_02001();
                $action->setId("Action_02001");
                $action->setOwnerId($cesca->Id);
                if ($cesca instanceof IHasActions) $cesca->addAction($action, $game);
            }

            //Fate's Kiss
            if ($ability instanceof Action_02008)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "02008", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_02008");
            }

            //Twist of the Arcana
            if ($ability instanceof Action_02010)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "02010", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_02010");
            }

            //Voice of the Gods
            if ($ability instanceof Action_02051)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "02051", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_02051");
            }

            //Follow the Thread
            if ($ability instanceof Action_03009)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "03009", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_03009");
            }

            //Unravel the Thread
            if ($ability instanceof Action_04010)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "04010", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_04010");
            }

            //Shield Rite — Sorcerer Maneuver (+1 Riposte, draw if en garde)
            //Host on Cesca and re-resolve like Katain (Reaction_02011). Reachability: only when
            //Cesca is the duel actor (SorcererAbilityPlayed has no target). Adversary-engaged cost
            //is re-checked via isAvailableToPlayer in the copyManeuver block below.
            if ($ability instanceof Maneuver_04058)
            {
                $copyManeuver = true;
                $maneuver = new Maneuver_04058();
                $maneuver->setOwnerId($cesca->Id);
                if ($cesca instanceof IHasManeuvers) $cesca->addManeuver($maneuver, $game);
            }

            //Shield Rite — En Garde Sorcerer Reaction (wound target opposing instead)
            //WHY copyCard (not host on Cesca): RiskReaction pay discards the Risk from hand —
            //hosting on a Character would try to discard Cesca. beginCopy seeds a synthetic
            //1-wound and opens the opposing-target chooser (original intercept already resolved).
            if ($ability instanceof Reaction_04058)
            {
                if ($this->sourcePerformerId === 0)
                {
                    throw new \BgaUserException($game->translate("Cannot copy Shield Rite Reaction without a performer."));
                }

                $performer = $game->theah->getCharacterById($this->sourcePerformerId);
                if ($performer === null)
                {
                    throw new \BgaUserException($game->translate("Performer not found."));
                }

                $opposing = $game->theah->getOpposingCharactersAtLocation($performer->Location, $cesca->ControllerId);
                if (count($opposing) === 0)
                {
                    throw new \BgaUserException($game->translate("No opposing characters at the performer's location to target."));
                }

                $card = $this->copyCard($game, "04058", $cesca->ControllerId);
                // WHY: createCardInLocation leaves the card out of theah; beginCopy needs the
                // world instance so performerId persists into playerReaction args.
                $game->theah->addCardToWorld($card);
                /** @var Reaction_04058 $copy */
                $copy = $card->getAbilityById("{$card->Id}_Reaction_04058");
                $copy->beginCopy($game, $this->sourcePerformerId);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //Adriana — Wound Non-Sorcerer (copy of Sorcerer Reaction)
            //Host a transient copy of the Reaction on Cesca, pre-set with the same triggering target
            //(Cesca's trigger guarantees the target is at her location), then queue the reaction-transition
            //so Cesca's controller resolves it via Reaction_02001's own Wound/Decline buttons.
            if ($ability instanceof Reaction_02001)
            {
                $copy = new Reaction_02001();
                $copy->setId("Reaction_02001");
                $copy->setOwnerId($cesca->Id);
                $copy->CharacterId = $this->sourceTargetId;
                $cesca->addReaction($copy, $game);
                $this->copiedReactions[] = $copy;

                $transition = EventFactory::createReactionTransitionEvent($cesca->ControllerId, $cesca->Id, $copy->Id);
                $game->theah->queueEvent($transition);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //Matushka's Shears — Opposing Character Sent to The Locker (copy of Sorcerer Reaction)
            //Host a transient copy of Reaction_03007 on Cesca and dispatch via beginCopy, which skips the
            //Engage stage (Cesca's Copy click is the equivalent commitment) and drives directly into the
            //opponent's choose/pick1/pick2 flow.
            //
            //Reachability: 03007's SorcererAbilityPlayed event carries no target, so Cesca's trigger only
            //fires when she is the performer — i.e. Matushka's Shears is attached to Cesca herself.
            //
            //Opponent: the trigger event doesn't carry the original opponent. In a 2-player game the
            //opponent is uniquely the other player; for 2+ players this picks "an opponent" (the first
            //non-Cesca player) — flagged for rules-team confirmation.
            if ($ability instanceof Reaction_03007)
            {
                $opponentId = 0;
                foreach ($game->loadPlayersBasicInfos() as $pid => $_)
                {
                    $pid = (int)$pid;
                    if ($pid != $cesca->ControllerId)
                    {
                        $opponentId = $pid;
                        break;
                    }
                }

                $copy = new Reaction_03007();
                $copy->setId("Reaction_03007");
                $copy->setOwnerId($cesca->Id);
                $cesca->addReaction($copy, $game);
                $this->copiedReactions[] = $copy;

                $copy->beginCopy($game, $opponentId);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //Matushka's Efficiency — Sorcerer Maneuver (move both participants to adjacent location)
            if ($ability instanceof Maneuver_01133)
            {
                $copyManeuver = true;
                $maneuver = new Maneuver_01133();
                $maneuver->setOwnerId($cesca->Id);
                if ($cesca instanceof IHasManeuvers) $cesca->addManeuver($maneuver, $game);
            }

            //Scheme 02045 — Influence Pressure; search deck
            if ($ability instanceof Action_02045)
            {
                $copyAction = true;
                $action = new Action_02045();
                $action->setId("Action_02045");
                $action->setOwnerId($cesca->Id);
                $action->CopiedChosenLocation = $source instanceof _02045 ? $source->ChosenLocation : $cesca->Location;
                if ($cesca instanceof IHasActions) $cesca->addAction($action, $game);
            }

            //Hour of Blood (03029) — Sorcerer City Action (wound performer, move character)
            if ($ability instanceof Action_03029)
            {
                $copyAction = true;
                $action = new Action_03029();
                $action->setId("Action_03029");
                $action->setOwnerId($cesca->Id);
                $action->IsCopy = true;
                if ($cesca instanceof IHasActions) $cesca->addAction($action, $game);
            }

            //Bloody Entrance (03032)
            if ($ability instanceof Action_03032)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "03032", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_03032");
            }

            //Matushka's Song (03060)
            if ($ability instanceof Action_03060)
            {
                $cardCopied = true;
                $card = $this->copyCard($game, "03060", $cesca->ControllerId);
                $ability = $card->getAbilityById("{$card->Id}_Action_03060");
            }

            //Unravel the Thread — Sorcerer Reaction (reveal additional cards; Sorceries +1 Parry)
            if ($ability instanceof Reaction_04010)
            {
                $copy = new Reaction_04010();
                $copy->setId("Reaction_04010");
                $copy->setOwnerId($cesca->Id);
                $cesca->addReaction($copy, $game);
                $this->copiedReactions[] = $copy;

                $copy->beginCopy($game);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //Tempest (05Teapot) — En Garde Sorcerer Reaction (move target opposing character Home)
            if ($ability instanceof Reaction_05Teapot)
            {
                if ($cesca->Engaged)
                {
                    throw new \BgaUserException($game->translate("Cesca must be En Garde to copy Tempest."));
                }

                $opposing = $game->theah->getOpposingCharactersAtLocation($cesca->Location, $cesca->ControllerId);
                if (count($opposing) === 0)
                {
                    throw new \BgaUserException($game->translate("No opposing characters at Cesca's location to target."));
                }

                $card = $this->copyCard($game, "05Teapot", $cesca->ControllerId);
                $game->theah->addCardToWorld($card);
                /** @var Reaction_05Teapot $copy */
                $copy = $card->getAbilityById("{$card->Id}_Reaction_05Teapot");
                $copy->beginCopy($game, $cesca->Id, $cesca->Location);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //If it was an action, check if it is available to copy
            if ($copyAction)
            {
                if (! $action->isAvailableToPlayer($cesca->ControllerId, $game->theah))
                {
                    throw new \BgaUserException($game->translate("Action is not available to perform due to prerequisites."));
                }

                $this->copiedActions[] = $action;
                $cesca->IsUpdated = true;

                if ($action->RequiresPerformerSelected)
                {
                    $game->globals->set(Game::CHOSEN_PERFORMER, $cesca->Id);
                }

                $game->globals->set(Game::ABNORMAL_FLOW, true);
                $transition = EventFactory::createActionTriggeredEvent($cesca->ControllerId, $cesca->Id, $cesca->Id, $action->Id);
                $game->theah->queueEvent($transition);
    
                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            //If it was a maneuver, check if it is available to copy
            if ($copyManeuver)
            {
                if ($maneuver instanceof Maneuver && ! $maneuver->isAvailableToPlayer($cesca->ControllerId, $game->theah))
                {
                    throw new \BgaUserException($game->translate("Maneuver is not available to perform due to prerequisites."));
                }

                $this->copiedManeuvers[] = $maneuver;
                $cesca->IsUpdated = true;

                $adversaryId = $game->theah->getDuelOpponentId($cesca->Id);

                $resolveEvent = EventFactory::createResolveManeuverEvent($cesca->ControllerId, $adversaryId, $maneuver->Id);
                $game->theah->eventCheck($resolveEvent);
                $game->theah->queueEvent($resolveEvent);

                $threatEvent = EventFactory::createDuelCalculateManeuverValuesEvent($cesca->Id, $adversaryId, $maneuver->Id);
                $game->theah->eventCheck($threatEvent);
                $game->theah->queueEvent($threatEvent);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }

            if ($cardCopied)
            {
                if ($ability instanceof Action && ! $ability->isAvailableToPlayer($cesca->ControllerId, $game->theah))
                {
                    throw new \BgaUserException($game->translate("Action is not available to perform due to prerequisites."));
                }

                [$discount, $explanations] = $game->theah->getACtionFromHandDiscount($cesca, $ability);
                if ($card instanceof IWealthCost)
                {
                    $cost = $card->getWealthCost() - $discount;
                }
                $handWealth = $game->handWealthCount($cesca->ControllerId);
                if ($handWealth < $cost)
                {
                    throw new \BgaUserException(sprintf($game->translate("You do not have enough Wealth (%d) to pay for the Card (%d with a discount of %d)."), $handWealth, $cost, $discount));
                }                

                $cesca->IsUpdated = true;

                $game->globals->set(Game::CHOSEN_PERFORMER, $cesca->Id);
                $game->globals->set(Game::CHOSEN_ACTION, $ability->Id);
                $game->globals->set(Game::TRANSITION_INTERNAL_ID, $ability->Id);
                $game->globals->set(Game::ABNORMAL_FLOW, true);
        
                $event = EventFactory::createTransitionEvent($cesca->ControllerId, $cesca->Id, "inHandActionPay", $ability->Id);
                $game->theah->queueEvent($event);

                $this->setUsed($game->theah, true);
                $this->announceReaction($game, $ability);
            }
        }

        $game->gamestate->nextState("done");
    }

    private function copyCard(Game $game, string $className, int $playerId): Card
    {
        $card = $game->createCardInLocation($className, Game::LOCATION_HAND, $playerId, $playerId);
        $this->copiedCards[] = $card->Id;

        $game->notify->player($playerId, "drawCard", '${card_inject_code} was temporarily copied into your Faction Hand to immediately be used.', [
            "card_inject_code" => $card->getInjectCode(),
            "card" => $card->getPropertyArray($game),
        ]);

        return $card;
    }
}