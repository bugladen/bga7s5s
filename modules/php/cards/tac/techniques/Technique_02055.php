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
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_02055 extends Technique
{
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

        $techniquesArray = [];

        // WHY not isAvailableToPlayer: Dame copies effects only — source costs /
        // prerequisites (e.g. Kaspar Technique_03014 needing Eisenfaust) do not
        // gate what can be copied. Same shape as Technique_03051.
        if ($actor instanceof IHasTechniques)
        {
            foreach ($actor->getTechniques() as $t)
            {
                if ($this->isCopyableTechnique($t))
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
                    if ($this->isCopyableTechnique($t))
                    {
                        $techniquesArray[] = $t;
                    }
                }
            }
        }

        return $techniquesArray;
    }

    private function isCopyableTechnique(Technique $technique): bool
    {
        if ($technique->Id === $this->Id || $technique->ClassId === 'Technique_02055')
        {
            return false;
        }

        if ($technique->IsTemporaryCopy)
        {
            return false;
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
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTechniqueTransitionEvent($owner->ControllerId, $owner->Id, "02055", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // EventTechniqueCanceled handler not needed        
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
        // (stHighDramaChallengeActionResolveTechnique). getDuelOpponentId fatals there.
        $adversaryId = $inDuel
            ? $game->theah->getDuelOpponentId($actor->Id)
            : (int) $game->globals->get(Game::CHOSEN_TARGET, 0);

        $activateEvent = EventFactory::createTechniqueActivatedEvent($actor->ControllerId, $owner->Id, $copy->Id, $copied = true);
        $game->theah->eventCheck($activateEvent);
        $game->theah->queueEvent($activateEvent);

        $resolveEvent = EventFactory::createResolveTechniqueEvent($actor->ControllerId, $actor->Id, $adversaryId, $copy->Id);
        // WHY: Default inDuel=true. Challenge Resolve must stay false so copied
        // techniques that defer interactive effects (02026 / 04001) wait for
        // GENERATE_THREAT + CHALLENGE_ACCEPTED instead of firing before Accept.
        if (! $inDuel)
        {
            $resolveEvent->inDuel = false;
        }
        $game->theah->eventCheck($resolveEvent);
        $game->theah->queueEvent($resolveEvent);

        // WHY: Duel applies thrust via CalculateTechniqueValues. Challenge leaves
        // CHOSEN_TECHNIQUE as the copy; GENERATE_THREAT later reads that Id so the
        // copy's EventGenerateChallengeThreat handler adds Threat (01011 shape).
        if ($inDuel)
        {
            $threatEvent = EventFactory::createDuelCalculateTechniqueValuesEvent($actor->Id, $adversaryId, $copy->Id);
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
            // WHY: Challenge state has a sole empty transition back to
            // RESOLVE_TECHNIQUE_EVENTS (05GaryFlipped shape).
            $game->gamestate->nextState();
        }
    }
}
