<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Events;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_02055 extends Technique
{
    /**
     * Techniques that cannot be copied by Dame of Swords on a Challenge:
     * - Reduces Parry, Thrust, or Riposte as a cost (left of •) — rule: cannot be used on a Challenge.
     * - "At the end of your round", combat-card-only, or does not affect the defending character's state.
     * - Parry / Riposte only (no Challenge effect).
     */
    private const CHALLENGE_EXCLUDED_TECHNIQUES = [
        // Cost reduces Parry, Thrust, or Riposte (left of •)
        'Technique_01050',
        'Technique_01093',
        'Technique_01101',
        'Technique_03039',

        // "At the end of your round", combat-card-only, or duel-only interaction
        'Technique_01036',
        'Technique_01063',
        'Technique_01063Swap',
        'Technique_01096',
        'Technique_02003',
        'Technique_02006',
        'Technique_02012',
        'Technique_02043a',
        'Technique_03004',
        'Technique_03043',
        'Technique_03051',
        'Technique_03052',
        'Technique_04016',
        'Technique_04021a',

        // Parry / Riposte only (no Challenge effect)
        'Technique_PlusOneParry',
        'Technique_PlusOneRiposte',
        'Technique_01047',
        'Technique_01196',
        'Technique_02011',
        'Technique_02021',
        'Technique_02034',
        'Technique_02056',
        'Technique_03025a',
        'Technique_03049',
        'Technique_03050',
        'Technique_04026',
        'Technique_04054b',
        'Technique_04055a',
        'Technique_04055b',
        'Technique_05Cooper',
        'Technique_05Cooper41',
        'Technique_05Corncob',
        'Technique_05DabneyUS01',
        'Technique_05Excalibur',
    ];

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Copy a Technique from your participant");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $attachment = $this->getOwningAttachment($theah);
        if ($attachment === null || ! $attachment->isAttached())
        {
            return false;
        }

        $host = $this->getOwningCharacter($theah);
        if ($host === null || $playerId != $host->ControllerId)
        {
            return false;
        }

        // WHY: Challenge activation has no duel round actor — only gate actor==host
        // when IN_DUEL. Outside duel (challenge TechniqueAvailable), performer is
        // already the host via getAvailableCharacterTechniques (04001 / 05GaryFlipped).
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $actor->Id !== $host->Id)
            {
                return false;
            }
        }

        return count($this->getAvailableTechniques($theah)) > 0;
    }

    /**
     * Participant whose techniques Dame can copy: duel actor, or the equipped host
     * during challenge (no duel round yet).
     */
    private function getParticipant(Theah $theah): ?Character
    {
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            return $theah->getDuelRoundActor();
        }

        return $this->getOwningCharacter($theah);
    }

    private function getAvailableTechniques(Theah $theah): array
    {
        $actor = $this->getParticipant($theah);
        if ($actor === null)
        {
            return [];
        }

        $inDuel = (bool) $theah->game->globals->get(Game::IN_DUEL, false);
        $techniquesArray = [];

        // WHY not isAvailableToPlayer: Dame copies effects only — source costs /
        // prerequisites (e.g. Kaspar Technique_03014 needing Eisenfaust) do not
        // gate what can be copied. Same shape as Technique_03051.
        // On a Challenge, filter out techniques that cannot be used on a Challenge
        // (cost reduces R/P/T, end-of-round / combat-card-only, Parry/Riposte-only).
        if ($actor instanceof IHasTechniques)
        {
            foreach ($actor->getTechniques() as $t)
            {
                if ($this->isCopyableTechnique($t, $inDuel, $theah, $actor))
                {
                    $techniquesArray[] = $t;
                }
            }
        }

        foreach ($actor->Attachments as $attachmentId)
        {
            $attachment = $theah->getAttachmentById($attachmentId);
            if ($attachment instanceof IHasTechniques)
            {
                foreach ($attachment->getTechniques() as $t)
                {
                    if ($this->isCopyableTechnique($t, $inDuel, $theah, $actor))
                    {
                        $techniquesArray[] = $t;
                    }
                }
            }
        }

        return $techniquesArray;
    }

    private function isCopyableTechnique(Technique $technique, bool $inDuel, Theah $theah, Character $actor): bool
    {
        if ($technique->Id === $this->Id || $technique->ClassId === 'Technique_02055')
        {
            return false;
        }

        if ($technique->IsTemporaryCopy)
        {
            return false;
        }

        if (! $inDuel)
        {
            if (in_array($technique->ClassId, self::CHALLENGE_EXCLUDED_TECHNIQUES, true))
            {
                return false;
            }

            // WHY: 02043b's printed effect requires choosing a Flourish in discard;
            // hide it on Challenge when none exists so Dame isn't offered as a no-op sink.
            if ($technique instanceof Technique_02043b
                && ! $technique->hasFlourishesInDiscard($theah, $actor->ControllerId))
            {
                return false;
            }
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // WHY: Heal stuck Used on re-equip. getTechniquesArray(mustBeAvailable) checks
        // isAvailable() before isAvailableToPlayer (short-circuit), so an availability
        // heal there never runs. Completed Dame resolve always sinks — equipped+Used
        // can only be the Faction-* DuelEnd-miss leftover.
        if ($event instanceof EventAttachmentEquipped
            && $event->attachmentId == $this->OwnerId
            && $this->Used)
        {
            $this->Used = false;
            $owner = $this->getOwningCard($event->theah);
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            // WHY: Challenge Resolve runs before Accept/Refuse. Copy/sink are effects —
            // rulebook: do not resolve until accepted. Defer the picker to
            // EventGenerateChallengeThreat + CHALLENGE_ACCEPTED (02026 / 04001 shape).
            // In-duel Resolve is the real effect timing.
            if ($event->inDuel)
            {
                $this->queueCopyChooser($event->theah);
            }
        }

        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            // WHY: GENERATE_THREAT also runs on Refuse (wound threat). Intervene sets
            // CHALLENGE_ACCEPTED without EventChallengeAccepted. Gate so Refuse never
            // prompts copy/sink; Accept/Intervene get the picker from GENERATE_THREAT_EVENTS.
            // WHY !preview: Accept args dry-run must not queue the copy UI.
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $this->queueCopyChooser($event->theah);
            }
        }

        // EventTechniqueCanceled handler not needed
    }

    private function queueCopyChooser(Theah $theah): void
    {
        $owner = $this->getOwningCard($theah);
        if ($owner === null)
        {
            return;
        }

        $transition = EventFactory::createTechniqueTransitionEvent(
            $owner->ControllerId,
            $owner->Id,
            "02055",
            $this->Id
        );
        $theah->queueEvent($transition);
    }

    public function getArgsFromTechnique(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromTechnique($game, $state, $stateName);

        // WHY: Same picker for challenge Resolve and duel Choose — dual hub routing
        // (pattern-e) shares args; copy list uses getParticipant (host on challenge).
        if ($state == States::DUEL_CHOOSE_TECHNIQUE_02055
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055)
        {
            $techniquesArray = $this->getAvailableTechniques($game->theah);

            $args['techniques'] = array_map(fn($t) => $t->getPropertyArray($game), $techniquesArray);
        }

        return $args;
    }

    public function actFromTechniqueWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromTechniqueWithIds($game, $state, $stateName, $ids);

        if ($state != States::DUEL_CHOOSE_TECHNIQUE_02055
            && $state != States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055)
        {
            return;
        }

        $id = $ids[0];
        $owner = $this->getOwningCard($game->theah);
        $inDuel = $state == States::DUEL_CHOOSE_TECHNIQUE_02055;
        $actor = $inDuel
            ? $game->theah->getDuelRoundActor()
            : $this->getOwningCharacter($game->theah);
        $technique = $game->theah->getTechniqueById($id);
        $copy = clone $technique;
        $copy->setOwnerId($actor->Id);
        $copy->Id = $actor->Id . "_copy_" . $copy->ClassId;
        $copy->IsTemporaryCopy = true;

        if ($actor instanceof IHasTechniques) $actor->addTechnique($copy, $game, $notify = false);

        $owner->IsUpdated = true;

        $game->globals->set(Game::CHOSEN_TECHNIQUE, $copy->Id);
        $game->globals->set(Game::CHOSEN_TECHNIQUE_IS_MAIN, false);
        $game->globals->set(Game::TRANSITION_INTERNAL_ID, $copy->Id);

        // WHY: Challenge has no duel participants yet — adversary is CHOSEN_TARGET
        // (stHighDramaChallengeActionGenerateThreat). getDuelOpponentId fatals there.
        $adversaryId = $inDuel
            ? $game->theah->getDuelOpponentId($actor->Id)
            : (int) $game->globals->get(Game::CHOSEN_TARGET, 0);

        $activateEvent = EventFactory::createTechniqueActivatedEvent($actor->ControllerId, $owner->Id, $copy->Id, $copied = true);
        $game->theah->eventCheck($activateEvent);
        $game->theah->queueEvent($activateEvent);

        $resolveEvent = EventFactory::createResolveTechniqueEvent($actor->ControllerId, $actor->Id, $adversaryId, $copy->Id);
        // WHY: Default inDuel=true. Challenge copy resolve stays false so copied
        // techniques that defer interactive effects (02026 / 04001) wait for their
        // own GenerateChallengeThreat pass (re-queued below with the copy Id).
        if (! $inDuel)
        {
            $resolveEvent->inDuel = false;
        }
        $game->theah->eventCheck($resolveEvent);
        $game->theah->queueEvent($resolveEvent);

        // WHY: Duel applies thrust via CalculateTechniqueValues. Challenge already
        // ran GENERATE_THREAT with Dame's Id (base stat only). Re-queue effects-only
        // GenerateChallengeThreat for the copy so +Thrust / deferred choosers apply
        // without double-counting Combat (Katain Reaction_02011 shape).
        if ($inDuel)
        {
            $threatEvent = EventFactory::createDuelCalculateTechniqueValuesEvent($actor->Id, $adversaryId, $copy->Id);
            $game->theah->eventCheck($threatEvent);
            $game->theah->queueEvent($threatEvent);
        }
        else
        {
            $threatEvent = $game->theah->createEvent(Events::GenerateChallengeThreat);
            if ($threatEvent instanceof EventGenerateChallengeThreat)
            {
                $threatEvent->actorId = $actor->Id;
                $threatEvent->adversaryId = $adversaryId;
                $threatEvent->techniqueId = $copy->Id;
                $threatEvent->statUsed = $game->globals->get(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
                $threatEvent->actorThreat = (int) $game->globals->get(Game::CHALLENGER_THREAT, 0);
                $threatEvent->adversaryThreat = (int) $game->globals->get(Game::DEFENDER_THREAT, 0);
                $threatEvent->adversaryThreatIsLethal = (bool) $game->globals->get(Game::DEFENDER_THREAT_IS_LETHAL, false);
                $threatEvent->skipBaseStatThreat = true;
            }
            $game->theah->eventCheck($threatEvent);
            $game->theah->queueEvent($threatEvent);
        }

        // Sink Dame of Swords: unequip, remove from UI, and put at bottom of faction deck
        $character = $this->getOwningCharacter($game->theah);
        if ($character)
        {
            // WHY: Technique Used clears on EventDuelEnd (ResetOnDayEnd=false).
            // Faction decks are omitted from buildCity(), so DuelEnd never reaches
            // a sunk Dame — Used would stick on redraw/re-equip. Soft-clear before
            // sink (no setUsed/TechniqueUsed notify) so the deck copy is clean.
            // Challenge Refuse also never fires DuelEnd; same soft-clear applies.
            $this->Used = false;
            $owner->IsUpdated = true;

            $unequipEvent = EventFactory::createAttachmentUnequippedEvent($owner->ControllerId, $character->Id, $owner->Id);
            $game->theah->queueEvent($unequipEvent);

            $removedEvent = EventFactory::createCardRemovedFromPlayEvent($owner->ControllerId, $owner->Id, $owner->Location);
            $game->theah->queueEvent($removedEvent);

            $sinkEvent = EventFactory::createCardAddedToFactionDeckEvent($owner->OwnerId, $owner->Id, false);
            $game->theah->queueEvent($sinkEvent);
        }

        if ($inDuel)
        {
            $game->gamestate->nextState("cardChosen");
        }
        else
        {
            // WHY: Challenge picker fires after Accept from GENERATE_THREAT_EVENTS —
            // return there so threat resolution / duel start can finish (02026 shape).
            $game->gamestate->nextState();
        }
    }
}
