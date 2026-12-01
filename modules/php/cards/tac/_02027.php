<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Dandy;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Dandy43;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Dandyv2;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipping;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _02027 extends FactionAttachment
{
    public function __construct()
    {
        parent::__construct();
        
        $this->Name = clienttranslate('Éventail');
        $this->Image = "02027.jpg";
        $this->ExpansionName = "tac";
        $this->ExpansionNumber = 2;
        $this->CardNumber = 27;
        $this->initializeFaction('Montaigne');

        $this->ResolveModifier = 0;
        $this->CombatModifier = 0;
        $this->FinesseModifier = 1;
        $this->InfluenceModifier = 0;

        $this->WealthCost = 0;

        $this->Riposte = 2;
        $this->Parry = 0;
        $this->Thrust = 1;

        $this->Traits = [
            clienttranslate('Attire'),
            clienttranslate('Fan'),
        ];

        $this->Text = clienttranslate("<p>May only equip to your <b>Diplomat</b>.</p><p>While equipped character is en garde, they gain +1[Influence]. <i>(While performing the Parley Reaction or the Claim Action, engage costs occur first.)</i></p>");
        $this->resetCard();
    }

    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventAttachmentEquipping && $event->attachmentId == $this->Id)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
            if (! $character->hasTrait("Diplomat", $this))
            {
                throw new UserException($event->theah->game->translate("Éventail can only be equipped to a Diplomat."));
            }
        }
    }

    public function canAttachTo(Character $character): bool
    {
        if (! parent::canAttachTo($character))
        {
            return false;
        }

        return $character->hasTrait("Diplomat", $this);
    }

    private function modifyInfluence(Theah $theah, Character $character, int $amount): void
    {
        $oldInfluence = $character->ModifiedInfluence;
        $character->ModifiedInfluence = max(0, $character->ModifiedInfluence + $amount);
        $character->IsUpdated = true;

        $influenceEvent = EventFactory::createCharacterInfluenceModifiedEvent(
            $character->ControllerId,
            $character->Id,
            $oldInfluence,
            $character->ModifiedInfluence,
            $this->getInjectCode()
        );

        // WHY: Claude (_05Dandy / _05Dandyv2 / _05Dandy43) rebuilds his chip from UnclampedInfluence on
        // CardMoved. Dusk fires Engarde (this +1) before the home CardMoved
        // (Nazem needs enemies still at the site when they en garde), so a
        // deferred InfMod leaves Unclamped stale and the Renown restore wipes
        // the bonus. Write Unclamped now; SkipExternal… prevents double-count
        // when InfMod lands. stackEvent so the notif runs before that Moved
        // and Hub does not re-apply a stale NewInfluence over the restored chip.
        if ($character instanceof _05Dandy || $character instanceof _05Dandyv2 || $character instanceof _05Dandy43)
        {
            $character->absorbImmediateInfluenceDelta($amount);
            $theah->stackEvent($influenceEvent);
        }
        else
        {
            $theah->queueEvent($influenceEvent);
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventAttachmentEquipped && $event->attachmentId == $this->Id)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character && ! $character->Engaged)
            {
                $this->modifyInfluence($event->theah, $character, 1);
            }
        }

        if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->Id)
        {
            $character = $event->theah->getCharacterById($event->characterId);
            if ($character && ! $character->Engaged)
            {
                $this->modifyInfluence($event->theah, $character, -1);
            }
        }

        if ($event instanceof EventCardEngaged && $this->isAttached() && $event->cardId == $this->AttachedToId)
        {
            $character = $event->theah->getCharacterById($event->cardId);
            if ($character)
            {
                $this->modifyInfluence($event->theah, $character, -1);
            }
        }

        // WHY: EventCardMoved with engage=true sets Engaged in EventHub directly — it never
        // fires EventCardEngaged. City-to-city Move Action uses that path, so without this
        // the en-garde +1 stayed on while engaged; dusk EventCardEngaged then stacked a
        // second +1 (Guillén 2 Inf → 4). runEventHubAfterCards=true, so Engaged is still
        // false here when the move is about to engage — same timing as EventCardEngaged.
        if ($event instanceof EventCardMoved
            && $this->isAttached()
            && $event->cardId == $this->AttachedToId
            && $event->engage)
        {
            $character = $event->theah->getCharacterById($event->cardId);
            if ($character && ! $character->Engaged)
            {
                $this->modifyInfluence($event->theah, $character, -1);
            }
        }

        if ($event instanceof EventCardEngarded && $this->isAttached() && $event->cardId == $this->AttachedToId)
        {
            $character = $event->theah->getCharacterById($event->cardId);
            if ($character)
            {
                $this->modifyInfluence($event->theah, $character, 1);
            }
        }
    }
}