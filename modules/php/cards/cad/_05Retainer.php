<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Retainer extends Character implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Retainer";
        $this->Title = "";
        $this->Image = "05Retainer.v4.3.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 25;

        $this->initializeFaction("Montaigne");

        $this->Resolve = 3;
        $this->Combat = 1;
        $this->Finesse = 2;
        $this->Influence = 0;
        $this->DashedInfluence = true;

        $this->Traits = [
            "Valet",
            "Duelist",
            "Bodyguard",
            "Mercenary",
            "Montaigne"
        ];

        $this->Text = "<p><b>Attendant</b> (This character cannot be included in any decks, and is placed out of play when destroyed)</p>
<p><b>City Action:</b> Engage Retainer • Move them and your <b>Diplomat</b> at this location to the same adjacent <b>City</b> location.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Retainer(),
        ];
    }

    // WHY: Attendant — structural deck rule (Steward / Orel / Damned). Always false;
    // not Silence-blankable.
    public function canEnterApproachDeck(): bool
    {
        return false;
    }

    /**
     * Attendant: cancel locker destroy and park a fresh copy in Purgatory (out of play).
     *
     * WHY cancel + recreate (Steward / Timebomb / EventHub destroy shape): hub would send
     * to locker; we need the wipe without the locker destination so remuster Actions can
     * find out-of-play Valets. WHY Purgatory: Snow White findOutOfPlay already treats
     * !cardInPlay world cards as remuster fodder. WHY ControllerId=0: leave-play — keep
     * OwnerId for remuster ownership.
     */
    private function placeOutOfPlay(Theah $theah, string $reason): void
    {
        $game = $theah->game;

        $ownerId = $this->OwnerId;
        $controllerId = $this->ControllerId;
        $fromLocation = $this->Location;
        $inject = $this->getInjectCode();

        if (! $this->IsDying)
        {
            $this->unEquipAllAttachments($theah);
        }

        $wasChallengeParticipant = $this->hasCondition(Game::DUEL_CHALLENGER)
            || $this->hasCondition(Game::DUEL_DEFENDER);
        $inDuel = (bool) $game->globals->get(Game::IN_DUEL, false);

        $game->moveCard($this->Id, Game::LOCATION_PURGATORY, 0, $this);

        $fresh = $game->instantiateCard('05Retainer', $this->Id);
        $fresh->OwnerId = $ownerId;
        $fresh->ControllerId = 0;
        $fresh->Location = Game::LOCATION_PURGATORY;
        $fresh->IsUpdated = true;
        $theah->addCardToWorld($fresh);

        $game->notify->all("cardRemovedFromPlay", '${retainer_inject_code} is destroyed and placed out of play due to: ${reason}', [
            'retainer_inject_code' => $inject,
            'cardId' => $fresh->Id,
            'toLocation' => Game::LOCATION_PURGATORY,
            'fromLocation' => $fromLocation,
            'reason' => $reason,
            'playerId' => $controllerId,
        ]);

        if ($wasChallengeParticipant && ! $inDuel)
        {
            $game->clearChallengeParticipantMarkers(
                (int) $game->globals->get(Game::CHOSEN_PERFORMER, 0),
                (int) $game->globals->get(Game::CHOSEN_TARGET, 0)
            );
        }
    }

    public function handleEvent(Event $event)
    {
        // WHY: runEventHubAfterCards=true on Destroy — cancel before hub locker recreate
        // (Steward / Timebomb). Blanked Retainer destroys to locker normally (Theah skips us).
        if ($event instanceof EventCharacterDestroyed && $event->characterId == $this->Id)
        {
            $event->canceled = true;
            $this->placeOutOfPlay($event->theah, $event->reason);
            return;
        }

        parent::handleEvent($event);
    }
}
