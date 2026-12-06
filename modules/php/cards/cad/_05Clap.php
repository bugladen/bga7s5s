<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Clap;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\TechniqueTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;

class _05Clap extends FactionAttachment implements IHasTechniques
{
    use TechniqueTrait;

    // WHY: Stash former host on unequip so we can redirect discard→hand when that
    // character actually leaves play (Destroy / Locker). Plain unequip+discard of
    // this attachment alone (type limit, steal staging, destroy-attachment) must
    // NOT return it — only "equipped character would leave play."
    public int $leavePlayHostId = 0;

    // WHY: Death-by-wounds sets IsDying before unEquipAllAttachments. Redirect on
    // the discard itself so we do not wait for CharacterDestroyed. Non-dying
    // leave-play (NameGate / ability destroy / crew-cap) uses leavePlayHostId +
    // Destroy/Locker instead (IsDying is never set on those paths).
    public bool $returnOnNextDiscard = false;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Gutter Cutter";
        $this->Image = "05Clap.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 8;

        $this->initializeFaction("Vodacce");

        // WHY: WealthCost from art coin (0). Riposte 1 / dashed Parry / Thrust 3 from art.
        $this->WealthCost = 0;

        $this->ResolveModifier = 0;
        $this->CombatModifier = 0;
        $this->FinesseModifier = 0;
        $this->InfluenceModifier = 0;

        $this->Riposte = 1;
        $this->Parry = 0;
        $this->DashedParry = true;
        $this->Thrust = 3;

        $this->Traits = [
            "Weapon",
            "Melee",
            "Dagger",
        ];

        $this->Text = "<p>When the equipped character would leave play, return this card to your hand.</p>
<p><b>Covert Technique:</b> Wound the equipped character • Wound the adversary.</p>";

        $this->resetCard();

        $this->Techniques = [
            new Technique_05Clap(),
        ];
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->Id)
        {
            // WHY: AttachedToId is already 0 when this fires (EventHub clears first).
            $this->leavePlayHostId = $event->characterId;
            $character = $event->theah->getCharacterById($event->characterId);
            $this->returnOnNextDiscard = $character !== null && $character->IsDying;
            $this->IsUpdated = true;
            return;
        }

        if ($event instanceof EventCardDiscardedFromPlay
            && $event->cardId == $this->Id
            && $this->returnOnNextDiscard)
        {
            $this->returnOnNextDiscard = false;
            $this->leavePlayHostId = 0;
            $this->IsUpdated = true;
            $this->queueReturnToHand($event->theah->game, $event);
            return;
        }

        if ($event instanceof EventCharacterDestroyed
            && $this->leavePlayHostId > 0
            && $event->characterId == $this->leavePlayHostId)
        {
            $this->leavePlayHostId = 0;
            $this->returnOnNextDiscard = false;
            $this->IsUpdated = true;
            $this->queueReturnToHand($event->theah->game, $event);
            return;
        }

        if ($event instanceof EventCardSentToLocker
            && $this->leavePlayHostId > 0
            && $event->cardId == $this->leavePlayHostId)
        {
            $this->leavePlayHostId = 0;
            $this->returnOnNextDiscard = false;
            $this->IsUpdated = true;
            $this->queueReturnToHand($event->theah->game, $event);
            return;
        }

        if ($event instanceof EventDuskEndOfDay)
        {
            $this->leavePlayHostId = 0;
            $this->returnOnNextDiscard = false;
            $this->IsUpdated = true;
        }
    }

    private function queueReturnToHand(Game $game, Event $event): void
    {
        // WHY: Steal-to-hand staging (Action_04029 / Maneuver_01113): discard lands,
        // then remove-from-discard + add-to-hand. EventCardDiscardedFromPlay has
        // runEventHubAfterCards=true — card handleEvent queues these before the hub
        // moveCardInDeck, so the remove/add drain after the card is in discard.
        // CharacterDestroyed / CardSentToLocker path: discard already applied; same
        // remove+add still works.
        $removeEvent = EventFactory::createCardRemovedFromPlayerDiscardPileEvent(
            $this->OwnerId,
            $this->Id
        );
        $event->theah->queueEvent($removeEvent);

        // WHY: OwnerId — faction hand belongs to the card's owner (discard routing).
        $addEvent = EventFactory::createCardAddedToHandEvent($this->OwnerId, $this->Id);
        $event->theah->queueEvent($addEvent);

        $game->notify->all('message', '${attachment_inject_code}: Returned to hand (equipped character left play).', [
            'attachment_inject_code' => $this->getInjectCode(),
        ]);
    }
}
