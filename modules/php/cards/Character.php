<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01130;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterPutIntoApproachDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

abstract class Character extends Card implements IHasTechniques
{
    use TechniqueTrait;
    
    public string $Title;
    public int $Resolve;
    public int $ModifiedResolve;
    public int $Wounds;
    public int $Combat;
    public int $ModifiedCombat;
    public int $Finesse;
    public int $ModifiedFinesse;
    public int $Influence;
    public int $ModifiedInfluence;

    public bool $DashedCombat;
    public bool $DashedFinesse;
    public bool $DashedInfluence;

    public bool $IsDying;

    // Cards like Sorte Deck can heal wounds as a reaction.  This is the number of wounds that have been healed as a reaction.
    // Used to prevent the character from queueing up its destroyed event if they have been healed as a reaction.
    public int $WoundsHealedIncoming = 0;

    public Array $Attachments = [];

    public function __construct()
    {
        parent::__construct();

        $this->Resolve = 0;
        $this->ModifiedResolve = 0;
        $this->Wounds = 0;
        $this->Combat = 0;
        $this->ModifiedCombat = 0;
        $this->Finesse = 0;
        $this->ModifiedFinesse = 0;
        $this->Influence = 0;
        $this->ModifiedInfluence = 0;

        $this->DashedCombat = false;
        $this->DashedFinesse = false;
        $this->DashedInfluence = false;

        $this->IsDying = false;

        $this->CardBackImage = "img/cards/backs/approach.jpg";
    }

    public function resetCard()
    {
        parent::resetCard();
        $this->ModifiedResolve = $this->Resolve;
        $this->ModifiedCombat = $this->Combat;
        $this->ModifiedFinesse = $this->Finesse;
        $this->ModifiedInfluence = $this->Influence;
    }

    public function canChallenge(Theah $theah): bool
    {
        return $this->isControlled();
    }

    public function canIntervene() : bool
    {
        return $this->isControlled();
    }

    // WHY: Fate's Silence (_04008) stamps FATES_SILENCE_CONDITION while equipped.
    // Central predicate so ability availability, Card ability loops, and Theah's
    // blanked-character dispatch all share one source of truth.
    public function abilitiesAreBlanked(): bool
    {
        return $this->hasCondition(Game::FATES_SILENCE_CONDITION);
    }

    // WHY: Theah skips polymorphic handleEvent while blanked, so stamped aura/passives
    // (Giacinto Influence, etc.) never see equip/unequip to clear or re-apply themselves.
    // Fate's Silence calls these immediately after add/remove of FATES_SILENCE_CONDITION.
    public function onAbilitiesBlanked(Theah $theah): void
    {
    }

    public function onAbilitiesUnblanked(Theah $theah): void
    {
    }

    // WHY: Targeting-time gate for passives like Kaspar (_03014) "Opponents' abilities
    // cannot wound or move wounds to …". eventCheck zeroing on EventCharacterBeingWounded
    // still blocks the wound half, but move-wound abilities heal first — without this
    // predicate the source loses the wound and it never lands. Callers that let an
    // opponent pick a wound/move-wound destination should filter on this.
    public function canBeWoundedByOpponentAbilities(): bool
    {
        return true;
    }

    // WHY: Approach-deck eligibility is a character property (Brutes; Lucas Damned _02032
    // "cannot be in an Approach deck"). Effects that offer "put into Approach" (Object of
    // Wonder, Manipulative return) must filter on this — eventCheck alone only throws after
    // the player already got a prompt. Deck construction also bans these; this is the
    // in-game mirror.
    public function canEnterApproachDeck(): bool
    {
        return ! $this->hasTrait("Brute");
    }

    // WHY: Host-side equip gate (Orel / Volk "cannot equip attachments").
    // Attachment::canAttachTo and hasEquipRestrictions consult this so every equip path
    // (HD Equip, steal, salvage) shares one predicate. Default true; Familiars override.
    // Fate's Silence: subclass may return abilitiesAreBlanked() so blanking lifts the ban.
    public function canReceiveAttachments(): bool
    {
        return true;
    }

    // WHY: Performer gate for Risk/Scheme abilities (Orel "cannot perform abilities on
    // risks and schemes"). Filters in RiskAction + in-hand/in-play performer args, and
    // Theah::actionAvailableToPerformer. Character/Attachment Actions stay legal.
    public function canPerformRiskAndSchemeAbilities(): bool
    {
        return true;
    }

