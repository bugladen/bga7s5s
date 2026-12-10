<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01182 extends CardReaction
{
    public array $TargetCharacterIds = [];

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate('Wound Character');
    }

    /**
     * WHY: With several enemies leaving at once (Dusk) Eko has one queued trigger per enemy, all
     * sharing this reaction's internal id. Each trigger carries its enemy as the transition's
     * contextId; resolving the prompt for trigger #2 must target THAT enemy, not whichever is
     * first in TargetCharacterIds (the old shift-the-front behavior wounded/described the wrong one
     * whenever the First Player ordered the triggers differently from the queue).
     */
    private function getCurrentTargetId(Game $game): int
    {
        $contextId = 0;
        if ((string)$game->globals->get(Game::TRANSITION_INTERNAL_ID, '') === $this->Id)
        {
            $contextId = (int)$game->globals->get(Game::TRANSITION_CONTEXT_ID, 0);
        }

        if ($contextId > 0 && in_array($contextId, $this->TargetCharacterIds, true))
        {
            return $contextId;
        }

        return (int)($this->TargetCharacterIds[0] ?? 0);
    }

    private function removeTarget(int $targetId): void
    {
        $index = array_search($targetId, $this->TargetCharacterIds, true);
        if ($index !== false)
        {
            array_splice($this->TargetCharacterIds, $index, 1);
        }
    }

    public function getChooseNextLabelDetail(Theah $theah, int $contextId): string
    {
        $character = $theah->getCharacterById($contextId);
        return $character ? sprintf($theah->game->translate('Wound %s'), $character->Name) : '';
    }

    public function getReactionDescription(Theah $theah): string
    {
        $character = $theah->getCharacterById($this->getCurrentTargetId($theah->game));
        $name = $character ? $character->Name : '';
        return parent::getReactionDescription($theah) . sprintf($theah->game->translate('${you} may choose to Wound %s leaving Eko\'s Location: '), $name);
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $character = $theah->getCharacterById($this->getCurrentTargetId($theah->game));
        $woundLabel = $character
            ? sprintf($theah->game->translate('Wound %s'), $character->Name)
            : $theah->game->translate('Wound Character');
        $array[] = $this->createButtonProperty($theah->game, $woundLabel, 'woundCharacter');
        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Pass'), 'pass');

        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventCardMoving && $this->isAvailable())
        {
            $ekko = $this->getOwningCharacter($event->theah);
            if ($ekko->isControlled())
            {
                $card = $event->theah->getCardById($event->cardId);

                if ($card instanceof Character && 
                    $event->theah->cardInCity($ekko) &&
                    $ekko->ControllerId != $card->ControllerId && 
                    $ekko->Location == $event->fromLocation)
                {
                    $this->TargetCharacterIds[] = $event->cardId;
                    $ekko->IsUpdated = true;
                    // WHY contextId = the leaving enemy: tells the triggers apart in the
                    // order-choose screen and binds each prompt to its own enemy.
                    $transition = EventFactory::createReactionTransitionEvent($ekko->ControllerId, $ekko->Id, $this->Id, $event->cardId);
                    $event->queueEvent($transition);
                }
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId == 'woundCharacter')
        {
            $targetId = $this->getCurrentTargetId($game);
            $this->TargetCharacterIds = [];

            $ekko = $this->getOwningCard($game->theah);
            $woundEvent = EventFactory::createCharacterBeingWoundedEvent($targetId, $ekko->Id, 1, $ekko->getInjectCode(), $this->Id);
            $game->theah->queueEvent($woundEvent);

            $game->theah->deleteTransitionEvents($this->Id);
            $ekko->IsUpdated = true;
            $this->setUsed($game->theah, true);
        }

        if ($reactionId == 'pass')
        {
            $this->removeTarget($this->getCurrentTargetId($game));
            $ekko = $this->getOwningCard($game->theah);
            $ekko->IsUpdated = true;
        }

        $game->gamestate->nextState("done");        
    }

}