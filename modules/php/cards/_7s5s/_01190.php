<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterCombatModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;
use Bga\GameFramework\UserException;

class _01190 extends CityCharacter
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate('Sigurd Ulfsen');
        $this->Image = "01190.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 190;
        
        $this->Title = clienttranslate('Grizzled Deathseeker');

        $this->Resolve = 5;
        $this->Combat = 2;
        $this->Finesse = 3;
        $this->Influence = 0;
        $this->DashedInfluence = true;

        $this->WealthCost = 4;
        $this->CityCardNumber = 14;
        $this->Negotiable = true;

        $this->Traits = [
            clienttranslate('Mercenary'),
            clienttranslate('Pirate'),
            clienttranslate('Vesten'),
        ];

        $this->Text = clienttranslate("<p>Negotiable (You may parley when paying for this card.)</p><p>Sigurd's [Combat] cannot be increased and he cannot issue challenges.</p><p>While Sigurd is en garde, he must be the target of enemy challenges at this location.</p>");

        $this->resetCard();
    }

    public function canChallenge(Theah $theah): bool
    {
        // WHY: Fate's Silence blanks "he cannot issue challenges".
        if ($this->abilitiesAreBlanked())
        {
            return parent::canChallenge($theah);
        }

        return false;
    }

    public function addAttachment(Theah $theah, Attachment $attachment)
    {
        parent::addAttachment($theah, $attachment);

        if (! $this->abilitiesAreBlanked() && $this->ModifiedCombat > $this->Combat) 
        {
            $this->ModifiedCombat = $this->Combat;
        }
    }

    public function removeAttachment(Theah $theah, Attachment $attachment)
    {
        parent::removeAttachment($theah, $attachment);

        // WHY: parent subtracts the attachment's CombatModifier, but if that modifier
        // was capped during addAttachment, the subtraction over-corrects. Recalculate
        // from base + remaining attachments to avoid phantom subtraction (when unblanked).
        if (! $this->abilitiesAreBlanked())
        {
            $this->recalculateCappedCombat($theah);
        }
    }

    // WHY: Fate's Silence lifts "Sigurd's Combat cannot be increased" — restore any
    // attachment Combat delta that was suppressed by the cap while equipped.
    public function onAbilitiesBlanked(Theah $theah): void
    {
        if ($this->ControllerId == 0)
        {
            return;
        }

        $uncapped = $this->computeAttachmentCombat($theah);
        $capped = max(0, min($uncapped, $this->Combat));
        $delta = $uncapped - $capped;
        if ($delta > 0)
        {
            $event = EventFactory::createCharacterCombatModifiedEvent(
                $this->ControllerId,
                $this->Id,
                $this->ModifiedCombat,
                $this->ModifiedCombat + $delta,
                $this->getInjectCode()
            );
            $theah->queueEvent($event);
        }
    }

    // WHY: When Silence ends, re-apply the Combat cap if ModifiedCombat exceeds base.
    public function onAbilitiesUnblanked(Theah $theah): void
    {
        if ($this->IsDying || $this->ControllerId == 0 || $theah->game->characterIsInDiscardOrLocker($this))
        {
            return;
        }

        if ($this->ModifiedCombat > $this->Combat)
        {
            $event = EventFactory::createCharacterCombatModifiedEvent(
                $this->ControllerId,
                $this->Id,
                $this->ModifiedCombat,
                $this->Combat,
                $this->getInjectCode()
            );
            $theah->queueEvent($event);
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // Cap combat after EventHub processes EventCharacterCombatModified,
        // which bypasses the addAttachment path entirely
        if ($event instanceof EventCharacterCombatModified && $event->CharacterId == $this->Id)
        {
            if ($this->ModifiedCombat > $this->Combat)
            {
                $this->ModifiedCombat = $this->Combat;
                $this->IsUpdated = true;
            }
        }
    }

    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventChallengeIssued && $this->isControlled())
        {
            $defender = $event->theah->getCardById($event->defenderId);
            $challenger = $event->theah->getCardById($event->challengerId);
            if ($challenger->ControllerId != $this->ControllerId &&
                $this->Id != $event->defenderId &&
                $defender->Location == $this->Location &&
                ! $this->Engaged)
            {
                throw new UserException($event->theah->game->translate("Sigurd Ulfsen must be the target of the challenge if he is en garde and in the same location."));
            }
        }
    }

    private function computeAttachmentCombat(Theah $theah): int
    {
        $combat = $this->Combat;
        foreach ($this->Attachments as $attachmentId)
        {
            $att = $theah->getAttachmentById($attachmentId);
            if (!$att)
                continue;

            $combat += $att->CombatModifier;
        }

        foreach ($this->Attachments as $attachmentId)
        {
            $att = $theah->getAttachmentById($attachmentId);
            if (!$att)
                continue;

            if ($att->CombatLocked)
            {
                $combat = $att->CombatLockedValue;
            }
        }

        return max(0, $combat);
    }

    private function recalculateCappedCombat(Theah $theah)
    {
        $this->ModifiedCombat = min($this->computeAttachmentCombat($theah), $this->Combat);
    }

}