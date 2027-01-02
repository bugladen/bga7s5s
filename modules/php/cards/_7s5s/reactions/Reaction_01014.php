<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02034;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01014 extends CardReaction
{
    private ?EventCardEngaged $engagedEvent = null;
    private ?EventCardEngarded $engardedEvent = null;
    private ?EventCardMoving $cardMovingEvent = null;
    private ?EventCharacterBeingWounded $characterWoundedEvent = null;
    private ?EventCharacterBeingHealed $characterHealedEvent = null;
    private ?EventChallengeIssued $challengeIssuedEvent = null;
    private ?EventCharacterIntervened $characterIntervenedEvent = null;
    private ?EventCharacterTargeted $characterTargetedEvent = null;
    private bool $isChallenger = false;
    private ?string $savedAbilityId = null;
    private ?int $savedSourceId = null;

    private bool $inHandThug = false;
    private bool $inPlayThug = false;
    private bool $moveHome = false;
    private bool $skipNextEvent = false;
     
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Target one of your Thugs instead of Vittoria");
    }

    public function getReactionDescription(Theah $theah): string
    {
        $message = '';
        // WHY: Phases are mutually exclusive. Non-exclusive ifs used to let a stale
        // inPlayThug overwrite the hand-muster prompt while hand buttons still showed
        // (UL 01032 same class of flag leak).
        if ($this->moveHome)
        {
            $message = $theah->game->translate('${you} may choose to move Vittoria Home: ');
        }
        else if ($this->inHandThug)
        {
            $message = $theah->game->translate('${you} may choose a Thug in your Hand to put into play: ');
        }
        else if ($this->inPlayThug)
        {
            $message = $theah->game->translate('${you} may choose a Thug at Vittoria\'s Location as the new target: ');
        }

        return parent::getReactionDescription($theah) . $message;
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $owner = $this->getOwningCharacter($theah);
        if ($this->moveHome)
        {
            $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Move Home'), 'moveHome');
        }
        else if ($this->inHandThug)
        {
            foreach ($this->getEligibleHandThugs($theah) as $card)
            {
                $array[] = $this->createButtonProperty($theah->game, $card->Name, "putIntoPlay-$card->Id");
            }
        }
        else if ($this->inPlayThug)
        {
            $characters = $theah->getCharactersAtLocation($owner->Location);
            // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
            $characters = array_filter($characters, fn($character) => $character->ControllerId == $owner->ControllerId && $character->hasTrait("Thug", $owner));
            foreach ($characters as $character)
            {
                $array[] = $this->createButtonProperty($theah->game, $character->Name, "putIntoPlay-$character->Id");
            }
        }

        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');
        return $array;
    }

    // WHY: Exactly one phase flag at a time. Decline-hand-with-no-in-play used to leave
    // inPlayThug=true; dusk only clears Used, so the next day's CharacterTargeted set
    // inHandThug without clearing inPlayThug. UI then said "new target" while offering
    // hand Thugs; performReaction prefers inPlayThug → no muster → isValidTarget fails
    // (still in HAND) → Challenge cancelled. Same shape as UL Reaction_01032 flag leak.
    // Do NOT clear savedAbility* here — beginHand/InPlay call this after shouldReactToEvent
    // already stamped the in-flight ability id for wound/target redirects.
    private function clearPhaseFlags(): void
    {
        $this->inHandThug = false;
        $this->inPlayThug = false;
        $this->moveHome = false;
    }

    // WHY: ChallengeIssued / Intervened never call shouldReactToEvent. A leftover
    // savedAbilityId from an earlier wound made inPlayThug prefer loadAbility →
    // isValidTargetForAbility and cancelEvents-drop the held Intervened.
    private function clearSavedAbility(): void
    {
        $this->savedAbilityId = null;
        $this->savedSourceId = null;
    }

    private function beginHandThugPhase(): void
    {
        $this->clearPhaseFlags();
        $this->inHandThug = true;
    }

    private function beginInPlayThugPhase(): void
    {
        $this->clearPhaseFlags();
        $this->inPlayThug = true;
    }

    private function beginMoveHomePhase(): void
    {
        $this->clearPhaseFlags();
        $this->moveHome = true;
    }

    // WHY: Match Unyielding Loyalty / Maryam — abilities that gate effects on
    // EventCharacterTargeted (Amour, Giacinto, CAD Valeri) stamp batchId on the
    // targeting event and its follow-up move/transition. Without deleteEventBatch,
    // Decline/redirect re-queues the held event and the Action emits a second
    // package while the first "…_2" transition still sits in the queue → GS1 at
    // ACTIVATE_TECHNIQUE_EVENTS (4530) for Dabney's challenge Technique pick.
    private function cancelHeldEvent(Event $event): void
    {
        $event->canceled = true;
        if ($event->batchId)
        {
            $event->theah->deleteEventBatch($event->batchId);
        }
    }

    private function shouldReactToEvent(Theah $theah, int $sourceId, string $abilityId): bool{
        $source = $theah->getCardById($sourceId);
        if ($source)
        {
            $ability = $source->getAbilityById($abilityId);
            if ($ability instanceof IAbilityThatTargetsCharacters)
            {
                $this->savedAbilityId = $abilityId;
                $this->savedSourceId = $sourceId;
                return true;
            }
        }

        $action = $theah->getInPlayActionById($abilityId);
        if ($action instanceof IAbilityThatTargetsCharacters)
        {
            $this->savedAbilityId = $abilityId;
            $this->savedSourceId = $sourceId;
            return true;
        }

        return false;
    }

    private function loadAbility(Theah $theah): ?IAbilityThatTargetsCharacters
    {
        if ($this->savedSourceId !== null && $this->savedAbilityId !== null)
        {
            $source = $theah->getCardById($this->savedSourceId);
            if ($source)
            {
                $ability = $source->getAbilityById($this->savedAbilityId);
                if ($ability instanceof IAbilityThatTargetsCharacters)
                {
                    return $ability;
                }
            }

            $action = $theah->getInPlayActionById($this->savedAbilityId);
            if ($action instanceof IAbilityThatTargetsCharacters)
            {
                return $action;
            }
        }
        return null;
    }

    /**
     * Hand Thugs that can legally muster here. Recruit Brutes (Bruno etc.) need
     * IN_DUEL or CHALLENGE_ACCEPTED (after Accept/Intervene) — ChallengeIssued /
     * CharacterTargeted before accept is too early for their printed
     * "except during a duel" text.
     *
     * @return list<Character>
     */
    private function getEligibleHandThugs(Theah $theah): array
    {
        $owner = $this->getOwningCharacter($theah);
        $hand = $theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $owner->ControllerId);
        $thugs = array_filter($hand, function ($card) use ($theah, $owner) {
            if (! $card->hasTrait("Thug", $owner) || ! ($card instanceof Character))
            {
                return false;
            }

            return $card->canEnterPlayFromHand($theah->game);
        });

        return array_values($thugs);
    }

    private function thugsInHand(Theah $theah): bool
    {
        return count($this->getEligibleHandThugs($theah)) > 0;
    }

    private function thugsInPlay(Theah $theah): bool
    {
        $owner = $this->getOwningCharacter($theah);
        $characters = $theah->getCharactersAtLocation($owner->Location);
        $characters = array_filter($characters, fn($character) => $character->ControllerId == $owner->ControllerId && $character->hasTrait("Thug", $owner));
        return count($characters) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // WHY: CardReaction dusk only clears Used. Phase flags + savedAbility persist on
        // the serialized reaction — clear them here so a prior day's decline / wound
        // stamp cannot poison today's Intervene / ChallengeIssued redirect.
        if ($event instanceof EventDuskEndOfDay)
        {
            $this->clearPhaseFlags();
            $this->clearSavedAbility();
        }

        if ($event instanceof EventCardEngaged && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner->Id == $event->cardId && $owner->ControllerId != $event->playerId && 
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->engagedEvent = clone $event;
                    unset($this->engagedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->engagedEvent = clone $event;
                    unset($this->engagedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCardEngarded && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner->Id == $event->cardId && $owner->ControllerId != $event->playerId && 
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->engardedEvent = clone $event;
                    unset($this->engardedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->engardedEvent = clone $event;
                    unset($this->engardedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCardMoving && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner->Id == $event->cardId && $owner->ControllerId != $event->initiatingPlayerId && 
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->cardMovingEvent = clone $event;
                    unset($this->cardMovingEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->cardMovingEvent = clone $event;
                    unset($this->cardMovingEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCharacterBeingWounded && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $source = $event->theah->getCardById($event->sourceId);
            if ($owner->Id == $event->characterId && $owner->ControllerId != $source->ControllerId && 
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->characterWoundedEvent = clone $event;
                    unset($this->characterWoundedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->characterWoundedEvent = clone $event;
                    unset($this->characterWoundedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCharacterBeingHealed && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $source = $event->theah->getCardById($event->sourceId);
            if ($owner->Id == $event->characterId && $owner->ControllerId != $source->ControllerId && 
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->characterHealedEvent = clone $event;
                    unset($this->characterHealedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->characterHealedEvent = clone $event;
                    unset($this->characterHealedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCharacterTargeted && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner->Id == $event->targetId && $owner->ControllerId != $event->playerId &&
                $this->shouldReactToEvent($event->theah, $event->sourceId, $event->abilityId))
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->characterTargetedEvent = clone $event;
                    unset($this->characterTargetedEvent->theah);
                    $this->beginHandThugPhase();
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->characterTargetedEvent = clone $event;
                    unset($this->characterTargetedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventChallengeIssued && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $source = $event->theah->getCardById($event->sourceId);
            $initiatingControllerId = $source ? $source->ControllerId : $event->playerId;
            // WHY: Do not gate on shouldReactToEvent / IAbilityThatTargetsCharacters.
            // Challenges always choose a defender. actHighDramaChallengeActionTechniqueActivated
            // overwrites TRANSITION_INTERNAL_ID with the Technique id before stIssueChallenge,
            // so abilityId is often no longer BasicChallenge / the issuing Action — same bug
            // Premonition fixed in journal 2026-09-05-07. Challenge redirects skip
            // isValidTargetForAbility (see performReaction), so no ability-id capture needed.
            if (($owner->Id == $event->challengerId || $owner->Id == $event->defenderId) && $owner->ControllerId != $initiatingControllerId)
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->clearSavedAbility();
                    $this->challengeIssuedEvent = clone $event;
                    unset($this->challengeIssuedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);
                    if ($owner->Id == $event->challengerId)
                    {
                        $this->isChallenger = true;
                    }

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->clearSavedAbility();
                    $this->challengeIssuedEvent = clone $event;
                    unset($this->challengeIssuedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);
                    if ($owner->Id == $event->challengerId)
                    {
                        $this->isChallenger = true;
                    }

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventCharacterIntervened && $this->isAvailable() && !$event->canceled)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner->Id == $event->newTargetId)
            {
                if ($this->skipNextEvent)
                {
                    $this->skipNextEvent = false;
                    $owner->IsUpdated = true;
                    return;
                }

                if ($this->thugsInHand($event->theah))
                {
                    $this->clearSavedAbility();
                    $this->characterIntervenedEvent = clone $event;
                    unset($this->characterIntervenedEvent->theah);
                    $this->beginHandThugPhase();                    
                    $owner->IsUpdated = true;

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
                else if ($this->thugsInPlay($event->theah))
                {
                    $this->clearSavedAbility();
                    $this->characterIntervenedEvent = clone $event;
                    unset($this->characterIntervenedEvent->theah);
                    $this->beginInPlayThugPhase();
                    $owner->IsUpdated = true;                        

                    $this->cancelHeldEvent($event);

                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }
    }

    private function releaseEvent(Game $game, int $characterId)
    {
        if ($this->engagedEvent)
        {
            $this->engagedEvent->cardId = $characterId;
            $game->theah->queueEvent($this->engagedEvent);
            $this->engagedEvent = null;
        }

        if ($this->engardedEvent)
        {
            $this->engardedEvent->cardId = $characterId;
            $game->theah->queueEvent($this->engardedEvent);
            $this->engardedEvent = null;
        }

        if ($this->cardMovingEvent)
        {
            $this->cardMovingEvent->cardId = $characterId;
            $game->theah->queueEvent($this->cardMovingEvent);
            $this->cardMovingEvent = null;
        }
        
        if ($this->characterWoundedEvent)
        {
            $this->characterWoundedEvent->characterId = $characterId;
            $game->theah->queueEvent($this->characterWoundedEvent);
            $this->characterWoundedEvent = null;
        }
        
        if ($this->characterHealedEvent)
        {
            $this->characterHealedEvent->characterId = $characterId;
            $game->theah->queueEvent($this->characterHealedEvent);
            $this->characterHealedEvent = null;
        }

        if ($this->characterTargetedEvent)
        {
            // WHY: Framework challenge pick syncs CHOSEN_TARGET from CharacterTargeted
            // in EventHub — set here too so mid-reaction globals match before re-queue.
            $game->globals->set(Game::CHOSEN_TARGET, $characterId);
            $this->characterTargetedEvent->targetId = $characterId;
            $game->theah->queueEvent($this->characterTargetedEvent);
            $this->characterTargetedEvent = null;
        }

        if ($this->challengeIssuedEvent)
        {
            if ($this->isChallenger)
            {
                $game->globals->set(GAME::CHOSEN_PERFORMER, $characterId);
                $this->challengeIssuedEvent->challengerId = $characterId;
            }
            else
            {
                $game->globals->set(GAME::CHOSEN_TARGET, $characterId);
                $this->challengeIssuedEvent->defenderId = $characterId;
            }
            $game->theah->queueEvent($this->challengeIssuedEvent);
            $this->isChallenger = false;
            $this->challengeIssuedEvent = null;
        }

        if ($this->characterIntervenedEvent)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $owner->removeCondition(Game::DUEL_DEFENDER);

            $thug = $game->theah->getCharacterById($characterId);
            $thug->addCondition(Game::DUEL_DEFENDER);
    
            $game->globals->set(GAME::CHOSEN_TARGET, $thug->Id);

            $this->characterIntervenedEvent->oldTargetId = $owner->Id;
            $this->characterIntervenedEvent->newTargetId = $thug->Id;
            $game->theah->queueEvent($this->characterIntervenedEvent);
            $this->characterIntervenedEvent = null;
        }
    }

    private function cancelEvents(Game $game, int $state = 0): void
    {
        // WHY: Capture before nulling. Unconditional CHALLENGE_CANCELLED (old behavior)
        // poisoned the next hub-exit challenge (Sanjay 03037, Move Along, etc.) at
        // stTechniqueAvailable — that gate reads the flag before stIssueChallenge
        // resets it. Same lesson as UL (01032) / Blood Like Winter (02048) /
        // Cross of the Martyrs (01053): only arm the flag when an in-flight
        // challenge is actually being aborted.
        // ChallengeIssued path normally releaseEvent's (never cancelEvents), but
        // keep the check for safety. CharacterTargeted during 4511 is the real
        // case — failed Thug redirect must skip technique like UL pay-to-cancel.
        $cancelsInFlightChallenge = $this->challengeIssuedEvent !== null;
        $targeted = $this->characterTargetedEvent;
        if ($targeted !== null)
        {
            Reaction_04058::restoreWoundAfterCancel($game->theah, $targeted->sourceId);
        }
        if (! $cancelsInFlightChallenge
            && $targeted !== null
            && $state === States::HIGH_DRAMA_CHALLENGE_ACTION_TARGET_CHOSEN_REACTIONS)
        {
            $chosenAction = (string) $game->globals->get(Game::CHOSEN_ACTION, '');
            if ($chosenAction !== '' && $targeted->abilityId === $chosenAction)
            {
                $cancelsInFlightChallenge = true;
            }
        }

        $this->engagedEvent = null;
        $this->engardedEvent = null;
        $this->cardMovingEvent = null;
        $this->characterWoundedEvent = null;
        $this->characterHealedEvent = null;
        $this->characterTargetedEvent = null;
        $this->isChallenger = false;
        $this->challengeIssuedEvent = null;
        $this->characterIntervenedEvent = null;
        $this->clearSavedAbility();

        if ($cancelsInFlightChallenge)
        {
            $game->globals->set(Game::CHALLENGE_CANCELLED, true);
        }

        // WHY: Torvo's accept/decline (02034_2) is emitted only if CharacterTargeted
        // survives. Failed Thug redirect (Combat < 2) drops the held event with no
        // re-queue — nothing else ActionResolves and High Drama would hang. Same
        // special-case shape as UL → Action_01078 (Defending Honor) outside 4511.
        // Do not generalize: Giacinto/Sibella may already have queued unbatched
        // ActionResolved before we canceled (city order) → double resolve.
        if ($targeted !== null
            && ! $cancelsInFlightChallenge
            && $state !== States::HIGH_DRAMA_CHALLENGE_ACTION_TARGET_CHOSEN_REACTIONS)
        {
            $source = $game->theah->getCardById($targeted->sourceId);
            $ability = $source?->getAbilityById($targeted->abilityId);
            if ($ability instanceof Action_02034)
            {
                $playerId = ($source->ControllerId) ? (int) $source->ControllerId : (int) $targeted->playerId;
                $game->theah->queueEvent(EventFactory::createActionResolvedEvent($playerId));
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        // WHY: These phases are mutually exclusive. Separate `if`s used to fall through
        // so clicking `moveHome` while a stale inHandThug/inPlayThug flag was still set
        // treated "moveHome" as a card id (SQL: WHERE card_id = moveHome).
        if ($this->moveHome)
        {
            if ($reactionId != 'decline')
            {
                $owner = $this->getOwningCharacter($game->theah);
                $event = EventFactory::createCardMovingEvent($owner->ControllerId, $owner->Id, $owner->Location, Game::LOCATION_PLAYER_HOME, $engage=false, $owner->Id);
                $game->theah->queueEvent($event);

                $owner->IsUpdated = true;
            }

            $this->clearPhaseFlags();
            $this->setUsed($game->theah, true);
        }
        else if ($this->inPlayThug)
        {
            if ($reactionId != 'decline')
            {
                $owner = $this->getOwningCharacter($game->theah);
                $characterId = (int) str_replace("putIntoPlay-", "", $reactionId);
                $character = $game->theah->getCharacterById($characterId);

                $game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} used Reaction to use ${character_inject_code} (same location) as the new target.'), [
                    "reaction_inject_code" => $owner->getInjectCode(),
                    "player_name" => $game->getPlayerNameById($owner->ControllerId),
                    "character_inject_code" => $character->getInjectCode(),
                ]);

                $thugWasTargeted = false;
                // WHY: Challenge + Intervene + CardMoving redirects skip isValidTargetForAbility.
                // (1) Technique activation often leaves abilityId as a Technique so
                // loadAbility is null.
                // (2) Move-then-challenge Actions (Valeri) validate adjacent (pre-move),
                // but by EventChallengeIssued the challenger is already at the defender's
                // location — adjacent check would falsely reject the Thug.
                // (3) Move-both Actions (Giacinto 04032) queue performer move before the
                // target's CardMoving. By the time Vittoria redirects, Giacinto has left —
                // "same location as Giacinto" fails and the Thug never inherits the move.
                // (4) Intervened must sit with ChallengeIssued — it never calls
                // shouldReactToEvent; a leftover savedAbilityId from an earlier wound
                // would otherwise re-validate and cancelEvents-drop the intervene.
                // inPlayThug buttons already restrict to Thugs at Vittoria's location; the
                // held CardMoving already carries the committed destination.
                if ($this->challengeIssuedEvent || $this->cardMovingEvent || $this->characterIntervenedEvent)
                {
                    $this->releaseEvent($game, $characterId);
                    $thugWasTargeted = true;
                }
                else
                {
                    $ability = $this->loadAbility($game->theah);
                    if ($ability)
                    {
                        [$isValid, ] = $ability->isValidTargetForAbility($game, $character);
                        if ($isValid)
                        {
                            $this->releaseEvent($game, $characterId);
                            $thugWasTargeted = true;
                        }
                        else
                        {
                            $game->notify->all("message", clienttranslate('${character_inject_code} is not a valid target for the ability. The ability has been canceled.'), [
                                "character_inject_code" => $character->getInjectCode(),
                            ]);
                            $this->cancelEvents($game, $state);
                        }
                    }
                    else
                    {
                        $this->cancelEvents($game, $state);
                    }
                }

                $owner->IsUpdated = true;

                if ($thugWasTargeted)
                {
                    if (! $owner->hasCondition(Game::HARPOON_CONDITION)
                        && ! $owner->hasCondition(Game::SHACKLES_CONDITION))
                    {
                        $this->beginMoveHomePhase();
                        $transitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                        $game->theah->queueEvent($transitionEvent);
                    }
                    else
                    {
                        $this->clearPhaseFlags();
                        $this->setUsed($game->theah, true);
                    }
                }
                else
                {
                    $this->clearPhaseFlags();
                    $this->setUsed($game->theah, true);
                }
            }

            if ($reactionId == 'decline')
            {
                // WHY: Decline is not a use — Maryam Reaction_02016 / UL Pass / Gary Pass.
                // Flintlock engage-or-wound → CardEngaged offer → Decline used to setUsed
                // and lock the reaction for the rest of the day.
                $owner = $this->getOwningCharacter($game->theah);
                $this->releaseEvent($game, $owner->Id);
                $this->clearPhaseFlags();
                $this->skipNextEvent = true;
                $owner->IsUpdated = true;
            }
        }
        else if ($this->inHandThug)
        {
            if ($reactionId != 'decline')
            {
                $owner = $this->getOwningCharacter($game->theah);
                $characterId = (int) str_replace("putIntoPlay-", "", $reactionId);
                $character = $game->theah->getCharacterById($characterId);
                $musterEvent = EventFactory::createCharacterMusteredEvent($owner->ControllerId, $characterId, $owner->Location);
                $game->theah->queueEvent($musterEvent);

                $game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} used Reaction to put ${character_inject_code} into play.'), [
                    "reaction_inject_code" => $owner->getInjectCode(),
                    "player_name" => $game->getPlayerNameById($owner->ControllerId),
                    "character_inject_code" => $character->getInjectCode(),
                ]);

                $this->beginInPlayThugPhase();
                $owner->IsUpdated = true;

                $transitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                $game->theah->queueEvent($transitionEvent);

            }

            if ($reactionId == 'decline')
            {
                $owner = $this->getOwningCharacter($game->theah);
                $owner->IsUpdated = true;

                $characters = $game->theah->getCharactersAtLocation($owner->Location);
                $characters = array_filter($characters, fn($character) => $character->ControllerId == $owner->ControllerId && $character->hasTrait("Thug", $owner));
                if (count($characters) > 0)
                {
                    $this->beginInPlayThugPhase();
                    $transitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $game->theah->queueEvent($transitionEvent);
                }
                else
                {
                    // WHY: Do not set inPlayThug before this check — that leaked true when
                    // there were no location Thugs, survived dusk Used-reset, and poisoned
                    // the next day's hand-muster UI (inPlayThug path + hand buttons).
                    // Decline is not a use (Maryam 02016) — keep Available for later targets.
                    $this->clearPhaseFlags();
                    $this->releaseEvent($game, $owner->Id);
                    $this->skipNextEvent = true;
                }
            }
        }

        $game->gamestate->nextState("done");
    }
}