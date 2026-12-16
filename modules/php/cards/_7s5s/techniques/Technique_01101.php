<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeRejected;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_01101 extends Technique
{
    private bool $IsActivated;

    /** Captured at Resolve — challenge has no duel opponent yet. */
    public int $AdversaryId;

    /**
     * True after arming until the captured adversary's next NewRound.
     * WHY: Challenge Resolve runs before the duel. The challenger's round-1
     * NewRound must NOT clear the block (01186/01193 premature-clear pattern).
     */
    public bool $AwaitingAdversaryRound;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("-1 Parry");
        $this->IsActivated = false;
        $this->AdversaryId = 0;
        $this->AwaitingAdversaryRound = false;
    }

    private function clearDeferredState(Theah $theah): void
    {
        $this->IsActivated = false;
        $this->AdversaryId = 0;
        $this->AwaitingAdversaryRound = false;
        $owner = $this->getOwningCard($theah);
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        // WHY: Group 2 — "adversary" in effect only (right of •). Soft-gate actor==owner
        // when IN_DUEL (04017 shape); outside duel (challenge TechniqueAvailable), performer
        // is already the host via getAvailableCharacterTechniques.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $owner = $this->getOwningCharacter($theah);
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $owner === null || $actor->Id !== $owner->Id)
            {
                return false;
            }
        }

        return true;
    }

    public function handleEvent(Event $event)
    { 
        parent::handleEvent($event);

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);

            // WHY: Capture adversaryId from the event (CHOSEN_TARGET on challenge Resolve)
            // — do not call getDuelRoundOpponent; challenge has no duel yet (01186 pattern).
            $adversaryId = $event->adversaryId;
            if (! $adversaryId)
            {
                $adversaryId = (int) $event->theah->game->globals->get(Game::CHOSEN_TARGET, 0);
            }

            $this->IsActivated = true;
            $this->AdversaryId = $adversaryId;
            $this->AwaitingAdversaryRound = true;
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $event->parry -= 1;
            $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] subtracts 1 Parry."), $owner->getInjectCode(), $this->Name);
        }

        // WHY: "During the adversary's next round" — adversary-specific, not "next round
        // by any opponent". Match actorId to stored AdversaryId (not merely != owner) so
        // challenge-armed activations and Intervene retargets work correctly.
        if ($event instanceof EventDuelEndOfRound && $this->IsActivated && $this->AdversaryId != 0)
        {
            if ($event->actorId == $this->AdversaryId)
            {
                $this->clearDeferredState($event->theah);
            }
        }

        // WHY: Resolve runs before Accept/Reject. Refuse never starts a duel, so
        // clear here or the flag would leak into a later unrelated duel (01186/01204 shape).
        if ($event instanceof EventChallengeRejected && $this->IsActivated)
        {
            $character = $this->getOwningCharacter($event->theah);
            if ($character !== null && $character->Id == $event->challengerId)
            {
                $this->clearDeferredState($event->theah);
            }
        }

        // WHY: Intervene accepts and replaces the defender without EventChallengeAccepted
        // (Technique_01204 / Technique_01186 shape). Challenge Resolve stored the original
        // target; retarget so the intervener's first duel round still gets -1 gamble reveal.
        if ($event instanceof EventCharacterIntervened
            && $this->IsActivated
            && $this->AdversaryId != 0
            && $this->AdversaryId == $event->oldTargetId)
        {
            $this->AdversaryId = $event->newTargetId;
            $owner = $this->getOwningCard($event->theah);
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }

        if ($event instanceof EventDuelNewRound && $this->IsActivated && $this->AdversaryId != 0)
        {
            // Adversary's next round begins — block is now active for this round.
            if ($event->actorId == $this->AdversaryId)
            {
                $this->AwaitingAdversaryRound = false;
                $owner = $this->getOwningCard($event->theah);
                if ($owner !== null)
                {
                    $owner->IsUpdated = true;
                }
            }
            // Owner's NewRound after the blocked adversary round ends the effect.
            // WHY: Skip while still Awaiting — after Challenge that NewRound is
            // round 1 for the challenger, before the adversary's first round (01186 shape).
            else
            {
                $owningCharacter = $this->getOwningCharacter($event->theah);
                if ($owningCharacter !== null
                    && $owningCharacter->Id == $event->actorId
                    && ! $this->AwaitingAdversaryRound)
                {
                    $this->clearDeferredState($event->theah);
                }
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->clearDeferredState($event->theah);
        }

        if ($event instanceof EventDuelEnd && $this->IsActivated)
        {
            $this->clearDeferredState($event->theah);
        }

        if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->OwnerId && $this->IsActivated)
        {
            $this->clearDeferredState($event->theah);
        }
    }

    public function getNumberOfGambleCardsToReveal(Theah $theah, Character $actor, Array &$explanations): int
    {
        $count = parent::getNumberOfGambleCardsToReveal($theah, $actor, $explanations);
        if ($this->IsActivated && $this->AdversaryId != 0)
        {
            // WHY: Card text scopes the -1 to "the adversary" — match captured AdversaryId
            // (not merely != owner). After Intervene the AdversaryId is the intervener.
            // AwaitingAdversaryRound=true means the adversary's round hasn't started yet
            // (challenger's round-1 must not trigger the -1). Only apply once their round
            // is active (AwaitingAdversaryRound=false).
            if ($actor->Id == $this->AdversaryId && ! $this->AwaitingAdversaryRound)
            {
                $owner = $this->getOwningCard($theah);
                $count -= 1;
                $explanations[] = sprintf($theah->game->translate("%s: -1 (adversary's next round)."), $owner->getInjectCode());
            }
        }
        return $count;
    }

}