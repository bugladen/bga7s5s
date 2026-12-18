<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRangedAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeRejected;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_03064 extends Technique implements IRangedAbility
{
    public int $AffectedCharacterId = 0;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Engage Harpoon: Adversary -1 Finesse, Cannot Swap or Move");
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

        // Gambling Technique: actor must have gambled for their combat card this round.
        if (! $theah->game->globals->get(Game::DUEL_GAMBLED, false))
        {
            return false;
        }

        $attachment = $this->getOwningCard($theah);
        if ($attachment === null || $attachment->Engaged)
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($owner === null || $actor === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

        return $theah->getDuelRoundOpponent() !== null;
    }

    public function handleEvent(Event $event)
    {
        // WHY: Temporary copy (Dame of Swords) must stay attached until EventDuelEnd
        // when Harpoon is active — Technique::handleEvent removes temporary copies on
        // the controller's EventDuelNewRound, which would strand -1 Finesse & HARPOON_CONDITION.
        if ($event instanceof EventDuelNewRound && $this->IsTemporaryCopy && $this->AffectedCharacterId > 0)
        {
            return;
        }

        parent::handleEvent($event);

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id && $event->inDuel)
        {
            $attachment = $this->getOwningCard($event->theah);
            $adversary = $event->theah->getDuelRoundOpponent();
            if ($attachment === null || $adversary === null)
            {
                return;
            }

            // WHY: "Engage this card" is the cost left of •. Dame/effects-only copies
            // live on the host Character and skip the cost.
            if (! $this->IsTemporaryCopy && ! $this->IsEffectsOnlyCopy)
            {
                $engageEvent = EventFactory::createCardEngagedEvent(
                    $event->playerId,
                    $attachment->Id,
                    $attachment->Id,
                    $this->Id
                );
                $event->theah->queueEvent($engageEvent);
            }

            $this->applyHarpoon($event->theah, $adversary, $attachment);

            $performer = $event->theah->getCharacterById($event->actorId) ?? $this->getOwningCharacter($event->theah);
            if ($performer !== null)
            {
                $rangedAbilityPlayedEvent = EventFactory::createRangedAbilityPlayedEvent(
                    $attachment->ControllerId,
                    $attachment->Id,
                    $this->Id,
                    $performer->Id,
                    $adversary->Id,
                    $adversary->Location
                );
                $event->theah->queueEvent($rangedAbilityPlayedEvent);
            }
        }

        // WHY: Dame of Swords copying Harpoon on an accepted Challenge applies the
        // Harpoon effect post-Accept at 4580 (skipping Gambling + Engage cost) so
        // the adversary enters the duel with -1 Finesse, no swap, and no move.
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $source = $this->getOwningCard($event->theah);
                $adversary = $event->theah->getCharacterById($event->adversaryId);
                if ($source !== null && $adversary !== null)
                {
                    $this->applyHarpoon($event->theah, $adversary, $source);

                    $rangedAbilityPlayedEvent = EventFactory::createRangedAbilityPlayedEvent(
                        $source->ControllerId,
                        $source->Id,
                        $this->Id,
                        $event->actorId,
                        $adversary->Id,
                        $adversary->Location
                    );
                    $event->theah->queueEvent($rangedAbilityPlayedEvent);
                }
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->clearHarpoon($event->theah);
        }

        if (($event instanceof EventDuelEnd || $event instanceof EventChallengeRejected)
            && $this->AffectedCharacterId > 0)
        {
            $this->clearHarpoon($event->theah);
        }
    }

    private function applyHarpoon(Theah $theah, Character $adversary, Card $attachment): void
    {
        $finesseEvent = EventFactory::createCharacterFinesseModifedEvent(
            $attachment->ControllerId,
            $adversary->Id,
            $adversary->ModifiedFinesse,
            $adversary->ModifiedFinesse - 1,
            $attachment->getInjectCode()
        );
        $theah->queueEvent($finesseEvent);

        $adversary->addCondition(Game::HARPOON_CONDITION);
        $theah->game->updateCardObjectInDb($adversary);

        $theah->game->notify->all("harpoonConditionStarted", clienttranslate('${character_inject_code} is Harpooned: -1[Finesse], cannot be swapped, and cannot move for the remainder of the duel.'), [
            "character_inject_code" => $adversary->getInjectCode(),
            "cardId" => $adversary->Id,
        ]);

        $this->AffectedCharacterId = $adversary->Id;
        $attachment->IsUpdated = true;
    }

    private function clearHarpoon(Theah $theah): void
    {
        if ($this->AffectedCharacterId <= 0)
        {
            return;
        }

        $targetId = $this->AffectedCharacterId;
        $this->AffectedCharacterId = 0;

        $character = $theah->getCharacterById($targetId);
        $attachment = $this->getOwningCard($theah);

        // WHY restore Finesse per instance without gating on hasCondition:
        // When Katain (Reaction_02011) copies Harpoon, two Technique_03064 instances
        // each subtract -1 Finesse. Card::removeCondition strips all matching stamps at
        // once, so gating +1 Finesse on hasCondition would strand the second -1 permanently.
        if ($character !== null && ! $theah->game->characterIsInDiscardOrLocker($character))
        {
            $reason = $attachment !== null ? $attachment->getInjectCode() : clienttranslate('Harpoon');
            $finesseEvent = EventFactory::createCharacterFinesseModifedEvent(
                $character->ControllerId,
                $character->Id,
                $character->ModifiedFinesse,
                $character->ModifiedFinesse + 1,
                $reason
            );
            $theah->queueEvent($finesseEvent);

            if ($character->hasCondition(Game::HARPOON_CONDITION) && ! $this->hasOtherActiveHarpoonOn($theah, $targetId))
            {
                $character->removeCondition(Game::HARPOON_CONDITION);
                $theah->game->updateCardObjectInDb($character);

                $theah->game->notify->all("harpoonConditionEnded", clienttranslate('${character_inject_code} is no longer Harpooned.'), [
                    "character_inject_code" => $character->getInjectCode(),
                    "cardId" => $character->Id,
                ]);
            }
        }

        if ($attachment !== null)
        {
            $attachment->IsUpdated = true;
        }
    }

    private function hasOtherActiveHarpoonOn(Theah $theah, int $characterId): bool
    {
        foreach ($theah->getAllCards() as $card)
        {
            if (! ($card instanceof IHasTechniques))
            {
                continue;
            }
            foreach ($card->getTechniques() as $technique)
            {
                if ($technique instanceof Technique_03064
                    && $technique !== $this
                    && $technique->AffectedCharacterId === $characterId)
                {
                    return true;
                }
            }
        }

        return false;
    }
}