    // WHY: Centralized "cannot move" predicate for Shackles (_03066) and Harpoon (_03064).
    // Availability/target filters and multi-effect actions consult this so Shackled/Harpooned
    // characters aren't offered as pure-move targets or trapped in no-Back location pickers.
    public function cannotMove(): bool
    {
        return $this->hasCondition(Game::SHACKLES_CONDITION)
            || $this->hasCondition(Game::HARPOON_CONDITION);
    }

    // WHY: Play Brute is a High Drama menu action. Cards like Stefano (_05Coleman) cannot
    // enter play from hand except during a duel — so they must not appear in the Brute
    // picker. eventCheck still backstops other hand→play muster paths (Vittoria, etc.).
    public function canBePlayedAsBruteFromHand(): bool
    {
        return true;
    }

    // WHY: Recruit Brutes print "cannot enter play from hand except during a duel".
    // Play Brute uses canBePlayedAsBruteFromHand() alone (HD menu — never in a duel).
    // Other hand→play effects (Vittoria Reaction_01014, Don Reaction_03003) must allow
    // the printed duel exception so UI eligibility matches eventCheck, not offer a
    // button that throws outside a duel / hide a legal duel muster.
    //
    // Duel window for this gate:
    // - IN_DUEL after stDuelStart (combat rounds)
    // - CHALLENGE_ACCEPTED after Accept/Intervene (GENERATE_THREAT drain) — Intervene
    //   onto Vittoria is already accepted; Recruit Brutes must be muster-legal there.
    // ChallengeIssued / CharacterTargeted before Accept keep the flag false — Recruit
    // Brutes stay illegal on that earlier Vittoria challenge window.
    public function canEnterPlayFromHand(Game $game): bool
    {
        if ($this->canBePlayedAsBruteFromHand())
        {
            return true;
        }

        if ($game->globals->get(Game::IN_DUEL, false))
        {
            return true;
        }

        // WHY: Intervene sets CHALLENGE_ACCEPTED before EventCharacterIntervened drains;
        // IN_DUEL is still false until duel start. Without this, Bruno-only hand +
        // intervene onto Vittoria never opened her Reaction.
        return (bool) $game->globals->get(Game::CHALLENGE_ACCEPTED, false);
    }

    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);
        $this->eventCheckCore($event);
    }

    // WHY: Extracted so Theah can run Harpoon/Shackles/Lodestone condition gates when
    // the character is text-box-blanked without also running subclass Forced eventChecks
    // (Maryam cancel, Sigurd must-be-target, etc. — those are text-box abilities).
    public function eventCheckCore(Event $event): void
    {
        // WHY: Printed dashed Combat means the character cannot use Combat in challenges
        // (pressures already gated via canPressure). Catch ability-issued Combat challenges
        // that bypass the basic-Challenge performer filters — same belt as Térence (_03028).
        // Lives in eventCheckCore so Fate's Silence still enforces the printed stat rule.
        if ($event instanceof EventChallengeIssued
            && $event->challengerId == $this->Id
            && $this->DashedCombat
            && $event->theah->game->globals->get(Game::CHALLENGE_STAT) == Game::STAT_COMBAT)
        {
            throw new UserException(sprintf(
                $event->theah->game->translate("%s has dashed Combat and cannot issue Combat challenges."),
                $this->Name
            ));
        }

        if ($event instanceof EventCharacterPutIntoApproachDeck
            && $event->characterId == $this->Id
            && ! $this->canEnterApproachDeck())
        {
            throw new UserException(sprintf(
                $event->theah->game->translate("%s cannot be put into an Approach deck."),
                $this->Name
            ));
        }

        // WHY: Host-side equip ban (Orel / Volk "cannot equip attachments").
        // canAttachTo / hasEquipRestrictions filter prompts; this backstops forced equip
        // events that skip those gates.
        if ($event instanceof EventAttachmentEquipped
            && $event->characterId == $this->Id
            && ! $this->canReceiveAttachments())
        {
            throw new UserException(sprintf(
                $event->theah->game->translate("%s cannot equip attachments."),
                $this->Name
            ));
        }

        // WHY: Harpoon (_03064) stamps HARPOON_CONDITION on the adversary for the
        // remainder of the duel. Enforce "cannot move" here so the condition itself
        // is the source of truth (not a Technique flag that dies if Harpoon leaves play).
        // Respect unstoppable moves (e.g. Reaction_01144 forced relocation).
        if ($this->hasCondition(Game::HARPOON_CONDITION)
            && $event instanceof EventCardMoving
            && $event->cardId == $this->Id
            && ! $event->unstoppable)
        {
            throw new UserException(sprintf($event->theah->game->translate("%s is Harpooned and cannot move for the remainder of the duel."), $this->Name));
        }

        // WHY: Shackles (_03066) stamps SHACKLES_CONDITION while equipped. Same move
        // gate as Harpoon (all destinations, respect unstoppable) but clears on unequip
        // / Forced end-of-HD destroy — not on DuelEnd.
        if ($this->hasCondition(Game::SHACKLES_CONDITION)
            && $event instanceof EventCardMoving
            && $event->cardId == $this->Id
            && ! $event->unstoppable)
        {
            throw new UserException(sprintf($event->theah->game->translate("%s is Shackled and cannot move."), $this->Name));
        }

        // WHY: Lodestone (_03065) stamps LODESTONE_CONDITION while equipped. Gate
        // opponent-ability moves to Home here so the condition is the source of truth.
        // Detect opponent via source card ControllerId (initiatingPlayerId is unreliable —
        // Maneuver_01033 sets it to the victim). Own abilities (incl. Lodestone's City
        // Action) keep source->ControllerId == this->ControllerId and are allowed.
        if ($this->hasCondition(Game::LODESTONE_CONDITION)
            && $event instanceof EventCardMoving
            && $event->cardId == $this->Id
            && $event->toLocation == Game::LOCATION_PLAYER_HOME
            && $event->sourceId > 0)
        {
            $source = $event->theah->getCardById($event->sourceId);
            if ($source !== null && $source->ControllerId != $this->ControllerId)
            {
                throw new UserException($event->theah->game->translate("Lodestone prevents opponents from moving this character Home."));
            }
        }
    }

    public function canPressure(String $stat): bool
    {
        switch ($stat)
        {
            case Game::STAT_INFLUENCE:
                return ! $this->DashedInfluence;
            case Game::STAT_FINESSE:
                return ! $this->DashedFinesse;
            case Game::STAT_COMBAT:
                return ! $this->DashedCombat;
            default:
                return true;
        }
    }

    public function hasWhenRevealedEffect() : bool
    {
        return false;
    }

    public function getParleyDiscount(Theah $theah, Character $performer, bool $parleying, Array &$explanations) : int
    {
        $discount = parent::getParleyDiscount($theah, $performer, $parleying, $explanations);
        if ($performer->Id == $this->Id && $parleying)
        {
            $discount += $this->ModifiedInfluence;
            $explanations[] = sprintf($theah->game->translate("%s: -%d for Influence."), $this->getInjectCode(), $this->ModifiedInfluence);
        }

        return $discount;
    }

    public function getEquipDiscount(Theah $theah, Character $performer, Attachment $attachment, Array &$explanations) : int
    {
        $discount = parent::getEquipDiscount($theah, $performer, $attachment, $explanations);
        
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getCardById($attachmentId);
            if ($attachment instanceof Attachment)
            {
                $discount += $attachment->getEquipDiscount($theah, $performer, $attachment, $explanations);
            }
        
        }
        return $discount;
    }

    public function getCombatPressureValue(Theah $theah, string $location): int
    {
        return $this->ModifiedCombat;
    }

    public function getFinessePressureValue(Theah $theah, string $location): int
    {
        return $this->ModifiedFinesse;
    }

    public function getInfluencePressureValue(Theah $theah, string $location): int
    {
        return $this->ModifiedInfluence;
    }

    public function getResolvePressureValue(Theah $theah, string $location): int
    {
        return $this->ModifiedResolve;
    }

    public function setLockedValues(Theah $theah)
    {
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getAttachmentById($attachmentId);
            if (! $attachment)
                continue;

            if ($attachment->ResolveLocked)
            {
                $this->ModifiedResolve = $attachment->ResolveLockedValue;
            }
            if ($attachment->CombatLocked)
            {
                $this->ModifiedCombat = $attachment->CombatLockedValue;
            }
            if ($attachment->FinesseLocked)
            {
                $this->ModifiedFinesse = $attachment->FinesseLockedValue;
            }
            if ($attachment->InfluenceLocked)
            {
                $this->ModifiedInfluence = $attachment->InfluenceLockedValue;
            }
        }

    }

    public function addAttachment(Theah $theah, Attachment $attachment)
    {
        $this->ModifiedResolve += $attachment->ResolveModifier;

        if (!$this->DashedCombat)
        {
            $this->ModifiedCombat += $attachment->CombatModifier;
        }
        if (!$this->DashedFinesse)
        {
            $this->ModifiedFinesse += $attachment->FinesseModifier;
        }
        if (!$this->DashedInfluence)
        {
            $this->ModifiedInfluence += $attachment->InfluenceModifier;
        }

        $this->Attachments[] = $attachment->Id;
        $this->setLockedValues($theah);

        $this->IsUpdated = true;
    }

    public function removeAttachment(Theah $theah, Attachment $attachment)
    {
        $index = array_search($attachment->Id, $this->Attachments);
        if ($index !== false) {
            unset($this->Attachments[$index]);

            // WHY: Locked stats overwrite ModifiedX (see setLockedValues) instead of
            // applying a delta. Subtracting ResolveModifier/etc. cannot restore the
            // pre-lock value — Corpse Speak (_01154) has InfluenceModifier=0 and
            // InfluenceLockedValue=0, so unequip left Influence stuck at 0.
            // Rebuild any stat the removed attachment was locking from base +
            // remaining modifiers, then re-apply locks from attachments that remain.
            // Same rationale as Sigurd's recalculateCappedCombat (_01190).
            if ($attachment->ResolveLocked)
            {
                $this->ModifiedResolve = $this->Resolve;
                foreach ($this->Attachments as $attachmentId)
                {
                    $att = $theah->getAttachmentById($attachmentId);
                    if ($att)
                    {
                        $this->ModifiedResolve += $att->ResolveModifier;
                    }
                }
            }
            else
            {
                $this->ModifiedResolve -= $attachment->ResolveModifier;
            }

            if ($this->DashedCombat) $this->ModifiedCombat = 0;
            if ($this->DashedFinesse) $this->ModifiedFinesse = 0;
            if ($this->DashedInfluence) $this->ModifiedInfluence = 0;

            if (!$this->DashedCombat)
            {
                if ($attachment->CombatLocked)
                {
                    $this->ModifiedCombat = $this->Combat;
                    foreach ($this->Attachments as $attachmentId)
                    {
                        $att = $theah->getAttachmentById($attachmentId);
                        if ($att)
                        {
                            $this->ModifiedCombat += $att->CombatModifier;
                        }
                    }
                }
                else
                {
                    $this->ModifiedCombat -= $attachment->CombatModifier;
                }
            }
            if (!$this->DashedFinesse)
            {
                if ($attachment->FinesseLocked)
                {
                    $this->ModifiedFinesse = $this->Finesse;
                    foreach ($this->Attachments as $attachmentId)
                    {
                        $att = $theah->getAttachmentById($attachmentId);
                        if ($att)
                        {
                            $this->ModifiedFinesse += $att->FinesseModifier;
                        }
                    }
                }
                else
                {
                    $this->ModifiedFinesse -= $attachment->FinesseModifier;
                }
            }
            if (!$this->DashedInfluence)
            {
                if ($attachment->InfluenceLocked)
                {
                    $this->ModifiedInfluence = $this->Influence;
                    foreach ($this->Attachments as $attachmentId)
                    {
                        $att = $theah->getAttachmentById($attachmentId);
                        if ($att)
                        {
                            $this->ModifiedInfluence += $att->InfluenceModifier;
                        }
                    }
                }
                else
                {
                    $this->ModifiedInfluence -= $attachment->InfluenceModifier;
                }
            }

            $this->setLockedValues($theah);

            $this->Attachments = array_values($this->Attachments);
            $this->IsUpdated = true;
        }
    }

    public function handleEvent(Event $event)
    {
        // WHY: When blanked, Card::handleEvent early-returns (no ability objects).
        // Core systems (wounds/heals/destroy/threat) must still run.
        parent::handleEvent($event);
        $this->handleCoreCharacterEvent($event);
    }

    // WHY: Extracted so Theah can run wound/heal/destroy/threat when the character is
    // text-box-blanked without also running subclass Forced/passives that live in
    // overridden handleEvent after parent::handleEvent.
    public function handleCoreCharacterEvent(Event $event): void
    {
        if ($event instanceof EventGenerateChallengeThreat && $event->actorId == $this->Id && ! $event->skipBaseStatThreat)
        {
            // WHY: Destroy recreates printed Modified*; use ChallengeIssued snapshot when
            // the challenger was killed by a reaction (e.g. Stiletto) before GenerateThreat.
            $statSource = $this;
            if ($event->theah->game->characterIsInDiscardOrLocker($this))
            {
                $lastKnown = $event->theah->game->getChallengeLastKnownCharacter($this->Id);
                if ($lastKnown !== null)
                {
                    $statSource = $lastKnown;
                }
            }

            switch ($event->statUsed)
            {
                case Game::STAT_COMBAT:
                    $event->adversaryThreat += $statSource->ModifiedCombat;
                    $event->explanations[] = sprintf($event->theah->game->translate("%s adds %d Threat from their Combat Stat."), $statSource->Name, $statSource->ModifiedCombat);
                    break;
                case Game::STAT_FINESSE:
                    $event->adversaryThreat += $statSource->ModifiedFinesse;
                    $event->explanations[] = sprintf($event->theah->game->translate("%s adds %d Threat from their Finesse Stat."), $statSource->Name, $statSource->ModifiedFinesse);
                    break;
                case Game::STAT_INFLUENCE:
                    $event->adversaryThreat += $statSource->ModifiedInfluence;
                    $event->explanations[] = sprintf($event->theah->game->translate("%s adds %d Threat from their Influence Stat."), $statSource->Name, $statSource->ModifiedInfluence);
                    break;
            }
        }

        if ($event instanceof EventCharacterWounded && $event->characterId == $this->Id)
        {
            $this->Wounds += $event->wounds;            
            $this->IsUpdated = true;

            // WHY: Count after reductions on EventCharacterWounded (e.g. Breastplate) so only
            // wounds that actually apply are tallied. ControllerId = who owns them in play.
            if ($event->wounds > 0 && $this->ControllerId) {
                $event->theah->game->bga->playerStats->inc(Game::STAT_WOUNDS_RECEIVED, $event->wounds, $this->ControllerId);
            }

            $event->theah->game->notify->all("characterWounded", clienttranslate('${target_inject_code} has received ${wounds} wound(s) due to: ${reason}'), [
                'i18n' => ['reason'],
                "target_inject_code" => $this->getInjectCode(),
                "characterId" => $this->Id,
                "wounds" => $event->wounds,
                "reason" => $event->reason,
                'resolve' => $this->ModifiedResolve
            ]);

            if ($this->Wounds >= $this->ModifiedResolve + $this->WoundsHealedIncoming)
            {
                $this->IsDying = true;

                $this->unEquipAllAttachments($event->theah);
                
                //Send this to the locker
                $destroyEvent = EventFactory::createCharacterDestroyedEvent($this->ControllerId, $this->Id, $event->reason);
                $event->theah->queueEvent($destroyEvent);
            }

            $event->characterHandled = true;
        }

        if ($event instanceof EventCharacterHealed && $event->characterId == $this->Id)
        {
            $this->Wounds -= $event->wounds;
            $actualHealed = $event->wounds;
            if ($this->Wounds < 0) 
            {
                $actualHealed = $event->wounds - abs($this->Wounds);
                $this->Wounds = 0;
            }

            $this->WoundsHealedIncoming -= $event->wounds;
            if ($this->WoundsHealedIncoming < 0)
            {
                $this->WoundsHealedIncoming = 0;
            }
            $this->IsUpdated = true;

            $event->characterHandled = true;

            $event->theah->game->notify->all("characterHealed", clienttranslate('${target_inject_code} has healed ${wounds} wound(s) due to: ${reason}'), [
                'i18n' => ['reason'],
                "target_inject_code" => $this->getInjectCode(),
                "characterId" => $this->Id,
                "wounds" => $actualHealed,
                "reason" => $event->reason,
                'resolve' => $this->ModifiedResolve
            ]);
        }

        if ($event instanceof EventCharacterDestroyed && $event->characterId == $this->Id)
        {
            $this->IsDying = false;
            $this->WoundsHealedIncoming = 0;
            $this->IsUpdated = true;

            // WHY: Same correlator pattern as Deal with the Devil — IW's Action lives on a
            // discarded Risk that may not be the copy that still has IsActive (two copies /
            // reshuffle into faction deck). Condition on the character is authoritative.
            if ($this->hasCondition(Game::INDOMITABLE_WILL_CONDITION))
            {
                Action_01130::endEffect($event->theah->game, $this, $this->Location);
            }
        }

        if ($event instanceof EventCardMoved && $event->cardId == $this->Id
            && $this->hasCondition(Game::INDOMITABLE_WILL_CONDITION)
            && $event->theah->locationInCity($event->fromLocation)
            && $event->toLocation != $event->fromLocation)
        {
            Action_01130::endEffect($event->theah->game, $this, $event->fromLocation);
        }

        if ($event instanceof EventCardDiscardedFromPlay && $event->cardId == $this->Id
            && $this->hasCondition(Game::INDOMITABLE_WILL_CONDITION))
        {
            $location = $event->fromLocation !== '' ? $event->fromLocation : $this->Location;
            Action_01130::endEffect($event->theah->game, $this, $location);
        }

        if ($event instanceof EventDuskEndOfDay && $this->hasCondition(Game::INDOMITABLE_WILL_CONDITION))
        {
            Action_01130::endEffect($event->theah->game, $this, $this->Location);
        }

        // WHY: Il Taglio che Lega (_05Bloodbond) strips Brute at End of Dusk. Rulebook
        // Duration — lasting effects end at End of Day. Restore here (not on the locker
        // scheme) so in-play targets always receive EventDuskEndOfDay. Runs after
        // stDuskEndOfDay's Brute-discard snapshot, so they skip discard then regain Brute.
        if ($event instanceof EventDuskEndOfDay && $this->hasCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION))
        {
            $game = $event->theah->game;
            if (! $this->hasTrait('Brute'))
            {
                $this->addTrait($game, 'Brute');
            }
            $this->removeCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION);
            $this->IsUpdated = true;
            $game->notify->all('message', '${inject_code}: [Brute] returns (Il Taglio che Lega ends).', [
                'inject_code' => $this->getInjectCode(),
            ]);
        }

        // WHY: Deal with the Devil (_03062) stamps DEAL_WITH_THE_DEVIL when mustering
        // from The Locker. The scheme is already in the locker by DuskPhaseEnd and is
        // not in buildCity()'s card list, so cleanup must live on the character (at Home).
        if ($event instanceof EventDuskPhaseEnd && $this->hasCondition(Game::DEAL_WITH_THE_DEVIL))
        {
            $game = $event->theah->game;

            // Strip gained traits before the locker notify so the client payload is clean.
            $this->removeTrait($game, "Undead");
            if ($this->hasCondition(Game::DEAL_WITH_THE_DEVIL_GRANTED_MONSTER))
            {
                $this->removeTrait($game, "Monster");
                $this->removeCondition(Game::DEAL_WITH_THE_DEVIL_GRANTED_MONSTER);
            }

            $this->unEquipAllAttachments($event->theah);

            $lockerEvent = EventFactory::createCardSentToLockerEvent($this->ControllerId, $this->Id);
            $event->theah->queueEvent($lockerEvent);

            $this->IsUpdated = true;
        }

        // WHY: Recreate after send (same as destroy→locker) so a later Muster does not
        // inherit wounds/engagement. Condition is the correlator; fresh instance clears it.
        if ($event instanceof EventCardSentToLocker && $event->cardId == $this->Id && $this->hasCondition(Game::DEAL_WITH_THE_DEVIL))
        {
            $game = $event->theah->game;
            $playerId = $this->ControllerId;
            $ownerId = $this->OwnerId;
            $location = $this->Location;

            $fullClassname = get_class($this);
            $pos = strrpos($fullClassname, '\\');
            $className = substr($fullClassname, $pos + 2);
            $fresh = $game->instantiateCard($className, $this->Id);
            $fresh->ControllerId = $playerId;
            $fresh->OwnerId = $ownerId;
            $fresh->Location = $location;
            $fresh->IsUpdated = true;
            $event->theah->addCardToWorld($fresh);
        }
    }

    public function unEquipAllAttachments(Theah $theah)
    {
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getCardById($attachmentId);
            if ($attachment == null)
                continue;

            // WHY: RiskAttachment clones (Unfortunate / Burden / Boon / Silence) must
            // restore the hidden original Risk and hide the FakeAttachment. The plain
            // discard path put the clone in the owner's discard → faction deck; gambling
            // it then fataled in stApplyCombatCardStats on missing Riposte (01102).
            // removeRiskAttachment already queues unequip + discard + hide + original move.
            if ($attachment instanceof IRiskAttachment)
            {
                $attachment->removeRiskAttachment($theah);
                continue;
            }

            $unattached = EventFactory::createAttachmentUnequippedEvent($this->ControllerId, $this->Id, $attachment->Id);
            $theah->queueEvent($unattached);

            if ($attachment instanceof Attachment)
            {
                $discardEvent = EventFactory::createAttachmentDiscardedFromPlayEvent($attachment, $this->Id);
                $theah->queueEvent($discardEvent);
            }
        }
    }

    public function hasWeaponEquipped(Theah $theah): bool
    {
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getCardById($attachmentId);
            if ($attachment instanceof Attachment && $attachment->hasTrait("Weapon"))
            {
                return true;
            }
        }
        
        return false;
    }

    // WHY: Positive "equipped performer/character" gates (Well-Equipped Action).
    // Chains through countsAsEquippedWithRangedWeapon so a future controller-only
    // Ranged fiction still counts as "equipped" for the acting player's abilities.
    // Do not invert for "unequipped" requirements — "may" is permission for if-equipped benefits.
    public function countsAsEquipped(Theah $theah, int $actingPlayerId = 0): bool
    {
        if (count($this->Attachments) > 0)
        {
            return true;
        }

        return $this->countsAsEquippedWithRangedWeapon($theah, $actingPlayerId);
    }

    // WHY: "equipped with a Weapon" (Well-Equipped Maneuver) — real Weapons via
    // hasWeaponEquipped; Ranged Weapon ⊆ Weapon so a fiction override of
    // countsAsEquippedWithRangedWeapon still satisfies Weapon gates for the acting player.
    public function countsAsEquippedWithWeapon(Theah $theah, int $actingPlayerId = 0): bool
    {
        if ($this->hasWeaponEquipped($theah))
        {
            return true;
        }

        return $this->countsAsEquippedWithRangedWeapon($theah, $actingPlayerId);
    }

    // WHY: "equipped with a Ranged Weapon" gates (Long Shot, Vantage Point).
    // Override for a controller-only fiction ("while using your abilities…") —
    // $actingPlayerId is the player using the ability. A real Weapon+Ranged
    // attachment still counts for anyone. This does not invent an attachment
    // that can be engaged or destroyed (Katain still needs a real card id).
    public function countsAsEquippedWithRangedWeapon(Theah $theah, int $actingPlayerId = 0): bool
    {
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getAttachmentById($attachmentId);
            if ($attachment instanceof Attachment
                && $attachment->hasTrait("Weapon")
                && $attachment->hasTrait("Ranged"))
            {
                return true;
            }
        }

        return false;
    }

    public function hasEngardeWeaponEquipped(Theah $theah): bool
    {
        foreach ($this->Attachments as $attachmentId)
        {
            $attachment = $theah->getCardById($attachmentId);
            if ($attachment instanceof Attachment && $attachment->hasTrait("Weapon") && !$attachment->Engaged)
            {
                return true;
            }
        }

        return false;
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);

        //Add character specific properties
        $properties['title'] = $this->Title;
        $properties['resolve'] = $this->Resolve;
        $properties['modifiedResolve'] = $this->ModifiedResolve;
        $properties['wounds'] = $this->Wounds;
        $properties['combat'] = $this->Combat;
        $properties['modifiedCombat'] = $this->ModifiedCombat;
        $properties['finesse'] = $this->Finesse;
        $properties['modifiedFinesse'] = $this->ModifiedFinesse;
        $properties['influence'] = $this->Influence;
        $properties['modifiedInfluence'] = $this->ModifiedInfluence;

        $properties['dashedCombat'] = $this->DashedCombat;
        $properties['dashedFinesse'] = $this->DashedFinesse;
        $properties['dashedInfluence'] = $this->DashedInfluence;

        $properties['attachments'] = array_values($this->Attachments);

        $properties['type'] = 'Character';

        return $properties;
    }

}