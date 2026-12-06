<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\AttachmentReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Snek extends AttachmentReaction
{
    // WHY public: match Reaction_01047 / 01146b — nested reaction state must survive serialize/DB.
    public string $TechniqueId = '';
    public string $ManeuverId = '';

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Cancel Adversary's Maneuver or Technique";
    }

    public function getReactionDescription(Theah $theah): string
    {
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return parent::getReactionDescription($theah)
            . '${you} may wound the equipped character to cancel the adversary\'s Maneuver or Technique: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $text = $this->ManeuverId != '' ? 'Cancel Maneuver' : 'Cancel Technique';
        $array[] = $this->createButtonProperty($theah->game, $text, 'cancel');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');

        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (! $this->isAvailable())
        {
            return;
        }

        if (! $this->ownerIsAttached($event->theah))
        {
            return;
        }

        if (! $event->theah->game->globals->get(Game::IN_DUEL, false))
        {
            return;
        }

        $owner = $this->getOwningAttachment($event->theah);
        if ($owner === null)
        {
            return;
        }

        if ($event instanceof EventTechniqueActivated)
        {
            if (! $this->isAdversaryActivating($event->theah, $event->playerId))
            {
                return;
            }

            $this->TechniqueId = $event->techniqueId;
            $this->ManeuverId = '';
            $this->queueOffer($event, $owner);
            return;
        }

        if ($event instanceof EventManeuverActivated)
        {
            if (! $this->isAdversaryActivating($event->theah, $event->playerId))
            {
                return;
            }

            $this->ManeuverId = $event->maneuverId;
            $this->TechniqueId = '';
            $this->queueOffer($event, $owner);
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningAttachment($game->theah);

        if ($reactionId === 'cancel')
        {
            if ($owner === null)
            {
                $game->gamestate->nextState("done");
                return;
            }

            $owningCharacter = $this->getOwningCharacter($game->theah);
            if ($owningCharacter instanceof Character)
            {
                // WHY: Cost left of • — wound equipped character first (Clap / Daniella 03013).
                // sourceId = attachment (attachment-hosted reaction). No survivability gate.
                $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                    $owningCharacter->Id,
                    $owner->Id,
                    1,
                    $owner->getInjectCode(),
                    $this->Id
                );
                $game->theah->queueEvent($woundEvent);
            }

            if ($this->TechniqueId != '')
            {
                $technique = $game->theah->getTechniqueById($this->TechniqueId);
                $game->notify->all('message', '${card_inject_code}: ${player_name} wounded the equipped character to cancel Technique: [${technique}]', [
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'technique' => $technique ? $technique->Name : $this->TechniqueId,
                ]);

                // WHY: Read before delete — canceling effects still consumes the main
                // Technique slot (same path as Reaction_01146b / LTSSD).
                $wasMain = (bool) $game->globals->get(Game::CHOSEN_TECHNIQUE_IS_MAIN, false);
                $game->globals->delete(Game::CHOSEN_TECHNIQUE);
                $game->globals->delete(Game::CHOSEN_TECHNIQUE_IS_MAIN);
                $game->theah->deleteTechniqueEvents($this->TechniqueId);

                $canceledEvent = EventFactory::createTechniqueCanceledEvent(
                    $owner->ControllerId,
                    $this->TechniqueId,
                    $wasMain
                );
                $game->theah->queueEvent($canceledEvent);

                $this->TechniqueId = '';
            }

            if ($this->ManeuverId != '')
            {
                $maneuver = $game->theah->getManeuverById($this->ManeuverId);
                $game->notify->all('message', '${card_inject_code}: ${player_name} wounded the equipped character to cancel Maneuver: [${maneuver}]', [
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'maneuver' => $maneuver ? $maneuver->Name : $this->ManeuverId,
                ]);

                $game->globals->delete(Game::CHOSEN_MANEUVER);
                $game->theah->deleteManeuverEvents($this->ManeuverId);

                $canceledEvent = EventFactory::createManeuverCanceledEvent($owner->ControllerId, $this->ManeuverId);
                $game->theah->queueEvent($canceledEvent);

                $this->ManeuverId = '';
            }

            $this->setUsed($game->theah, true);
            $owner->IsUpdated = true;
        }

        if ($reactionId === 'pass')
        {
            $this->TechniqueId = '';
            $this->ManeuverId = '';
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }
        }

        $game->gamestate->nextState("done");
    }

    private function isAdversaryActivating(Theah $theah, int $activatingPlayerId): bool
    {
        $owningCharacter = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($owningCharacter === null || $actor === null)
        {
            return false;
        }

        // WHY: equipped participant must be the actor's duel adversary; activator must be the actor's controller.
        // Reaction_01047 compared ControllerId to character ids — that mixes id spaces; do not copy it.
        $adversaryId = $theah->getDuelOpponentId($actor->Id);
        if ($owningCharacter->Id != $adversaryId)
        {
            return false;
        }

        return $activatingPlayerId == $actor->ControllerId;
    }

    private function queueOffer(Event $event, Card $owner): void
    {
        $owner->IsUpdated = true;

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        // WHY: HIGH_PRIORITY so this interrupt runs before MEDIUM-priority ResolveTechnique/ResolveManeuver events
        $transition->priority = Event::HIGH_PRIORITY;
        $event->theah->queueEvent($transition);
    }
}
