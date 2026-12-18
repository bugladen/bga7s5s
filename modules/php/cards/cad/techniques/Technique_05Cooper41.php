<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_05Cooper41 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = "Move a wound to your Red Hand • +1 Riposte";
    }

    /**
     * Controlled Red Hands at Owner's location that can receive the moved wound.
     * Source is always Vissenta, so she is excluded even if she somehow matched the trait.
     *
     * @return \Bga\Games\SeventhSeaCityOfFiveSails\cards\Character[]
     */
    private function getEligibleRedHands(Theah $theah): array
    {
        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return [];
        }

        $characters = $theah->getCharactersAtLocationByPlayerId($owner->Location, $owner->ControllerId);
        $characters = array_filter(
            $characters,
            // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
            fn($character) => $character->Id != $owner->Id && $character->hasTrait("Red Hand", $owner)
        );

        return array_values($characters);
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($actor === null || $owner === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

        // WHY: Move requires a wound on Vissenta and a Red Hand destination.
        if ($owner->Wounds <= 0)
        {
            return false;
        }

        return count($this->getEligibleRedHands($theah)) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        // WHY: Duel-only transition — Dame of Swords copies on Challenge run with inDuel=false at 4580.
        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id && $event->inDuel)
        {
            $owner = $this->getOwningCard($event->theah);
            // WHY: createTechniqueTransitionEvent (HIGHEST_PRIORITY) so the Red Hand
            // picker finishes before EventDuelCalculateTechniqueValues reads +1 Riposte.
            $transition = EventFactory::createTechniqueTransitionEvent(
                $owner->ControllerId,
                $owner->Id,
                "05Cooper41",
                $this->Id
            );
            $event->theah->queueEvent($transition);
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $event->riposte += 1;
            $event->explanations[] = sprintf(
                "%s: Technique [%s] adds 1 Riposte.",
                $owner->getInjectCode(),
                $this->Name
            );
            $this->setUsed($event->theah, true);
        }
    }

    public function getArgsFromTechnique(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromTechnique($game, $state, $stateName);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_05COOPER41)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $args["performerId"] = $owner->Id;
            $args["ids"] = array_map(
                fn($character) => $character->Id,
                $this->getEligibleRedHands($game->theah)
            );
        }

        return $args;
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_05COOPER41)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $character = $game->theah->getCharacterById($id);
            if ($character === null)
            {
                throw new UserException("Character not found");
            }

            if ($character->Id == $owner->Id)
            {
                throw new UserException("You must choose a different character.");
            }

            if ($character->ControllerId != $owner->ControllerId)
            {
                throw new UserException("Character is not controlled by you.");
            }

            if ($character->Location != $owner->Location)
            {
                throw new UserException(sprintf(
                    "Character is not at the same location as %s.",
                    $owner->Name
                ));
            }

            if (! $character->hasTrait("Red Hand", $owner))
            {
                throw new UserException("Character must be a Red Hand.");
            }

            if ($owner->Wounds <= 0)
            {
                throw new UserException(sprintf("%s has no wound to move.", $owner->Name));
            }

            // WHY: Source is always Vissenta (owner) — no separate strega inject like Cesca 03001.
            $game->notify->all("message", clienttranslate('${owner_inject_code}: ${player_name} moves a wound to ${target_inject_code}.'), [
                "owner_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "target_inject_code" => $character->getInjectCode(),
            ]);

            // WHY: Move = heal source then wound destination (Action_02010 / Cesca 03001).
            // Picker already chose the destination — queue here, not at Resolve (02006 shape).
            $healEvent = EventFactory::createCharacterBeingHealedEvent(
                $owner->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $game->theah->queueEvent($healEvent);

            $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                $character->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $game->theah->queueEvent($woundEvent);

            $game->gamestate->nextState();
        }
    }
}
