<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Sniper43a extends CardReaction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate.
        $this->Name = "Draw after equipping a Ranged Weapon";
    }

    public function getReactionDescription(Theah $theah): string
    {
        // WHY: single quotes — ${you} is a BGA client token, not PHP.
        return parent::getReactionDescription($theah)
            . '${you} may draw a card after Eleanor equips a Ranged Weapon: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, 'Draw card', 'drawCard');
        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');

        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (! ($event instanceof EventAttachmentEquipped) || ! $this->isAvailable())
        {
            return;
        }

        $owner = $this->getOwningCharacter($event->theah);
        if ($owner === null || $event->characterId != $owner->Id)
        {
            return;
        }

        if (! $event->theah->cardInPlay($owner) || $event->theah->game->characterIsInDiscardOrLocker($owner))
        {
            return;
        }

        $attachment = $event->theah->getAttachmentById($event->attachmentId);
        // WHY: "Ranged Weapon" = Weapon + Ranged (same as Character::countsAsEquippedWithRangedWeapon).
        // FakeAttachment is bookkeeping, not a real equip — same skip as Philip / Térence.
        if ($attachment === null
            || $attachment->FakeAttachment
            || ! $attachment->hasTrait("Weapon")
            || ! $attachment->hasTrait("Ranged"))
        {
            return;
        }

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        $event->theah->queueEvent($transition);
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId == 'drawCard')
        {
            $owner = $this->getOwningCharacter($game->theah);
            $drawEvent = EventFactory::createCardDrawnEvent(
                $owner->ControllerId,
                sprintf('%s: Reaction: Draw a card', $owner->getInjectCode())
            );
            $game->theah->queueEvent($drawEvent);

            $this->setUsed($game->theah, true);
        }

        $game->gamestate->nextState("done");
    }
}
