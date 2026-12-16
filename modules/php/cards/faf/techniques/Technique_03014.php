<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_03014 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Wound the Adversary (Kaspar has an Eisenfaust)");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        // WHY: Group 2 — "adversary" in effect only (right of condition). Soft-gate
        // actor==owner when IN_DUEL (04017 shape); outside duel (challenge
        // TechniqueAvailable), performer is already the host via
        // getAvailableCharacterTechniques.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $actor->Id !== $owner->Id)
            {
                return false;
            }

            // WHY: In-duel Eisenfaust can be equipped OR in Kaspar's dueling line.
            return $this->hasEisenfaust($theah, $owner);
        }

        // WHY: Challenge has no dueling line yet — Eisenfaust equipped only is enough.
        return $this->hasEisenfaustEquipped($theah, $owner);
    }

    private function hasEisenfaustEquipped(Theah $theah, Character $owner): bool
    {
        foreach ($owner->Attachments as $attachmentId)
        {
            $attachment = $theah->getCardById($attachmentId);
            if ($attachment !== null && $attachment->hasTrait("Eisenfaust"))
            {
                return true;
            }
        }

        return false;
    }

    private function hasEisenfaust(Theah $theah, Character $owner): bool
    {
        if ($this->hasEisenfaustEquipped($theah, $owner))
        {
            return true;
        }

        $cards = $theah->getCardObjectsAtLocation(Game::LOCATION_DUELING_LINE, $owner->ControllerId);
        foreach ($cards as $card)
        {
            if ($card->hasTrait("Eisenfaust"))
            {
                return true;
            }
        }

        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);

            $adversary = $event->theah->getDuelRoundOpponent();
            if ($adversary !== null)
            {
                $woundEvent = EventFactory::createCharacterBeingWoundedEvent($adversary->Id, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
                $event->theah->queueEvent($woundEvent);

                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] wounds the adversary."), $owner->getInjectCode(), $this->Name);
            }
        }

        // WHY: Challenge wound — GENERATE_THREAT runs on both Accept and Refuse (threat
        // path). Wound IS the technique's effect (like +Thrust), not an Accept-gated
        // discard — it fires for both Accept and Refuse (refuse converts to wound threat).
        // Gate on !preview so Accept args dry-run does not queue a wound.
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview)
            {
                $owner = $this->getOwningCharacter($event->theah);
                if ($owner !== null)
                {
                    $adversaryId = $event->adversaryId;
                    if (! $adversaryId)
                    {
                        $adversaryId = (int) $event->theah->game->globals->get(Game::CHOSEN_TARGET, 0);
                    }

                    if ($adversaryId)
                    {
                        $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                            $adversaryId,
                            $owner->Id,
                            1,
                            $owner->getInjectCode(),
                            $this->Id
                        );
                        $event->theah->queueEvent($woundEvent);
                    }
                }
            }
        }
    }
}
