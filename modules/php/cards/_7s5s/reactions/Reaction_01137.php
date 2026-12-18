<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01137 extends RiskReaction
{
    /**
     * WHY array (not single TargetCharacterId): two enemies leaving the same city
     * location each queue a reaction transition. A single field was overwritten by the
     * second mover, so the first prompt wound the wrong character. Mirror Eko
     * (Reaction_01182 TargetCharacterIds).
     *
     * @var list<array{from: string, to: string, targetId: int}>
     */
    public array $PendingMoves = [];

    private int $TargetCharacterId;
    private string $ToLocation;
    private int $FollowCharacterId;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Follow Enemy Character and Wound Them");
        $this->PendingMoves = [];
        $this->ToLocation = "";
        $this->TargetCharacterId = 0;
        $this->FollowCharacterId = 0;
    }
    
    public function getReactionDescription(Theah $theah): string
    {
        return parent::getReactionDescription($theah) . $theah->game->translate('${you} may follow enemy Character to new Location and Wound Them: ');
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $owner = $this->getOwningCard($theah);
        $fromLocation = $this->PendingMoves[0]['from'] ?? '';
        if ($fromLocation != "")
        {
            $charactersAtLocation = $theah->getCharactersAtLocationByPlayerId($fromLocation, $owner->ControllerId);
            foreach ($charactersAtLocation as $character)
            {
                $array[] = $this->createButtonProperty($theah->game, sprintf($theah->game->translate('Follow with %s'), $character->Name), "follow-{$character->Id}");
            }     
        }

        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Pass'), 'pass');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventCardMoved && $this->isAvailable())
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner->Location == Game::LOCATION_HAND)
            {
                $card = $event->theah->getCardById($event->cardId);

                $charactersAtLocation = $event->theah->getCharactersAtLocationByPlayerId($event->fromLocation, $owner->ControllerId);
                if ($card->ControllerId != $owner->ControllerId 
                && $event->fromLocation != Game::LOCATION_PLAYER_HOME 
                && $event->toLocation != Game::LOCATION_PLAYER_HOME 
                && count($charactersAtLocation) > 0)
                {
                    $this->PendingMoves[] = [
                        'from' => $event->fromLocation,
                        'to' => $event->toLocation,
                        'targetId' => $event->cardId,
                    ];
                    $owner->IsUpdated = true;
    
                    $reactionTransitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                    $event->theah->queueEvent($reactionTransitionEvent);
                }
            }
        }

        if ($event instanceof EventRiskReactionTriggered && $event->internalId == $this->Id)
        {
            $game = $event->theah->game;
            $owner = $this->getOwningCard($game->theah);

            $character = $game->theah->getCardById($this->FollowCharacterId);
            $target = $game->theah->getCardById($this->TargetCharacterId);

            $cannotMove = $character->hasCondition(Game::HARPOON_CONDITION)
                || $character->hasCondition(Game::SHACKLES_CONDITION);

            if (! $cannotMove)
            {
                $moveEvent = EventFactory::createCardMovingEvent($owner->ControllerId, $this->FollowCharacterId, $character->Location, $this->ToLocation, false, $owner->Id, $this->Id);
                $game->theah->queueEvent($moveEvent);
            }

            $woundEvent = EventFactory::createCharacterBeingWoundedEvent($this->TargetCharacterId, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
            $game->theah->queueEvent($woundEvent);

            if ($cannotMove)
            {
                $game->notify->all("message", clienttranslate('${card_inject_code}: ${character_name} cannot move, but wounds ${target_name}'), [
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'character_name' => $character->getInjectCode(),
                    'target_name' => $target->getInjectCode(),
                ]);
            }
            else
            {
                $game->notify->all("message", clienttranslate('${card_inject_code}: ${character_name} follows ${target_name} to ${location} and wounds them'), [
                    'card_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'character_name' => $character->getInjectCode(),
                    'location' => $this->ToLocation,
                    'target_name' => $target->getInjectCode(),
                ]);
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId != "pass")
        {
            $owner = $this->getOwningCard($game->theah);

            // Stick the current pending move before clearing — Effect runs later on
            // EventRiskReactionTriggered after pay (and after sibling prompts are gone).
            $pending = array_shift($this->PendingMoves) ?? ['from' => '', 'to' => '', 'targetId' => 0];
            $this->PendingMoves = [];
            $this->TargetCharacterId = (int)$pending['targetId'];
            $this->ToLocation = (string)$pending['to'];
            $this->FollowCharacterId = (int)str_replace("follow-", "", $reactionId);
            $owner->IsUpdated = true;

            // WHY before pay (Sea Legs Reaction_01173): two enemy moves mark both
            // transitions runImmediately via releaseHandReactionsFromOnePlayer. Without
            // setUsed here, the second prompt opens before pay — same Risk offered twice.
            // deleteTransitionEvents is belt-and-suspenders (Reaction_01182 / Reaction_01015).
            $this->setUsed($game->theah, true);
            $game->theah->deleteTransitionEvents($this->Id);

            $event = EventFactory::createReactionPayTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
            $game->theah->queueEvent($event);

            $event = EventFactory::createEnteringPayStateEvent($owner->ControllerId, $owner->Id, Game::PAY_STATE_IN_HAND_REACTION, $this->Id);
            $game->theah->queueEvent($event);
        }
        else
        {
            // WHY shift only: pass leaves the card in hand so a later queued leave
            // (or a second copy) can still fire. Same discipline as Reaction_01182.
            array_shift($this->PendingMoves);
            $owner = $this->getOwningCard($game->theah);
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState("done");
    }
}
