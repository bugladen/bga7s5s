<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\SchemeCityAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_01044 extends SchemeCityAction implements IAbilityThatTargetsCharacters
{
    // 1 = engage the target, 2 = move the target Home; set at _3 confirm, read by the survive hook.
    private const MANIPULATION = "action01044Manipulation";

    public function __construct()
    {
        parent::__construct();

        $this->RequiresPerformerSelected = true;
        $this->Name = clienttranslate("Manipulate Opposing Character");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if ( ! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $performers = $this->getAvailablePerformers($playerId, $theah);
        return count($performers) > 0;
    }

    public function getPerformersForAction(int $playerId, Theah $theah): array
    {
        // WHY: Do not merge with parent::getPerformersForAction. SchemeCityAction returns
        // every city character (numeric keys). `$performers += filtered` keeps those keys
        // and ignores the filtered list, so performers with no unengaged attachment appear.
        return $this->getAvailablePerformers($playerId, $theah);
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044 || 
            $state == States::HIGH_DRAMA_PLAYER_TURN_01044_2 ||
            $state == States::HIGH_DRAMA_PLAYER_TURN_01044_3)
        {
            $actionCardId = $game->globals->get(Game::CHOSEN_ACTION);
            $actionCard = $game->theah->getInPlayActionById($actionCardId);

            $id = Game::THEAH_ID;
            if ($actionCard instanceof CardAction)
                $id = $actionCard->OwnerId;

            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);
    
            $args['performerId'] = $performer->Id;
            $args['actionCardId'] = $id;
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044)
        {
            $attachments = [];
            foreach ($performer->Attachments as $attachmentId)
            {
                $attachment = $game->theah->getAttachmentById($attachmentId);
                if ($attachment && ! $attachment->Engaged)
                {
                    $attachments[] = [
                        "id" => $attachment->Id,
                        "name" => $attachment->Name
                    ];
                }
            }
    
            $args['attachments'] = $attachments;
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044_2)
        {
            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);

            // Get all characters opposing performer at the same location as the performer with less or equal attachments
            $characters = $game->theah->getCharactersAtLocation($performer->Location);
            $characters = array_filter($characters, fn($character) => $character->isControlled() && $character->ControllerId != $performer->ControllerId);
            $opposingCharacters = [];
            foreach ($characters as $character)
            {
                if (count($character->Attachments) <= count($performer->Attachments)
                    && ! ($character->Engaged && $character->cannotMove()))
                {
                    $opposingCharacters[] = $character->Id;
                }
            }
            $args['ids'] = $opposingCharacters;
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044_3)
        {
            $characterId = $game->globals->get(Game::CHOSEN_CARD);
            $character = $game->theah->getCharacterById($characterId);
            $args['opposingCharacterId'] = $character->Id;

            $args['engaged'] = $character->Engaged;
            $args['cannotMove'] = $character->cannotMove();
        }

        return $args;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $game->theah->getCharacterById($performerId);

        if ($character->isControlled() && $character->ControllerId == $performer->ControllerId)
        {
            return [false, $game->translate("Character is not opposing the performer")];
        }

        if ($character->Location != $performer->Location)
        {
            return [false, $game->translate("Character is not at the same location as the performer")];
        }

        if(count($character->Attachments) > count($performer->Attachments))
        {
            return [false, $game->translate("Character has more or equal number of attachments than the performer")];
        }

        if ($character->Engaged && $character->cannotMove())
        {
            return [false, $game->translate("Character is already engaged and cannot move")];
        }

        return [true, ""];
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044)
        {
            $attachment = $game->theah->getAttachmentById($id);
            if (! $attachment)
            {
                throw new UserException($game->translate("Invalid attachment"));
            }

            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);
            if( ! in_array($attachment->Id, $performer->Attachments))
            {
                throw new UserException($game->translate("Attachment is not equipped to the performer"));
            }

            if ($attachment->Engaged)
            {
                throw new UserException($game->translate("Attachment is already engaged"));
            }

            $game->globals->set(Game::CHOSEN_ATTACHMENT, $attachment->Id);

            $game->gamestate->nextState("attachmentChosen");
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044_2)
        {
            $character = $game->theah->getCharacterById($id);
            if (! $character)
            {
                throw new UserException($game->translate("Invalid character"));
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $character);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }
            
            $game->globals->set(Game::CHOSEN_CARD, $character->Id);

            $game->gamestate->nextState("opposingCharacterChosen");
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01044_3)
        {
            $characterId = $game->globals->get(Game::CHOSEN_CARD);
            $character = $game->theah->getCharacterById($characterId);

            //Chooses to engage the character
            if ($id == 1)
            {
                if ($character->Engaged)
                {
                    throw new UserException($game->translate("Character is already engaged"));
                }

                $attachmentId = $game->globals->get(Game::CHOSEN_ATTACHMENT);
                $attachment = $game->theah->getAttachmentById($attachmentId);

                $this->queueAttachmentEngageCost($game, $this->getOwningCard($game->theah));
                $this->queueCharacterTargeted($game, $character, 1);
            }

            //Chooses to send the character home
            if ($id == 2)
            {
                if ($character->cannotMove())
                {
                    throw new UserException(sprintf($game->translate("%s cannot move."), $character->Name));
                }

                $this->queueAttachmentEngageCost($game, $this->getOwningCard($game->theah));
                $this->queueCharacterTargeted($game, $character, 2);
            }

            $game->gamestate->nextState("manipulationChosen");
        }
    }

    private function getAvailablePerformers(int $playerId, Theah $theah): array
    {
        $performers = $theah->getCharactersInCityByPlayerId($playerId);

        $performersWithAttachments = [];
        foreach ($performers as $performer)
        {
            foreach ($performer->Attachments as $attachmentId)
            {
                $attachment = $theah->getAttachmentById($attachmentId);
                if ($attachment && ! $attachment->Engaged)
                {
                    //Get opposing characters at the same location
                    $opposingAtLocation = $theah->getCharactersAtLocation($performer->Location);
                    $opposingAtLocation = array_filter($opposingAtLocation, fn($opposingCharacter) => $opposingCharacter->isControlled() && $opposingCharacter->ControllerId != $playerId);

                    //Only include opposing characters that have less or equal attachments
                    // and can either be engaged or moved Home
                    $opposingWithAttachments = array_filter($opposingAtLocation, fn($opposingCharacter) =>
                        count($opposingCharacter->Attachments) <= count($performer->Attachments)
                        && ! ($opposingCharacter->Engaged && $opposingCharacter->cannotMove())
                    );

                    if (count($opposingWithAttachments) > 0)
                    {
                        $performersWithAttachments[] = $performer;
                        break;
                    }
                }
            }
        }

        return $performersWithAttachments;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $transition = EventFactory::createTransitionEvent($event->playerId, $this->OwnerId, "01044", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Engage-them / move-Home only when EventCharacterTargeted survives. Cloud Bottle /
        // UL / Maryam cancel that hook — resolving beside the pick meant "when targeted"
        // reactions never saw this Action (same seat as Bleed Out 01160).
        // The Engage/Home choice is read from a global stashed at pick; cleared on BOTH
        // survive and cancel so a canceled hook cannot leave a stale choice behind.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id)
        {
            $game = $event->theah->game;
            $manipulation = (int)$game->globals->get(self::MANIPULATION, 0);
            $game->globals->set(self::MANIPULATION, 0);

            if ($event->canceled)
            {
                return;
            }

            $owner = $this->getOwningCard($event->theah);
            $character = $event->theah->getCharacterById($event->targetId);
            if ($owner === null || $character === null)
            {
                return;
            }

            $batchId = $event->batchId ?? $game->getNextEventBatchId();

            if ($manipulation == 1)
            {
                $engageEvent = EventFactory::createCardEngagedEvent($owner->ControllerId, $character->Id, $owner->Id, $this->Id);
                $engageEvent->batchId = $batchId;
                $event->theah->eventCheck($engageEvent);
                $event->theah->queueEvent($engageEvent);
            }
            elseif ($manipulation == 2)
            {
                $movedHome = EventFactory::createCardMovingEvent($owner->ControllerId, $character->Id, $character->Location, Game::LOCATION_PLAYER_HOME, false, $owner->Id, $this->Id);
                $movedHome->batchId = $batchId;
                $event->theah->queueEvent($movedHome);
            }

            // ActionResolved stays unbatched (01160) so a racing deleteEventBatch cannot strip it.
            $actionResolvedEvent = EventFactory::createActionResolvedEvent($owner->ControllerId);
            $event->theah->queueEvent($actionResolvedEvent);
        }
    }

    // WHY: "Engage your performer's attachment •" is a cost paid at the confirm click. It is
    // queued OUTSIDE the targeting batch so a canceled hook does not refund it.
    private function queueAttachmentEngageCost(Game $game, $owner): void
    {
        $attachmentId = $game->globals->get(Game::CHOSEN_ATTACHMENT);
        $attachment = $game->theah->getAttachmentById($attachmentId);

        $event = EventFactory::createCardEngagedEvent($game->getActivePlayerId(), $attachment->Id, $owner->Id, $this->Id);
        $game->theah->eventCheck($event);
        $game->theah->queueEvent($event);
    }

    // WHY targeting fires at the Engage/Home confirm (not the earlier _2 character pick):
    // _3 has a Back button to _2, so firing at the pick would let a player re-target and
    // re-trigger "when targeted" reactions; confirm is the point of no return.
    private function queueCharacterTargeted(Game $game, Character $character, int $manipulation): void
    {
        $owner = $this->getOwningCard($game->theah);
        $game->globals->set(self::MANIPULATION, $manipulation);

        $targetedEvent = EventFactory::createCharacterTargetedEvent(
            $owner->ControllerId,
            $character->Id,
            $owner->Id,
            $this->Id
        );
        $targetedEvent->batchId = $game->getNextEventBatchId();
        $game->theah->eventCheck($targetedEvent);
        $game->theah->queueEvent($targetedEvent);
    }
}