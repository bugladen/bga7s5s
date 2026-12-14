<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions\Reaction_01089;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeAccepted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengerSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterFinesseModifed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDefenderSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelStarted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _01089 extends Leader implements IHasReactions
{
    use ReactionTrait;

    public int $AffectedCharacterId = 0;

    // WHY: EventHub clamps ModifiedFinesse with max(0, …). Applying -1 to a 0-FIN
    // character stamps the condition but stores no actual reduction. Later +1 buffs
    // (Elena Sorcery line, Assassin's Garb, etc.) would then show unpenalized FIN.
    // Absorbed=true only when the -1 actually reduced the stored value; while the
    // condition is active and Absorbed=false, re-apply on any later Finesse rise.
    public bool $FinessePenaltyAbsorbed = false;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Soline el Gato");
        $this->Image = "01089.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 89;

        $this->InPlayXImageOffset = 15;

        $this->initializeFaction("Castille");
        $this->Title = clienttranslate("Prince of Thieves");
        $this->Resolve = 7;
        $this->Combat = 3;
        $this->Finesse = 2;
        $this->Influence = 2;
        $this->CrewCap = 6;
        $this->Panache = 6;

        $this->Traits = [
            clienttranslate("Leader"),
            clienttranslate("Pirate"),
            clienttranslate("Scoundrel"),
            clienttranslate("Castille"),
        ];

        $this->Text = clienttranslate("<p>Your adversaries at Soline's location have -1 [Finesse].</p><p><b>City Reaction:</b> After an Action resolves • Move Soline to an adjacent City location.</p>");

        $this->resetCard();

        $this->Reactions = [
            new Reaction_01089(),
        ];
    }

    /**
     * Safety-net restore for leftover Soline -1 Finesse. Called from stDuelEnd.
     * WHY: Primary clear is EventDuelEnd → raiseFinesse. If AffectedCharacterId was
     * lost while the condition (and stored -1) remained, this flushes by scanning.
     */
    public static function clearLeftoverDebuffs(Game $game): void
    {
        // WHY: stDuelEnd may run before buildCity; cards array must be loaded to scan.
        $game->theah->buildCity();
        $theah = $game->theah;
        // WHY: $theah->cards is private — use getAllCards() (same as getWorldCards).
        $soline = null;
        foreach ($theah->getAllCards() as $card)
        {
            if ($card instanceof self)
            {
                $soline = $card;
                break;
            }
        }
        if ($soline === null)
        {
            return;
        }

        foreach ($theah->getAllCards() as $card)
        {
            if ($card instanceof Character
                && $card->hasCondition(Game::SOLINE_EL_GATO_CONDITION)
                && ! $game->characterIsInDiscardOrLocker($card))
            {
                $soline->raiseFinesse($card, $theah);
            }
        }

        if ($soline->AffectedCharacterId > 0 || $soline->FinessePenaltyAbsorbed)
        {
            $soline->AffectedCharacterId = 0;
            $soline->FinessePenaltyAbsorbed = false;
            // WHY: stDuelEnd does not runEvents — IsUpdated alone would be lost before
            // the next request's buildCity. Persist so EventDuelEnd sees a clean Soline.
            $game->updateCardObjectInDb($soline);
        }
    }

    private function raiseFinesse(Character $character, Theah $theah)
    {
        if (! $character->hasCondition(Game::SOLINE_EL_GATO_CONDITION))
        {
            return;
        }

        // WHY: Absorbed=true means the -1 was stored. Absorbed=false is the floor case
        // (apply found FIN=0) — skip +1 to avoid overshooting printed 0. But Absorbed
        // can desync (e.g. new typed property defaults false after a mid-duel deploy,
        // or Soline instance fields wiped while the victim kept condition + reduced FIN).
        // If the condition is still on and FIN > 0, the reduction is live — restore it.
        // Pure floor leftovers stay at FIN=0 and correctly skip +1.
        if ($this->FinessePenaltyAbsorbed || $character->ModifiedFinesse > 0)
        {
            $event = EventFactory::createCharacterFinesseModifedEvent($this->ControllerId, $character->Id, $character->ModifiedFinesse, $character->ModifiedFinesse + 1, $this->getInjectCode());
            $theah->queueEvent($event);
        }

        $this->FinessePenaltyAbsorbed = false;

        $character->removeCondition(Game::SOLINE_EL_GATO_CONDITION);
        $theah->game->updateCardObjectInDb($character);

        $theah->game->notify->all("solineElGatoConditionEnded", '', [
            "cardId" => $character->Id,
        ]);
    }

    /**
     * @param bool $stackFinesseChange When true, stack the -1 ahead of any already-queued
     * EventGenerateChallengeThreat so Accept/Intervene reduces ModifiedFinesse before
     * Finesse-challenge threat reads it. DuelStarted keeps queue (FIFO with siblings).
     */
    private function lowerFinesse(Character $character, Theah $theah, bool $stackFinesseChange = false)
    {
        if ($character->hasCondition(Game::SOLINE_EL_GATO_CONDITION))
        {
            return;
        }

        // WHY: Skip queuing -1 when already at 0 — EventHub would clamp NewFinesse=-1
        // to 0 and leave Absorbed falsely implying a stored reduction. Stamp the
        // condition anyway so tooltips show the aura and mid-duel rises can absorb it.
        if ($character->ModifiedFinesse > 0)
        {
            $event = EventFactory::createCharacterFinesseModifedEvent($this->ControllerId, $character->Id, $character->ModifiedFinesse, $character->ModifiedFinesse - 1, $this->getInjectCode());
            if ($stackFinesseChange)
            {
                $theah->stackEvent($event);
            }
            else
            {
                $theah->queueEvent($event);
            }
            $this->FinessePenaltyAbsorbed = true;
        }
        else
        {
            $this->FinessePenaltyAbsorbed = false;
        }

        $character->addCondition(Game::SOLINE_EL_GATO_CONDITION);
        $theah->game->updateCardObjectInDb($character);

        $theah->game->notify->all("solineElGatoConditionStarted", '', [
            "cardId" => $character->Id,
        ]);
    }

    /**
     * Debuff the opposing participant when a friendly character at Soline's location
     * is in the challenge/duel. Idempotent via lowerFinesse's condition gate.
     */
    private function applyAuraToParticipants(int $challengerId, int $defenderId, Theah $theah, bool $stackFinesseChange = false): void
    {
        $challenger = $theah->getCharacterById($challengerId);
        $defender = $theah->getCharacterById($defenderId);
        if ($challenger === null || $defender === null)
        {
            return;
        }

        if ($challenger->Location == $this->Location && $challenger->ControllerId == $this->ControllerId)
        {
            $this->lowerFinesse($defender, $theah, $stackFinesseChange);
            $this->AffectedCharacterId = $defender->Id;
            $this->IsUpdated = true;
        }
        else if ($defender->Location == $this->Location && $defender->ControllerId == $this->ControllerId)
        {
            $this->lowerFinesse($challenger, $theah, $stackFinesseChange);
            $this->AffectedCharacterId = $challenger->Id;
            $this->IsUpdated = true;
        }
    }

    /**
     * When the -1 was floored at apply time, absorb it the first time the victim's
     * Finesse rises above 0 while the condition is still active.
     */
    private function tryAbsorbPendingPenalty(Theah $theah): void
    {
        if ($this->AffectedCharacterId <= 0 || $this->FinessePenaltyAbsorbed)
        {
            return;
        }

        $character = $theah->getCharacterById($this->AffectedCharacterId);
        if ($character === null
            || $theah->game->characterIsInDiscardOrLocker($character)
            || ! $character->hasCondition(Game::SOLINE_EL_GATO_CONDITION)
            || $character->ModifiedFinesse <= 0)
        {
            return;
        }

        $event = EventFactory::createCharacterFinesseModifedEvent(
            $this->ControllerId,
            $character->Id,
            $character->ModifiedFinesse,
            $character->ModifiedFinesse - 1,
            $this->getInjectCode()
        );
        $theah->queueEvent($event);

        $this->FinessePenaltyAbsorbed = true;
        $this->IsUpdated = true;
    }

    // WHY: Consistency for future Leader blanking — clear any stamped -1 Finesse aura.
    public function onAbilitiesBlanked(Theah $theah): void
    {
        if ($this->AffectedCharacterId > 0)
        {
            $affectedCharacter = $theah->getCharacterById($this->AffectedCharacterId);
            if ($affectedCharacter !== null && ! $theah->game->characterIsInDiscardOrLocker($affectedCharacter))
            {
                $this->raiseFinesse($affectedCharacter, $theah);
            }

            $this->AffectedCharacterId = 0;
            $this->FinessePenaltyAbsorbed = false;
            $this->IsUpdated = true;
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($this->abilitiesAreBlanked())
        {
            return;
        }

        // WHY: Adversaries begin at Accept/Intervene — not at DuelStarted. Finesse-challenge
        // threat (GenerateChallengeThreat) runs after Accept in the same events drain, so
        // the -1 must land first. stackEvent puts FinesseModified ahead of the already-
        // queued GenerateThreat. Refuse never fires these → no penalty. Accept UI preview
        // also never fires them → preview correctly shows unpenalized FIN.
        if ($event instanceof EventChallengeAccepted)
        {
            $this->applyAuraToParticipants($event->challengerId, $event->targetId, $event->theah, stackFinesseChange: true);
        }

        if ($event instanceof EventCharacterIntervened)
        {
            // Intervene sets CHALLENGE_ACCEPTED without EventChallengeAccepted.
            $challengerId = (int) $event->theah->game->globals->get(Game::CHOSEN_PERFORMER, 0);
            $this->applyAuraToParticipants($challengerId, $event->newTargetId, $event->theah, stackFinesseChange: true);
        }

        // WHY: Safety for any path that reaches a duel without Accept/Intervene events
        // (idempotent — lowerFinesse no-ops when the condition is already stamped).
        if ($event instanceof EventDuelStarted)
        {
            $this->applyAuraToParticipants($event->challengerId, $event->defenderId, $event->theah);
        }

        if ($event instanceof EventDuelEnd)
        {
            if ($this->AffectedCharacterId > 0)
            {
                $affectedCharacter = $event->theah->getCharacterById($this->AffectedCharacterId);
                if (!$event->theah->game->characterIsInDiscardOrLocker($affectedCharacter))
                {
                    $this->raiseFinesse($affectedCharacter, $event->theah); 
                }

                $this->AffectedCharacterId = 0;
                $this->FinessePenaltyAbsorbed = false;
                $this->IsUpdated = true;
            }
        }

        if ($event instanceof EventDefenderSwapped)
        {
            $challengerId = $event->theah->getDuelOpponentId($event->newDefenderId);
            $challenger = $event->theah->getCharacterById($challengerId);

            if ($challenger->Location == $this->Location && $challenger->ControllerId == $this->ControllerId)
            {
                $oldDefender = $event->theah->getCharacterById($event->oldDefenderId);
                $newDefender = $event->theah->getCharacterById($event->newDefenderId);
                // WHY raise-then-lower: FinessePenaltyAbsorbed is one flag on Soline.
                // Clearing the old victim first consumes Absorbed for them; then lower
                // sets Absorbed for the new victim. Reverse order would +1 the old
                // using the new victim's Absorbed state.
                $this->raiseFinesse($oldDefender, $event->theah);
                $this->lowerFinesse($newDefender, $event->theah);

                $this->AffectedCharacterId = $newDefender->Id;
                $this->IsUpdated = true;
            }
        }

        if ($event instanceof EventChallengerSwapped)
        {
            $inDuel = $event->theah->game->globals->get(Game::IN_DUEL, false);
            if (!$inDuel)
            {
                return;
            }

            $defenderId = $event->theah->getDuelOpponentId($event->newChallengerId);
            $defender = $event->theah->getCharacterById($defenderId);

            if ($defender->Location == $this->Location && $defender->ControllerId == $this->ControllerId)
            {
                $oldChallenger = $event->theah->getCharacterById($event->oldChallengerId);
                $newChallenger = $event->theah->getCharacterById($event->newChallengerId);
                $this->raiseFinesse($oldChallenger, $event->theah);
                $this->lowerFinesse($newChallenger, $event->theah);

                $this->AffectedCharacterId = $newChallenger->Id;
                $this->IsUpdated = true;
            }
        }

        // WHY: Hub runs before cards on FinesseModifed, so ModifiedFinesse is already
        // the post-change value. Re-absorb a floored -1 the first time FIN rises.
        // Own re-apply event also hits here — Absorbed is already true by then, so no loop.
        if ($event instanceof EventCharacterFinesseModifed
            && $event->CharacterId == $this->AffectedCharacterId)
        {
            $this->tryAbsorbPendingPenalty($event->theah);
        }
    }

}
