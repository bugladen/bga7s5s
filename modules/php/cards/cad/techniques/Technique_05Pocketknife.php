<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_05Pocketknife extends Technique
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Unequip to top of deck; adversary discards";
    }

    /**
     * WHY: Challenge has no duel round — getDuelRoundOpponent() fatals on a null actor.
     * Adversary is CHOSEN_TARGET via GenerateThreat (Intervene can retarget).
     */
    private function getAdversary(Theah $theah, int $adversaryId = 0): ?Character
    {
        if ($adversaryId)
        {
            return $theah->getCharacterById($adversaryId);
        }

        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            return $theah->getDuelRoundOpponent();
        }

        $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0);
        if (! $chosenId)
        {
            return null;
        }

        return $theah->getCharacterById($chosenId);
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

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        // WHY: Group 2 — "adversary" in effect only. Soft-gate actor==owner when
        // IN_DUEL (04017 shape); outside duel (challenge TechniqueAvailable), performer
        // is already the host via getAvailableCharacterTechniques.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $actor->Id !== $owner->Id)
            {
                return false;
            }
        }

        // WHY: Covert — only at uncontrolled City locations (Corncob / Valeri / Overcoat).
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $cityLocation = $theah->getCityLocation($owner->Location);
        if ($cityLocation === null || $cityLocation->isControlled())
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            // WHY: Challenge Resolve runs before Accept/Refuse. The unequip + adversary
            // discard must not fire on Refuse — defer the entire effect to
            // EventGenerateChallengeThreat + CHALLENGE_ACCEPTED (01090 shape).
            // In-duel Resolve is the real effect timing.
            if ($event->inDuel)
            {
                $this->duelResolveEffect($event->theah);
            }
        }

        // WHY: Challenge effect — Accept-gated so Refuse does not unequip or discard.
        // Gate on CHALLENGE_ACCEPTED (Intervene sets this without EventChallengeAccepted).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $this->duelResolveEffect($event->theah, $event->adversaryId);
            }
        }
    }

    /**
     * Shared duel/challenge effect: unequip to top of deck + adversary discard picker.
     */
    private function duelResolveEffect(Theah $theah, int $adversaryId = 0): void
    {
        $owner = $this->getOwningCharacter($theah);
        $source = $this->IsTemporaryCopy ? $owner : $this->getOwningAttachment($theah);
        if ($source === null || $owner === null || (! $this->IsTemporaryCopy && ! $source->isAttached()))
        {
            return;
        }

        // WHY: Dame/Lodestone sink chain, but onTop=true (printed "on top of your deck").
        // createTechniqueTransitionEvent is HIGHEST_PRIORITY, so the adversary discard
        // picker runs while still equipped (sourceId hydration), then unequip drains.
        // WHY skip unequip on IsTemporaryCopy: Dame of Swords copies onto the Character
        // and already sinks herself — must not unequip/deck the Character.
        if (! $this->IsTemporaryCopy)
        {
            $this->queueUnequipToTopOfDeck($theah, $source, $owner->Id);
        }

        $adversary = $this->getAdversary($theah, $adversaryId);
        if ($adversary === null)
        {
            return;
        }

        $hand = $theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $adversary->ControllerId);
        if (count($hand) > 0)
        {
            // WHY: sourceId = attachment normally (character when copied by Dame) —
            // FrameworkActionsTrait hydrates source and getTechniqueById.
            // Challenge path transitions from GENERATE_THREAT_EVENTS (Accept/Intervene hub).
            $transition = EventFactory::createTechniqueTransitionEvent(
                $adversary->ControllerId,
                $source->Id,
                "05Pocketknife",
                $this->Id
            );
            $theah->queueEvent($transition);
        }
        else
        {
            // WHY: Checklist 9 — empty hand must not dead-end the duel.
            $theah->game->notify->all("message", '${technique_inject_code}: ${player_name} has no cards to discard.', [
                "technique_inject_code" => $source->getInjectCode(),
                "player_name" => $theah->game->getPlayerNameById($adversary->ControllerId),
            ]);
        }
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state != States::DUEL_CHOOSE_TECHNIQUE_05POCKETKNIFE
            && $state != States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_05POCKETKNIFE)
        {
            return;
        }

        $card = $game->getCardObjectFromDb($id);
        if ($card === null)
        {
            throw new UserException("Card not found");
        }

        $playerId = $game->getActivePlayerId();
        if ($card->ControllerId != $playerId)
        {
            throw new UserException("You do not control this card");
        }

        if ($card->Location != Game::LOCATION_HAND)
        {
            throw new UserException("Card not in your hand");
        }

        $attachment = $this->getOwningCard($game->theah);
        $discardEvent = EventFactory::createCardDiscardedFromHandEvent(
            $card->OwnerId,
            $card->Id,
            $attachment !== null ? $attachment->Id : 0,
            $asPayment = false,
            $asPlayed = false,
            $asEffect = true
        );
        $game->theah->queueEvent($discardEvent);

        $game->gamestate->nextState();
    }

    private function queueUnequipToTopOfDeck(Theah $theah, Attachment $attachment, int $characterId): void
    {
        $unequipEvent = EventFactory::createAttachmentUnequippedEvent(
            $attachment->ControllerId,
            $characterId,
            $attachment->Id
        );
        $theah->queueEvent($unequipEvent);

        $removedEvent = EventFactory::createCardRemovedFromPlayEvent(
            $attachment->ControllerId,
            $attachment->Id,
            $attachment->Location
        );
        $theah->queueEvent($removedEvent);

        // WHY: OwnerId — faction deck belongs to the card's owner (Dame sink uses OwnerId).
        $deckEvent = EventFactory::createCardAddedToFactionDeckEvent(
            $attachment->OwnerId,
            $attachment->Id,
            true
        );
        $theah->queueEvent($deckEvent);
    }
}
