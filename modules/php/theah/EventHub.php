<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Brute;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Hacked;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01130;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01121;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01135;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventApproachCharacterPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipping;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCalculatePayDiscount;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToCityDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToCityDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToFactionDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDrawn;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromCityDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardHidden;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeRejected;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengerSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterPutIntoApproachDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCityCardAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDefenderSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelActionsDone;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateCombatCardStats;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateManeuverValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelGambleCardsRevealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGambleSetup;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelPlayerGambled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseBegin;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventHighDramaPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventHighDramaPhasePlayerPassed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationPressured;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventManeuverUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerGainsReknown;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerLosesReknown;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTakeReknownForControlledLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlunderPhaseBegin;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlunderPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventReactionUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventReknownAddedToCard;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventReknownRemovedFromCard;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownRemovedFromLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSchemeCardRevealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSchemeMovedToCity;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterCombatModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterFinesseModifed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCombatCardAnnounced;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationPressureResult;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueUsed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventThreatModified;

trait EventHub
{
    public function handleEvent($event)
    {
        if ($event->canceled)
            return;

        switch (true) {
            case $event instanceof EventActionUsed:
                $handler = function (Theah $theah, EventActionUsed $event)
                {
                    $theah->game->notify->all("actionUsed", '', [
                        'playerId' => $event->playerId,
                        'ownerId' => $event->ownerId,
                        'actionId' => $event->actionId,
                        'used' => $event->used,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventActionResolved:
                $handler = function (Theah $theah, EventActionResolved $event)
                {
                    $theah->game->notify->all("message", 'Action has resolved for ${player_name}.', [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                    ]);
                };
                $handler($this, $event);
                break;            

            case $event instanceof EventApproachCharacterPlayed:
                $handler = function (Theah $theah, EventApproachCharacterPlayed $event)
                {
                    //Update the character's location in the DB
                    $character = $theah->game->moveCard($event->characterId, Game::LOCATION_PLAYER_HOME, $event->playerId);
                    $theah->addCardToWorld($character);
                    $character->IsUpdated = true;

                    // Notify players of selected character
                    $theah->game->notify->all("approachCharacterPlayed", clienttranslate('${player_name} plays ${character_inject_code} as their Approach Character.'), [
                        "player_id" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "character_inject_code" => $character->getInjectCode(),
                        "character" => $character->getPropertyArray($theah->game),
                        ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventAttachmentEquipping:
                $handler = function (Theah $theah, EventAttachmentEquipping $event)
                {
                    $equippedEvent = $theah->createEvent(Events::AttachmentEquipped);
                    if ($equippedEvent instanceof EventAttachmentEquipped)
                    {
                        $equippedEvent->playerId = $event->playerId;
                        $equippedEvent->characterId = $event->characterId;
                        $equippedEvent->attachmentId = $event->attachmentId;
                        $equippedEvent->discount = $event->discount;
                        $equippedEvent->cost = $event->cost;
                        $equippedEvent->asAction = $event->asAction;
                        $equippedEvent->explanations = $event->explanations;
                        $equippedEvent->messageHidden = $event->messageHidden;
                        $equippedEvent->sourceId = $event->sourceId;
                        $equippedEvent->abilityId = $event->abilityId;
                    }
                    $theah->queueEvent($equippedEvent);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventAttachmentEquipped:
                $handler = function (Theah $theah, EventAttachmentEquipped $event)
                {
                    $performer = $theah->getCharacterById($event->characterId);
                    $attachment = $theah->getAttachmentById($event->attachmentId);

                    //Attachments might not be in the world (came from the City Deck, or created by an action), add it to the world
                    $theah->addCardToWorld($attachment);

                    // WHY: Take-control steals unequip, then equip. Syrneth Hand rejects
                    // EventAttachmentUnequipped and queueEvent swallows that throw, so
                    // removeAttachment never runs and the old host keeps the stat modifier.
                    // Equip is when the card actually changes hands — strip every other
                    // character who still lists it so the bonus follows the attachment.
                    // EventAttachmentMoved already removes then adds; this covers the
                    // unequip-then-equip path when the unequip was dropped.
                    $theah->releaseAttachmentStillOnOtherCharacters($attachment, $performer->Id);

                    // WHY before moveCard: client fly needs a reliable fromHand flag;
                    // Location is overwritten below and hand UI may already be empty.
                    $fromHand = $attachment->Location == Game::LOCATION_HAND;

                    $performer->addAttachment($theah, $attachment);
                    $modifiedResolve = $performer->ModifiedResolve;
                    $modifiedCombat = $performer->ModifiedCombat;
                    $modifiedFinesse = $performer->ModifiedFinesse;
                    $modifiedInfluence = $performer->ModifiedInfluence;

                    if ($attachment instanceof Attachment) {
                        $attachment->ControllerId = $event->playerId;
                        $attachment->AttachedToId = $performer->Id;
                        $attachment->Location = $performer->Location;
                        $attachment->IsUpdated = true;
                    }

                    $deck = $theah->game->getGameDeckObject();
                    $theah->game->moveCard($attachment->Id, $performer->Location, $event->playerId, $attachment);

                    // Notify players of attachment equipped
                    if ($event->messageHidden)
                    {
                        $message = '${player_name} equipped a card under ${performer_inject_code}. ';
                    }
                    else
                    {
                        $message = clienttranslate('${player_name} equipped ${attachment_inject_code} to ${performer_inject_code}. ');
                        if ($event->asAction)
                        {
                            $message .= clienttranslate('This was done at a cost of ${cost} Wealth (discount of ${discount}).');
                            if ($event->explanations != '')
                            {
                                $message .= clienttranslate('<br>${explanations}');
                            }
                        }    
                    }

                    $theah->game->notify->all("attachmentEquipped", $message, [
                        "player_id" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "attachment_inject_code" => $attachment->getInjectCode(),
                        "performer_inject_code" => $performer->getInjectCode(),
                        "discount" => $event->discount,
                        "cost" => $event->cost,
                        "attachment" => $attachment->getPropertyArray($theah->game),
                        "performerId" => $performer->Id,
                        "modifiedResolve" => $modifiedResolve,
                        "modifiedCombat" => $modifiedCombat,
                        "modifiedFinesse" => $modifiedFinesse,
                        "modifiedInfluence" => $modifiedInfluence,
                        "explanations" => $event->explanations,
                        'handCount' => count($deck->getPlayerHand($event->playerId)),
                        'fromHand' => $fromHand,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventAttachmentMoved:
                $handler = function (Theah $theah, EventAttachmentMoved $event)
                {
                    $attachment = $theah->getAttachmentById($event->attachmentId);
                    $attachment->AttachedToId = 0;
                    $attachment->IsUpdated = true;

                    $character = $theah->getCharacterById($event->fromCharacterId);
                    $character->removeAttachment($theah, $attachment);
                    $modifiedResolve = $character->ModifiedResolve;
                    $modifiedCombat = $character->ModifiedCombat;
                    $modifiedFinesse = $character->ModifiedFinesse;
                    $modifiedInfluence = $character->ModifiedInfluence;

                    $attachment->AttachedToId = $event->toCharacterId;
                    $attachment->IsUpdated = true;

                    $theah->game->notify->all("attachmentUnequipped", clienttranslate(''), [
                        "player_id" => $event->playerId,
                        "attachmentId" => $attachment->Id,
                        "characterId" => $character->Id,
                        "modifiedResolve" => $modifiedResolve,
                        "modifiedCombat" => $modifiedCombat,
                        "modifiedFinesse" => $modifiedFinesse,
                        "modifiedInfluence" => $modifiedInfluence,
                    ]);

                    if ($character->Wounds >= $character->ModifiedResolve && ! $character->IsDying)
                    {
                        $character->IsDying = true;
                        $character->IsUpdated = true;
                        $character->unEquipAllAttachments($event->theah);
                        $destroyEvent = EventFactory::createCharacterDestroyedEvent($character->ControllerId, $character->Id, sprintf($this->game->translate("Has unequipped %s"), $attachment->Name));
                        $this->queueEvent($destroyEvent);
                    }

                    $performer = $theah->getCharacterById($event->toCharacterId);
                    $performer->addAttachment($theah, $attachment);
                    $modifiedResolve = $performer->ModifiedResolve;
                    $modifiedCombat = $performer->ModifiedCombat;
                    $modifiedFinesse = $performer->ModifiedFinesse;
                    $modifiedInfluence = $performer->ModifiedInfluence;

                    $attachment->ControllerId = $event->playerId;
                    $attachment->AttachedToId = $performer->Id;
                    $attachment->Location = $performer->Location;
                    $attachment->IsUpdated = true;
                
                    // Notify players of attachment equipped
                    $message = clienttranslate('${player_name} moved ${attachment_inject_code} from ${from_character_code} to ${to_character_code}.');
                    $theah->game->notify->all("attachmentEquipped", $message, [
                        "player_id" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "attachment_inject_code" => $attachment->getInjectCode(),
                        "from_character_code" => $character->getInjectCode(),
                        "to_character_code" => $performer->getInjectCode(),
                        "attachment" => $attachment->getPropertyArray($theah->game),
                        "performerId" => $performer->Id,
                        "modifiedResolve" => $modifiedResolve,
                        "modifiedCombat" => $modifiedCombat,
                        "modifiedFinesse" => $modifiedFinesse,
                        "modifiedInfluence" => $modifiedInfluence,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventAttachmentUnequipped:
                $handler = function (Theah $theah, EventAttachmentUnequipped $event)
                {
                    $attachment = $theah->getAttachmentById($event->attachmentId);
                    $attachment->AttachedToId = 0;
                    $attachment->IsUpdated = true;

                    $character = $theah->getCharacterById($event->characterId);
                    $character->removeAttachment($theah, $attachment);
                    $modifiedResolve = $character->ModifiedResolve;
                    $modifiedCombat = $character->ModifiedCombat;
                    $modifiedFinesse = $character->ModifiedFinesse;
                    $modifiedInfluence = $character->ModifiedInfluence;

                    if ($attachment->FaceDown)
                    {
                        $message = clienttranslate('[Hidden Card] has been unequipped from ${character_inject_code}.');
                    }
                    else
                    {
                        $message = clienttranslate('${attachment_inject_code} has been unequipped from ${character_inject_code}.');
                    }

                    $theah->game->notify->all("attachmentUnequipped", clienttranslate($message), [
                        "player_id" => $event->playerId,
                        "attachment_inject_code" => $attachment->getInjectCode(),
                        "character_inject_code" => $character->getInjectCode(),
                        "attachmentId" => $attachment->Id,
                        "characterId" => $character->Id,
                        "modifiedResolve" => $modifiedResolve,
                        "modifiedCombat" => $modifiedCombat,
                        "modifiedFinesse" => $modifiedFinesse,
                        "modifiedInfluence" => $modifiedInfluence,
                    ]);

                    if ($character->Wounds >= $character->ModifiedResolve && ! $character->IsDying)
                    {
                        $character->IsDying = true;
                        $character->IsUpdated = true;
                        $character->unEquipAllAttachments($event->theah);
                        $destroyEvent = EventFactory::createCharacterDestroyedEvent($character->ControllerId, $character->Id, sprintf($this->game->translate("Has unequipped %s"), $attachment->Name));
                        $this->queueEvent($destroyEvent);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardDrawn:
                $handler = function (Theah $theah, EventCardDrawn $event)
                {
                    $card = $theah->game->playerDrawCard($event->playerId);
                    $card->Location = Game::LOCATION_HAND;
                    $card->IsUpdated = true;
    
                    $deck = $theah->game->getGameDeckObject();
                    $hand = $deck->getCardsInLocation(Game::LOCATION_HAND, $event->playerId);
                    $count = count($hand);
    
                    $theah->game->notify->player($event->playerId, "drawCard", clienttranslate('Private: You drew ${card_inject_code} because of ${reason}.'), [
                        'i18n' => ['card_name', 'reason'],
                        "card_inject_code" => $card->getInjectCode(),
                        "card" => $card->getPropertyArray($theah->game),
                        "reason" => $event->reason,
                    ]);
    
                    // Notify players that card has been added to hand
                    $theah->game->notify->all("drawCardMessage", clienttranslate('${player_name} drew a card into their Faction Hand because of ${reason}.'), [
                        'i18n' => ['reason'],
                        "playerId" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "reason" => $event->reason,
                        "count" => $count,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardAddedToCityDeck:
                $handler = function (Theah $theah, EventCardAddedToCityDeck $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $card->Location = Game::LOCATION_CITY_DECK;
                    $card->IsUpdated = true;

                    $deck = $theah->game->getGameDeckObject();
                    $deck->insertCardOnExtremePosition($event->cardId, Game::LOCATION_CITY_DECK, $event->onTop);

                    $message = $event->onTop 
                        ? clienttranslate('${player_name} added ${card_inject_code} to the top of the City Deck.') 
                        : clienttranslate('${player_name} sunk ${card_inject_code} to the bottom of the City Deck.');

                    // WHY card: deck cards (esp. just-revealed / city) are often absent from
                    // opponents' cardProperties. Seed logCardCache so sink/add log hover
                    // hydrates — inject codes alone fall back to "Name (Type)".
                    $theah->game->notify->all("cardAddedToCityDeck", $message, [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                        "card" => $card->getPropertyArray($theah->game),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardAddedToFactionDeck:
                $handler = function (Theah $theah, EventCardAddedToFactionDeck $event)
                {
                    $deckName = $theah->game->getPlayerFactionDeckName($event->playerId);
                    $card = $theah->getCardById($event->cardId);
                    $card->Location = $deckName;
                    // WHY: Mirror AddedToHand — deck ownership for later gambles.
                    $card->ControllerId = $event->playerId;
                    $card->IsUpdated = true;

                    // WHY: Helper inserts + fires factionDeckCount (raw insert would not).
                    $theah->game->insertCardOnPlayerFactionDeckExtreme($event->cardId, $event->playerId, $event->onTop);

                    $message = $event->onTop 
                        ? clienttranslate('${player_name} added ${card_inject_code} to the top of their Faction Deck.') 
                        : clienttranslate('${player_name} sunk ${card_inject_code} to the bottom of their Faction Deck.');

                    // WHY card: same as CityDeck sink — Monet reveal-then-sink and other
                    // faction-deck sinks need logCardCache seeded for text hover.
                    $theah->game->notify->all("message", $message, [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "card" => $card->getPropertyArray($theah->game),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardAddedToHand:
                $handler = function (Theah $theah, EventCardAddedToHand $event)
                {
                    //Move card in DB
                    $deck = $theah->game->getGameDeckObject();
                    $card = $theah->game->moveCard($event->cardId, Game::LOCATION_HAND, $event->playerId);
                    // WHY: moveCard does not set ControllerId. playerDrawCard does; this
                    // path must too or a later combat-card play / hand gate can attribute
                    // the card to a stale controller (Improvising thief, ControllerId 0).
                    $card->ControllerId = $event->playerId;
                    $card->IsUpdated = true;
                    $theah->addCardToWorld($card);

                    if ($event->hidden)
                    {
                        $theah->game->notify->player($event->playerId, "drawCard", clienttranslate('Private: You added ${card_inject_code} into your hand.'), [
                            "card_inject_code" => $card->getInjectCode(),
                            "card" => $card->getPropertyArray($theah->game),
                        ]);
        
                        // Notify players that card has been added to hand
                        $theah->game->notify->all("drawCardMessage", clienttranslate('${player_name} added a card into their Faction Hand.'), [
                            'i18n' => ['reason'],
                            "playerId" => $event->playerId,
                            "player_name" => $theah->game->getPlayerNameById($event->playerId),
                            "card_inject_code" => $card->getInjectCode(),
                            "count" => count($deck->getPlayerHand($event->playerId)),
                        ]);
                    }
                    else
                    {
                        // Notify players that card has been added to hand
                        $this->game->notify->all("cardAddedToHand", clienttranslate('${player_name} added ${card_inject_code} to their Faction Hand.'), [
                            "player_id" => $event->playerId,
                            "player_name" => $this->game->getPlayerNameById($event->playerId),
                            "card_inject_code" => $card->getInjectCode(),
                            "card" => $card->getPropertyArray($this->game),
                            "handCount" => count($deck->getPlayerHand($event->playerId)),
                        ]);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardAddedToCityDiscardPile:
                $handler = function (Theah $theah, EventCardAddedToCityDiscardPile $event)
                {
                    // WHY: moveCardInDeck — Character may be recreated below; Location is set on the (possibly new) instance.
                    $theah->game->moveCardInDeck($event->cardId, Game::LOCATION_CITY_DISCARD);

                    $card = $theah->getCardById($event->cardId);
                    $card->clearAbilityUsedFlags($theah);
                    if ($card instanceof Character)
                    {
                        //Character has been destroyed, so recreate it because it has no memory of past state
                        $fullClassname = get_class($card);
                        $pos = strrpos($fullClassname, '\\');
                        $className = substr($fullClassname, $pos + 2);
                        $card = $theah->game->instantiateCard($className, $card->Id);
                        $theah->addCardToWorld($card);
                    }
                    $card->Engaged = false;
                    $card->Location = Game::LOCATION_CITY_DISCARD;
                    $card->ControllerId = 0;
                    $card->IsUpdated = true;

                    $theah->game->notify->all("cardAddedToCityDiscardPile", clienttranslate('${card_inject_code} added to City Discard pile from ${location}.'), [
                        'i18n' => ['location'],
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                        "card" => $card->getPropertyArray($theah->game),
                        "location" => $event->fromLocation,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardDiscardedFromHand:
                $handler = function (Theah $theah, EventCardDiscardedFromHand $event)
                {
                    $deckObject = $theah->game->getGameDeckObject();
                    $card = $theah->getCardById($event->cardId);

                    // WHY OwnerId for discard pile: stolen cards (Improvising 01106, etc.)
                    // keep OwnerId as the faction owner while ControllerId is the thief.
                    // WHY ControllerId for hand UI: the card left the controller's hand.
                    $discardOwnerId = $card->OwnerId ?: $event->ownerId;
                    $handPlayerId = $card->ControllerId ?: $event->ownerId;
                    $discardPileName = $theah->game->getPlayerDiscardDeckName($discardOwnerId);

                    $theah->game->moveCard($card->Id, $discardPileName, 0, $card);
                    $card->IsUpdated = true;

                    // Notify players that card has been discarded from hand
                    $message = '${player_name} discarded ${card_inject_code}.';
                    if ($event->AsPlayed)
                        $message = '';
                    if ($event->AsPayment)
                        $message = '${player_name} discarded ${card_inject_code} as payment.';

                    $theah->game->notify->all("cardDiscardedFromHand", clienttranslate($message), [
                        "player_name" => $theah->game->getPlayerNameById($handPlayerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "playerId" => $handPlayerId,
                        "discardPlayerId" => $discardOwnerId,
                        "card" => $card->getPropertyArray($theah->game),
                        "handCount" => count($deckObject->getPlayerHand($handPlayerId)),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardDiscardedFromPlay:
                $handler = function (Theah $theah, EventCardDiscardedFromPlay $event)
                {
                    $discardPileName = $theah->game->getPlayerDiscardDeckName($event->ownerId);

                    // WHY: moveCardInDeck — Character may be recreated below; Location is set on the (possibly new) instance.
                    $theah->game->moveCardInDeck($event->cardId, $discardPileName);

                    $card = $theah->getCardById($event->cardId);
                    $ownerId = $card->OwnerId;
                    $controllerId = $card->ControllerId;

                    $card->clearAbilityUsedFlags($theah);
                    if ($card instanceof Character)
                    {
                        //Character has been destroyed, so recreate it because it has no memory of past state
                        $fullClassname = get_class($card);
                        $pos = strrpos($fullClassname, '\\');
                        $className = substr($fullClassname, $pos + 2);
                        $card = $theah->game->instantiateCard($className, $card->Id);
                        $theah->addCardToWorld($card);
                    }
                    $card->Location = $discardPileName;
                    $card->ControllerId = $controllerId;
                    $card->OwnerId = $ownerId;
                    $card->Engaged = false;
                    $card->IsUpdated = true;

                    if ($card->FaceDown)
                    {
                        $message = clienttranslate('[Hidden Card] discarded from ${location}.');
                    }
                    else
                    {
                        $message = clienttranslate('${card_inject_code} discarded from ${location}.');
                    }

                    $theah->game->notify->all("cardDiscardedFromPlay", clienttranslate($message), [
                        'i18n' => ['location'],
                        "playerId" => $event->ownerId,
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $event->cardId,
                        "card" => $card->getPropertyArray($theah->game),
                        "location" => $event->fromLocation,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardEngaged:
                $handler = function (Theah $theah, EventCardEngaged $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $card->Engaged = true;
                    $card->IsUpdated = true;

                    $theah->game->notify->all("cardEngaged", clienttranslate('${player_name} Engages ${card_inject_code}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                    ]);
                };
                $handler($this, $event);
                break;                

            case $event instanceof EventCardEngarded:
                $handler = function (Theah $theah, EventCardEngarded $event)
                {   
                    $card = $theah->getCardById($event->cardId);
                        $card->Engaged = false;
                    $card->IsUpdated = true;
    
                    $theah->game->notify->all("cardEngarded", clienttranslate('${player_name} En gardes ${card_inject_code}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardHidden:
                $handler = function (Theah $theah, EventCardHidden $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $theah->game->moveCard($event->cardId, Game::LOCATION_PERMANENTLY_HIDDEN, 0, $card);
                    $card->IsUpdated = true;
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardMoving:
                $handler = function (Theah $theah, EventCardMoving $event)
                {
                    $movedEvent = $theah->createEvent(Events::CardMoved);
                    if ($movedEvent instanceof EventCardMoved)
                    {
                        $movedEvent->initiatingPlayerId = $event->initiatingPlayerId;
                        $movedEvent->cardId = $event->cardId;
                        $movedEvent->fromLocation = $event->fromLocation;
                        $movedEvent->toLocation = $event->toLocation;
                        $movedEvent->engage = $event->engage;
                        $movedEvent->sourceId = $event->sourceId;
                        $movedEvent->abilityId = $event->abilityId;
                        // WHY: Depose/Retainer/Cornered deleteEventBatch must still catch the
                        // CardMoved row if a sibling Moving already converted before cancel.
                        $movedEvent->batchId = $event->batchId;
                    }
                    $theah->queueEvent($movedEvent);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardMoved:
                $handler = function (Theah $theah, EventCardMoved $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $theah->game->moveCard($card->Id, $event->toLocation, $card->ControllerId, $card);

                    if ($event->engage && ! $card->Engaged)
                        $card->Engaged = true;

                    $card->IsUpdated = true;
                    if ($card instanceof Character)
                    {
                        foreach ($card->Attachments as $attachmentId) {
                            $attachment = $theah->getAttachmentById($attachmentId);
                            if ($attachment == null)
                            {
                                continue;
                            }

                            $theah->game->moveCard($attachmentId, $event->toLocation, $attachment->ControllerId, $attachment);
                            $attachment->IsUpdated = true;
                        }
                    }

                    $message = clienttranslate('${card_inject_code} moved from ${fromLocation} to ${toLocation}');
                    if ($event->sourceId != 0)
                    {
                        $source = $theah->getCardById($event->sourceId);
                        $message .= clienttranslate(' due to: ${source_inject_code}.');
                        $sourceCode = $source->getInjectCode();
                    }
                    else
                    {
                        $message .= clienttranslate('.');
                        $sourceCode = "";
                    }

                    $theah->game->notify->all("cardMoved", $message, [
                        'i18n' => ['fromLocation', 'toLocation'],
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                        "fromLocation" => $event->fromLocation,
                        "toLocation" => $event->toLocation,
                        "engage" => $card->Engaged,
                        "source_inject_code" => $sourceCode,
                        "controllerId" => $card->ControllerId,
                    ]);
                };
                $handler($this, $event);    
                break;

            case $event instanceof EventCardRemovedFromCityDiscardPile:
                $handler = function (Theah $theah, EventCardRemovedFromCityDiscardPile $event)
                {
                    $card = $theah->getCardById($event->cardId);

                    $theah->game->notify->all("cardRemovedFromCityDiscardPile", clienttranslate('${card_name} removed from City Discard pile.'), [
                        'i18n' => ['card_name'],
                        "card_name" => $card->Name,
                        "card" => $card->getPropertyArray($theah->game),
                    ]);    
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardRemovedFromLocker:
                $handler = function (Theah $theah, EventCardRemovedFromLocker $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $theah->game->notify->all("cardRemovedFromLocker", clienttranslate('${card_inject_code} has been removed from ${player_name}\'s locker.'), [
                        "card_inject_code" => $card->getInjectCode(),
                        "playerId" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "cardId" => $card->Id
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardRemovedFromPlay:
                $handler = function (Theah $theah, EventCardRemovedFromPlay $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    // WHY: City Deck rows use location_arg 0. Passing ControllerId left
                    // recruited characters (Penya Forced) owned in the deck table.
                    $locationArg = ($event->toLocation == Game::LOCATION_CITY_DECK) ? 0 : $card->ControllerId;
                    $theah->game->moveCard($card->Id, $event->toLocation, $locationArg, $card);

                    // WHY: Same recreate as destroy / city-discard. EventCardRemovedFromPlay
                    // only moved location — Penya (and any Character shuffled back into the
                    // City Deck) kept ControllerId, wounds, and modified stats for a later muster.
                    if ($card instanceof Character && $event->toLocation == Game::LOCATION_CITY_DECK)
                    {
                        $fullClassname = get_class($card);
                        $pos = strrpos($fullClassname, '\\');
                        $className = substr($fullClassname, $pos + 2);
                        $card = $theah->game->instantiateCard($className, $card->Id);
                        $card->Location = Game::LOCATION_CITY_DECK;
                        $card->ControllerId = 0;
                        $card->OwnerId = 0;
                        $card->Engaged = false;
                        $theah->addCardToWorld($card);
                    }

                    $card->IsUpdated = true;

                    $message = clienttranslate('${card_inject_code} removed from play.');
                    if ($event->hidden)
                        $message = clienttranslate('[Hidden Card] removed from play.');

                    $theah->game->notify->all("cardRemovedFromPlay", $message, [
                        "card_inject_code" => $card->getInjectCode(),
                        "cardId" => $card->Id,
                        "toLocation" => $event->toLocation,
                    ]);
                };
                $handler($this, $event);
                break;
    
            case $event instanceof EventCardRemovedFromPlayerDiscardPile:
                $handler = function (Theah $theah, EventCardRemovedFromPlayerDiscardPile $event)
                {
                    if ($event->messageHidden)
                    {
                        $message = clienttranslate('[Hidden Card] removed from ${player_name}\'s discard pile.');
                    }
                    else
                    {
                        $message = clienttranslate('${card_inject_code} removed from ${player_name}\'s discard pile.');
                    }
                    $card = $theah->getCardById($event->cardId);
                    $theah->game->notify->all("cardRemovedFromPlayerDiscardPile", $message, [
                        "player_id" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "card" => $card->getPropertyArray($this->game),
                    ]);

                    if ($event->permanentlyHide)
                    {
                        // WHY: moveCard (not deck-only) — previously left Location stale = discard drift bug.
                        $theah->game->moveCard($event->cardId, Game::LOCATION_PERMANENTLY_HIDDEN, 0, $card);
                    }
                };
                $handler($this, $event);
                break;

                case $event instanceof EventCharacterCombatModified:
                    $handler = function (Theah $theah, EventCharacterCombatModified $event)
                    {
                        $character = $theah->getCharacterById($event->CharacterId);
                        $character->ModifiedCombat = max(0, $event->NewCombat);
                        $character->IsUpdated = true;

                        $theah->game->notify->all("characterCombatModified", clienttranslate('The combat of ${character_name} went from ${oldCombat} to ${newCombat} due to: ${reason}.'), [
                            'i18n' => ['character_name'],
                            "character_name" => $character->Name,
                            "characterId" => $character->Id,
                            "oldCombat" => $event->OldCombat, 
                            "newCombat" => $event->NewCombat,
                            "reason" => $event->Reason,
                        ]);
                    };
                    $handler($this, $event);
                    break;

                case $event instanceof EventCharacterFinesseModifed:
                    $handler = function (Theah $theah, EventCharacterFinesseModifed $event)
                    {
                        $character = $theah->getCharacterById($event->CharacterId);
                        // WHY: Callers always mean a delta (Old→New from a snapshot). Applying
                        // absolute NewFinesse loses earlier queued adjustments when several
                        // sources clear on the same EventDuelEnd (Elena Sorcery-line bonus,
                        // Assassin's Garb, Soline absorb undo) — last absolute write wins and
                        // Finesse sticks high after the duel. Apply New−Old against the live
                        // value; notify with the actual before/after so the UI stays in sync.
                        $oldFinesse = $character->ModifiedFinesse;
                        $delta = $event->NewFinesse - $event->OldFinesse;
                        $character->ModifiedFinesse = max(0, $oldFinesse + $delta);
                        $character->IsUpdated = true;
    
                        $theah->game->notify->all("characterFinesseModifed", clienttranslate('The finesse of ${character_name} went from ${oldFinesse} to ${newFinesse} due to: ${reason}.'), [
                            'i18n' => ['character_name'],
                            "character_name" => $character->Name,
                            "characterId" => $character->Id,
                            "oldFinesse" => $oldFinesse,
                            "newFinesse" => $character->ModifiedFinesse,
                            "reason" => $event->Reason,
                        ]);
                    };
                    $handler($this, $event);
                    break;
    
                case $event instanceof EventCharacterInfluenceModified:
                    $handler = function (Theah $theah, EventCharacterInfluenceModified $event)
                    {
                        $character = $theah->getCharacterById($event->CharacterId);
                        if ($character->DashedInfluence)
                        {
                            return;
                        }
                    
                        $character->ModifiedInfluence = max(0, $event->NewInfluence);
                        $character->IsUpdated = true;

                        $theah->game->notify->all("characterInfluenceModified", clienttranslate('The influence of ${character_inject_code} went from ${oldInfluence} to ${newInfluence} due to: ${reason}.'), [
                            "character_inject_code" => $character->getInjectCode(),
                            "characterId" => $character->Id,
                            "oldInfluence" => $event->OldInfluence, 
                            "newInfluence" => $event->NewInfluence,
                            "reason" => $event->Reason,
                        ]);
                    };
                    $handler($this, $event);
                    break;

                case $event instanceof EventCardMustered:
                    $handler = function (Theah $theah, EventCardMustered $event)
                    {
                        //Update the character's location in the DB
                        $card = $theah->getCardById($event->cardId);
                        $theah->game->moveCard($event->cardId, $event->location, $event->playerId, $card);
                        $card->ControllerId = $event->playerId;
                        $card->IsUpdated = true;
                        $theah->addCardToWorld($card);

                        // Notify players of mustered character
                        $theah->game->notify->all("cardMustered", clienttranslate('${player_name} plays ${card_inject_code} at ${location}.'), [
                            'i18n' => ['location'],
                            "player_id" => $event->playerId,
                            "player_name" => $theah->game->getPlayerNameById($event->playerId),
                            "card_inject_code" => $card->FaceDown ? clienttranslate('[Hidden]') : $card->getInjectCode(),
                            "location" => $event->location,
                            "card" => $card->getPropertyArray($theah->game),
                        ]);

                    };
                    $handler($this, $event);
                    break;

                case $event instanceof EventCharacterMustered:
                    $handler = function (Theah $theah, EventCharacterMustered $event)
                    {
                        //Capture the muster source location before the move so card handlers
                        //(which run after this central handler) can branch on it.
                        $character = $theah->getCardById($event->characterId);
                        if ($character !== null && $event->fromLocation === '')
                        {
                            $event->fromLocation = $character->Location;
                        }

                        //Update the character's location in the DB
                        $character = $theah->getCardById($event->characterId);
                        $theah->game->moveCard($event->characterId, $event->location, $event->playerId, $character);
                        $character->ControllerId = $event->playerId;
                        $character->IsUpdated = true;
                        $theah->addCardToWorld($character);        

                        $message = clienttranslate('${player_name} musters ${character_inject_code} at ${location}.');
                        if ($event->location != Game::LOCATION_PLAYER_HOME)
                            $message = clienttranslate('${player_name} plays ${character_inject_code} at ${location}.');
        
                        // Notify players of mustered character
                        $theah->game->notify->all("cardMustered", $message, [
                            'i18n' => ['location'],
                            "player_id" => $event->playerId,
                            "player_name" => $theah->game->getPlayerNameById($event->playerId),
                            "character_inject_code" => $character->getInjectCode(),
                            "location" => $event->location,
                            "card" => $character->getPropertyArray($theah->game),
                        ]);

                        // WHY: Play Brute musters from HAND — client needs cardRemovedFromHand.
                        // Stefano (_05Coleman) can muster from the dueling line via Maneuver;
                        // he already left hand when played as a combat card, so re-firing
                        // cardRemovedFromHand would corrupt the hand-count UI.
                        if ($character instanceof Brute && $event->fromLocation == Game::LOCATION_HAND)
                        {
                            $deck = $theah->game->getGameDeckObject();
                            $theah->game->notify->all("cardRemovedFromHand", '', [
                                "playerId" => $event->playerId,
                                "cardId" => $event->characterId,
                                'handCount' => count($deck->getPlayerHand($event->playerId)),
                            ]);
                        }
                    };
                    $handler($this, $event);
                    break;

            case $event instanceof EventCharacterRecruited:
                $character = $this->cards[$event->characterId];
                $character->ControllerId = $event->playerId;
                $character->IsUpdated = true;

                // Notify players of recruited character
                $message = clienttranslate('${player_name} recruits ${character_inject_code} at a cost of ${cost} Wealth.');
                if ($event->discount > 0)
                {
                    $message .= clienttranslate(' (with a discount of ${discount}).');
                    if ($event->explanations != '')
                    {
                        $message .= clienttranslate('<br>${explanations}');
                    }
                }
                $this->game->notify->all("characterRecruited", $message, [
                    "player_id" => $event->playerId,
                    "player_name" => $this->game->getPlayerNameById($event->playerId),
                    "character_inject_code" => $character->getInjectCode(),
                    "characterId" => $character->Id,
                    "discount" => $event->discount,
                    "cost" => $event->cost,
                    "explanations" => $event->explanations,
                ]);
                break;

            case $event instanceof EventCityCardAddedToLocation:
                $handler = function (Theah $theah, EventCityCardAddedToLocation $event)
                {
                    $card = $theah->game->getCardObjectFromDb($event->cardId);
                    $theah->game->moveCard($event->cardId, $event->location, 0, $card);
                    $card->IsUpdated = true;
                    $theah->addCardToWorld($card);
                    
                    // Notify players that card has been played
                    $theah->game->notify->all("cityCardAddedToLocation", clienttranslate('${card_inject_code} added to ${location}.'), [
                        'i18n' => ['location'],
                        "card_inject_code" => $card->getInjectCode(),
                        "location" => $event->location,
                        "card" => $card->getPropertyArray($theah->game)
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCombatCardAnnounced:
                $handler = function (Theah $theah, EventCombatCardAnnounced $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    // WHY card: combat cards live in the announcer's private hand, so
                    // opponents never have them in cardProperties. format_string_recursive_with_injection
                    // seeds logCardCache from notify args (objects with id+type) so the
                    // announce log hover hydrates before reactions like Reaction_02039 fire.
                    $theah->game->notify->all("message", clienttranslate('${player_name} announces ${card_inject_code} as their Combat Card.'), [
                        "player_name" => $this->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "card" => $card->getPropertyArray($theah->game),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventLocationBecomesUncontrolled:
                $handler = function (Theah $theah, EventLocationBecomesUncontrolled $event)
                {
                    $location = $theah->getCityLocation($event->location);
                    // WHY: Stamp before clear — hub runs before cards; Molotov / similar need
                    // the prior controller. Prefer in-memory CityLocation (same-request writes).
                    if ($event->previousControllerId == 0)
                    {
                        $event->previousControllerId = $location->Controller;
                    }
                    $theah->game->setControllerForLocation($location->Name, 0);
                    $location->Controller = 0;
        
                    $theah->game->notify->all("locationUncontrolled", clienttranslate('${location_name} is now uncontrolled.'), [
                        "i18n" => ["location_name"],
                        "location_name" => $location->Name,
                        "location" => $location->Name,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventLocationClaimed:
                $handler = function (Theah $theah, EventLocationClaimed $event)
                {
                    // WHY: Stamp before overwrite — same hub-before-cards timing as Uncontrolled.
                    if ($event->previousControllerId == 0)
                    {
                        $event->previousControllerId = $this->cityLocations[$event->location]->Controller;
                    }
                    $theah->game->setControllerForLocation($event->location, $event->playerId);
                    $this->cityLocations[$event->location]->Controller = $event->playerId;

                    $theah->game->notify->all("locationClaimed", clienttranslate('${player_name} Claimed <strong>${location_name}</strong>.'), [
                        'i18n' => ['card_name', 'location_name'],
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "location_name" => $event->location,
                        "playerId" => $event->playerId,
                        "location" => $event->location,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventPressureOccuring:
                $handler = function (Theah $theah, EventPressureOccuring $event)
                {
                    $pressureTypes = implode(", ", $event->pressureTypes);
                    if ($event->performerId != 0)
                    {
                        $performer = $theah->getCharacterById($event->performerId);
                        $theah->game->notify->all("message", clienttranslate('${player_name} is Pressuring ${location} with ${performer_inject_code} using ${pressureTypes}.'), [
                            'i18n' => ['location'],
                            "player_name" => $this->game->getPlayerNameById($event->playerId),
                            "performer_inject_code" => $performer->getInjectCode(),
                            "location" => $event->location,
                            "pressureTypes" => $pressureTypes,
                        ]);
                    }
                    else
                    {
                        $theah->game->notify->all("message", clienttranslate('${player_name} is Pressuring ${location} using ${pressureTypes}.'), [
                            'i18n' => ['location'],
                            "player_name" => $this->game->getPlayerNameById($event->playerId),
                            "location" => $event->location,
                            "pressureTypes" => $pressureTypes,
                        ]);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventLocationPressured:
                $handler = function (Theah $theah, EventLocationPressured $event)
                {
                    $performer = $event->performerId ? $theah->getCharacterById($event->performerId) : null;
                    $performerInjectCode = $performer ? $performer->getInjectCode() : "";
                    $theah->game->notify->all("message", clienttranslate('${player_name} chose ${performer_inject_code} to Pressure ${location}.
                    <br>Pressure Type: ${pressureType}
                    <br>Totals: ${totals}'), [
                        'i18n' => ['location', 'pressureType'],
                        "player_name" => $this->game->getPlayerNameById($event->playerId),
                        "performer_inject_code" => $performerInjectCode,
                        "location" => $event->location,
                        "pressureType" => $event->pressureType,
                        "totals" => $event->totalsExplanation,
                    ]);

                    $pressureResultEvent = EventFactory::createLocationPressureResultEvent(
                        $event->playerId, 
                        $event->performerId, 
                        $event->location, 
                        $event->pressureType, 
                        $event->success, 
                        $event->totalsExplanation, 
                        $event->highDramaBasicAction, 
                        $event->abilityId);
                    $theah->queueEvent($pressureResultEvent);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventLocationPressureResult:
                $handler = function (Theah $theah, EventLocationPressureResult $event)
                {
                    $theah->game->notify->all("message", clienttranslate('Pressure Result: ${result}.'), [
                        "result" => $event->success ? clienttranslate("SUCCESS") : clienttranslate("FAILED"),
                    ]);

                    if ($event->highDramaBasicAction)
                    {
                        if ($event->success)
                        {
                            if ($theah->canLocationBeClaimedBy($event->playerId, $event->location))
                            {
                                $claimEvent = EventFactory::createLocationClaimedEvent($event->playerId, $event->performerId, $event->location);
                                $theah->queueEvent($claimEvent);
                            }
                            else
                            {
                                $theah->game->notify->all("message", clienttranslate('${location} cannot be claimed.'), [
                                    'i18n' => ['location'],
                                    'location' => $event->location,
                                ]);
                            }
                        }

                        $actionResolvedEvent = EventFactory::createActionResolvedEvent($event->playerId);
                        $theah->queueEvent($actionResolvedEvent);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventManeuverUsed:
                $handler = function (Theah $theah, EventManeuverUsed $event)
                {
                    $theah->game->notify->all('maneuverUsed', '', [
                        "playerId" => $event->playerId,
                        "ownerId" => $event->ownerId,
                        "maneuverId" => $event->maneuverId,
                        "used" => $event->used,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventReknownAddedToCard:
                $handler = function (Theah $theah, EventReknownAddedToCard $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $card->Reknown += $event->amount;
                    $card->IsUpdated = true;

                    // Notify players that the player has lost reknown
                    $theah->game->notify->all("reknownUpdatedOnCard", clienttranslate('${player_name} added ${amount} Renown to ${card_name} (${total} now on card).'), [
                        'i18n' => ['card_name'],
                        "player_name" => $this->game->getPlayerNameById($event->playerId),
                        "cardId" => $card->Id,
                        "card_name" => $card->Name,
                        "amount" => $event->amount,
                        "total" => $card->Reknown
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventReknownRemovedFromCard:
                $handler = function (Theah $theah, EventReknownRemovedFromCard $event)
                {
                    $card = $theah->getCardById($event->cardId);
                    $card->Reknown -= $event->amount;
                    if ($card->Reknown < 0)
                        $card->Reknown = 0;
                    $card->IsUpdated = true;

                    // Notify players that the player has lost reknown
                    $theah->game->notify->all("reknownUpdatedOnCard", clienttranslate('${player_name} removed ${amount} Renown from ${card_name} (${total} now on card).'), [
                        'i18n' => ['card_name'],
                        "player_name" => $this->game->getPlayerNameById($event->playerId),
                        "cardId" => $card->Id,
                        "card_name" => $card->Name,
                        "amount" => $event->amount,
                        "total" => $card->Reknown
                    ]);
                };
                $handler($this, $event);
                break;
    
            case $event instanceof EventPlayerLosesReknown:
                $handler = function (Theah $theah, EventPlayerLosesReknown $event)
                {
                    $playerId = $event->playerId;
                    $db = $theah->getDBObject();
                    $reknown = $db->getPlayerReknown($playerId);
                    if ($reknown > 0) 
                    {
                        $reknown -= $event->amount;
                        if ($reknown < 0)
                        {
                            //Adjust the amount to be the amount that will be lost
                            $event->amount = $reknown;
                            $reknown = 0;
                        }

                        $db->setPlayerReknown($playerId, $reknown);

                        // Notify players that the player has lost reknown
                        $this->game->notify->all("playerReknownUpdated", clienttranslate('${player_name} loses ${amount} Renown (now at ${total}).'), [
                            "player_id" => $event->playerId,
                            "player_name" => $this->game->getPlayerNameById($playerId),
                            "amount" => $event->amount,
                            "total" => $reknown,
                        ]);
                    }   
                };
                $handler($this, $event);
                break;

            case $event instanceof EventPlayerGainsReknown:
                $handler = function (Theah $theah, EventPlayerGainsReknown $event)
                {
                    $playerId = $event->playerId;
                    $db = $theah->getDBObject();
                    $reknown = $db->getPlayerReknown($playerId);
                    $reknown += $event->amount;
                    $db->setPlayerReknown($playerId, $reknown);

                    // Notify players that the player has gained reknown
                    $this->game->notify->all("playerReknownUpdated", clienttranslate('${player_name} gains ${amount} Renown (now at ${total}).'), [
                        "player_id" => $event->playerId,
                        "player_name" => $this->game->getPlayerNameById($playerId),
                        "amount" => $event->amount,
                        "total" => $reknown,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventReactionUsed:
                $handler = function (Theah $theah, EventReactionUsed $event)
                {
                    $theah->game->notify->all("reactionUsed", '', [
                        "playerId" => $event->playerId,
                        "ownerId" => $event->ownerId,
                        "reactionId" => $event->reactionId,
                        "used" => $event->used,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventRenownAddedToLocation:
                //Update the reknown for the location in the database
                $reknown = $this->game->getRenownForLocation($event->location) + $event->amount;
                $this->game->setReknownForLocation($event->location, $reknown);

                $this->cityLocations[$event->location]->Renown += $event->amount;

                // Notify players that the player has lost reknown
                $this->game->notify->all("renownAddedToLocation", clienttranslate('${amount} Renown ADDED to ${location} ${source}.'), [
                    'i18n' => ['location'],
                    "location" => $event->location,
                    "amount" => $event->amount,
                    "source" => empty($event->description) ? "" : clienttranslate("by") . " " . $event->description
                ]);

                break;

            case $event instanceof EventRenownRemovedFromLocation:

                // WHY: Clamp at 0. Matches EventReknownRemovedFromCard. Prevents bugs where
                // multiple opponents queue removes against the same location (e.g. _01150
                // Parley Gone Wrong) from driving Renown negative.
                // WHY removeAll: Shifting Tides (_01151) must clear after city-card reveal
                // Forced (e.g. Blood in the Water) have added Renown — amount is unknown
                // at queue time, so read live Renown when this event processes.
                $current = $this->game->getRenownForLocation($event->location);
                // isset: older serialized events may lack removeAll (typed prop would throw).
                $amount = (isset($event->removeAll) && $event->removeAll) ? $current : $event->amount;
                if ($amount <= 0)
                {
                    break;
                }

                $reknown = max(0, $current - $amount);
                $this->game->setReknownForLocation($event->location, $reknown);

                $this->cityLocations[$event->location]->Renown = $reknown;

                // Notify players that the player has lost reknown
                $this->game->notify->all("renownRemovedFromLocation", clienttranslate('${amount} Renown REMOVED from ${location} ${source}.'), [
                    'i18n' => ['location'],
                    "location" => $event->location,
                    "amount" => $amount,
                    "source" => empty($event->source) ? "" : clienttranslate("by") . " " . $event->source
                ]);

                break;

            case $event instanceof EventSchemeCardRevealed:
                $scheme = $this->getSchemeById($event->schemeId);
                $this->cards[$event->schemeId] = $scheme;

                $scheme->Location = $event->location;
                $scheme->IsUpdated = true;

                // Notify players of selected scheme
                $this->game->notify->all("approachSchemePlayed", clienttranslate('${player_name} plays ${scheme_inject_code} as their Approach Scheme.'), [
                    "player_name" => $event->playerName,
                    "scheme_inject_code" => $scheme->getInjectCode(),
                    "player_id" => $event->playerId,
                    "scheme" => $scheme->getPropertyArray($this->game),
                ]);

                break;

            case $event instanceof EventSchemeMovedToCity:
                $event->scheme->Location = $event->location;
                $event->scheme->IsUpdated = true;
                
                //Card is now in city
                $this->cards[$event->scheme->Id] = $event->scheme;
                break;

            case $event instanceof EventTechniqueUsed:
                $handler = function (Theah $theah, EventTechniqueUsed $event)
                {
                    $theah->game->notify->all("techniqueUsed", '', [
                        "playerId" => $event->playerId,
                        "ownerId" => $event->ownerId,
                        "techniqueId" => $event->techniqueId,
                        "used" => $event->used,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCharacterTargeted:
                // WHY: Challenge framework pick queues CharacterTargeted before
                // ChallengeIssued. Redirect reactions (Vittoria) rewrite targetId on
                // re-release — keep CHOSEN_TARGET in sync so stIssueChallenge uses
                // the Thug. Only when abilityId matches the in-flight CHOSEN_ACTION
                // (avoid stomping unrelated CharacterTargeted from Risks etc.).
                $handler = function (Theah $theah, EventCharacterTargeted $event)
                {
                    $chosenAction = $theah->game->globals->get(Game::CHOSEN_ACTION, '');
                    if ($chosenAction !== '' && $event->abilityId == $chosenAction)
                    {
                        $theah->game->globals->set(Game::CHOSEN_TARGET, $event->targetId);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventChallengeIssued:
                $handler = function ($theah, EventChallengeIssued $event)
                {
                    $challenger = $theah->cards[$event->challengerId];
                    $challenger->addCondition(GAME::DUEL_CHALLENGER);
                    
                    $defender = $theah->cards[$event->defenderId];
                    $defender->addCondition(GAME::DUEL_DEFENDER);

                    // WHY: Snapshot before ChallengeIssued reactions (Stiletto) can destroy
                    // either participant and wipe Modified* via EventCharacterDestroyed recreate.
                    $theah->game->globals->set(Game::CHALLENGE_LAST_KNOWN_CHALLENGER, serialize($challenger));
                    $theah->game->globals->set(Game::CHALLENGE_LAST_KNOWN_DEFENDER, serialize($defender));

                    $statUsed = $theah->game->globals->get(Game::CHALLENGE_STAT);
                    
                    $message = clienttranslate('${player_name} has chosen ${challenger_inject_code} to Challenge ${defender_inject_code}. ');

                    switch ($statUsed)
                    {
                        case Game::STAT_COMBAT:
                            $message .= clienttranslate('<br>The Duel will use the Combat stat. ');
                            break;
                        case Game::STAT_FINESSE:
                            $message .= clienttranslate('<br>The Duel will use the Finesse stat. ');
                            break;
                        case Game::STAT_INFLUENCE:
                            $message .= clienttranslate('<br>The Duel will use the Influence stat. ');
                            break;
                            
                    }
                    $technique = null;
                    $techniqueOwner = null;
                    if ($event->activatedTechniqueId)
                    {
                        $message .= clienttranslate('<br>${player_name} will activate Technique [${technique_name}] from ${technique_inject_code} for the Challenge.');
                        $technique = $theah->getTechniqueById($event->activatedTechniqueId);
                        $techniqueOwner = $technique->getOwningCard($theah);
                    }
                    else
                    {
                        $message .= clienttranslate('<br>No Technique will be activated for the Challenge.');
                    }
                                            
                    $theah->game->notify->all("challengeIssued", $message, [
                        'i18n' => ['technique_name'],
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "challenger_inject_code" => $challenger->getInjectCode(),
                        "defender_inject_code" => $defender->getInjectCode(),
                        "technique_name" => $technique?->Name,
                        "technique_inject_code" => $techniqueOwner?->getInjectCode(),
                        "challengerId" => $challenger->Id,
                        "defenderId" => $defender->Id,
                        // WHY: raw Combat/Finesse/Influence for client CSS class — not translated.
                        "challengeStat" => $statUsed,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventChallengerSwapped:
                $handler = function ($theah, EventChallengerSwapped $event)
                {
                    $challenger = $theah->getCharacterById($event->oldChallengerId);
                    $newChallenger = $theah->getCharacterById($event->newChallengerId);

                    $theah->game->notify->all("challengerSwapped", clienttranslate('${player_name} has swapped ${challenger_inject_code} for ${new_challenger_inject_code}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "challenger_inject_code" => $challenger->getInjectCode(),
                        "new_challenger_inject_code" => $newChallenger->getInjectCode(),
                        "oldChallengerId" => $event->oldChallengerId,
                        "newChallengerId" => $event->newChallengerId,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCharacterPutIntoApproachDeck:
                $handler = function ($theah, EventCharacterPutIntoApproachDeck $event)
                {
                    $character = $theah->getCharacterById($event->characterId);
                    $wasInPlay = $character !== null && ($theah->cardInCity($character) || $character->Location == Game::LOCATION_PLAYER_HOME);

                    $character = $theah->game->moveCard($event->characterId, Game::LOCATION_APPROACH, $event->playerId, $character);
                    $character->OwnerId = $event->playerId;
                    $character->ControllerId = $event->playerId;
                    //Reset in-play state — a card in the Approach deck has no memory of its prior life
                    $character->Wounds = 0;
                    $character->WoundsHealedIncoming = 0;
                    $character->IsDying = false;
                    $character->Engaged = false;
                    $character->IsUpdated = true;
                    $theah->addCardToWorld($character);

                    if ($wasInPlay)
                    {
                        $theah->game->notify->all("cardRemovedFromPlay", clienttranslate('${card_inject_code} removed from play.'), [
                            "card_inject_code" => $character->getInjectCode(),
                            "cardId" => $character->Id,
                            "toLocation" => Game::LOCATION_APPROACH,
                        ]);
                    }

                    $theah->game->notify->all("message", clienttranslate('${character_inject_code} has been put into ${player_name}\'s Approach Deck.'), [
                        "character_inject_code" => $character->getInjectCode(),
                        "player_name" => $theah->game->getPlayerNameById($event->playerId)
                    ]);

                    $theah->game->notify->player($event->playerId, "approachCardsReceived",
                        clienttranslate(''), [
                            "cards" => [$character->getPropertyArray($theah->game)]
                        ]);

                };
                $handler($this, $event);
                break;
                    
            case $event instanceof EventCharacterIntervened:
                $handler = function ($theah, EventCharacterIntervened $event)
                {
                    $oldTarget = $theah->cards[$event->oldTargetId];
                    $newTarget = $theah->cards[$event->newTargetId];
                    $theah->game->notify->all("characterIntervened", clienttranslate('${player_name} has chosen to have ${intervener_inject_code} INTERVENE in the Challenge in place of ${target_inject_code}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "intervener_inject_code" => $newTarget->getInjectCode(),
                        "target_inject_code" => $oldTarget->getInjectCode(),
                        "oldTargetId" => $oldTarget->Id,
                        "newTargetId" => $newTarget->Id,
                    ]);
                };
                $handler($this, $event);
                break;
                        
            case $event instanceof EventDefenderSwapped:
                $handler = function ($theah, EventDefenderSwapped $event)
                {
                    $defender = $theah->getCharacterById($event->oldDefenderId);
                    $newDefender = $theah->getCharacterById($event->newDefenderId);

                    $theah->game->notify->all("defenderSwapped", clienttranslate('${player_name} has swapped ${defender_inject_code} for ${new_defender_inject_code}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "defender_inject_code" => $defender->getInjectCode(),
                        "new_defender_inject_code" => $newDefender->getInjectCode(),
                        "oldDefenderId" => $event->oldDefenderId,
                        "newDefenderId" => $event->newDefenderId,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventGenerateChallengeThreat:
                $handler = function ($theah, EventGenerateChallengeThreat $event)
                {
                    // WHY: Shared with Accept UI preview — locker challenger base Threat.
                    // skipBaseStatThreat: Katain effects-only copy already seeded totals.
                    $theah->applyAbsentActorBaseChallengeThreat($event);

                    foreach ($event->explanations as $explanation) {
                        $theah->game->notify->all("message", $theah->game->translate($explanation));
                    }
                    
                    $theah->game->globals->set(Game::CHALLENGER_THREAT, $event->actorThreat);
                    $theah->game->globals->set(Game::DEFENDER_THREAT, $event->adversaryThreat);
                    $theah->game->globals->set(Game::DEFENDER_THREAT_IS_LETHAL, $event->adversaryThreatIsLethal);

                    // WHY: getCardById (not $theah->cards[]) — dead participants sit in Locker-*
                    // which buildCity deliberately omits. Accept-with-dead-challenged still runs
                    // GenerateThreat before Resolution fizzles.
                    $actor = $theah->getCardById($event->actorId);
                    $adversary = $theah->getCardById($event->adversaryId);
                    if (
                        ! ($actor instanceof Character)
                        || $theah->game->characterIsInDiscardOrLocker($actor)
                    )
                    {
                        $lastKnown = $theah->game->getChallengeLastKnownCharacter($event->actorId);
                        if ($lastKnown !== null)
                        {
                            $actor = $lastKnown;
                        }
                    }
                    if (
                        ! ($adversary instanceof Character)
                        || $theah->game->characterIsInDiscardOrLocker($adversary)
                    )
                    {
                        $lastKnown = $theah->game->getChallengeLastKnownCharacter($event->adversaryId);
                        if ($lastKnown !== null)
                        {
                            $adversary = $lastKnown;
                        }
                    }

                    $actorName = $actor instanceof Character ? $actor->Name : clienttranslate('Unknown');
                    $adversaryName = $adversary instanceof Character ? $adversary->Name : clienttranslate('Unknown');

                    $message = clienttranslate('${actor_name} has ${actor_threat} total Threat for the Challenge. ${adversary_name} has ${adversary_threat} total Threat. ');
                    if ($event->adversaryThreatIsLethal)
                    {
                        $message .= clienttranslate('${adversary_name} has LETHAL Threat.');
                    }

                    $theah->game->notify->all("message", $message, [
                        "actor_name" => $actorName,
                        "actor_threat" => $event->actorThreat,
                        "adversary_name" => $adversaryName,
                        "adversary_threat" => $event->adversaryThreat,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventTechniqueActivated:
                $handler = function ($theah, EventTechniqueActivated $event)
                {
                    $technique = $theah->getTechniqueById($event->techniqueId);
                    if (!$event->copied)
                        $technique->setUsed($theah, true);

                    $theah->game->notify->all("techniqueActivated", clienttranslate('${player_name} has activated the Technique [${technique_name}].'), [
                        'i18n' => ['technique_name'],
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "technique_name" => $technique->Name,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventTechniqueCanceled:
                $handler = function (Theah $theah, EventTechniqueCanceled $event)
                {
                    $theah->recordCanceledAbilityInDuelTable(
                        'technique',
                        $event->techniqueId,
                        $event->countsAsMainTechnique
                    );
                };
                $handler($this, $event);
                break;

            case $event instanceof EventResolveTechnique:
                $handler = function ($theah, EventResolveTechnique $event)
                {
                    $technique = $theah->getTechniqueById($event->techniqueId);
                    if ($event->inDuel)
                    {
                        $duelId = $theah->game->globals->get(Game::DUEL_ID);
                        $round = $theah->game->globals->get(Game::DUEL_ROUND);
                        $owningCard = $technique->getOwningCard($theah);
                        $name = substr(addslashes($owningCard->Name) . ": " . addslashes($technique->Name), 0, 500);
                        $isMain = $theah->game->globals->get(Game::CHOSEN_TECHNIQUE_IS_MAIN, false) ? 1 : 0;
                        $sql = "INSERT INTO duel_round_technique (duel_id, round, technique_id, technique_name, technique_is_main) VALUES ($duelId, $round, '{$event->techniqueId}', '$name', $isMain)";
                        $event->theah->game->DbQuery($sql);    
                    }
                };
                $handler($this, $event);
                break;
                
            case $event instanceof EventDuelCalculateTechniqueValues:
                //This is a post-handling event
                $handler = function ($theah, EventDuelCalculateTechniqueValues $event)
                {
                    $duelId = $theah->game->globals->get(Game::DUEL_ID);
                    $round = $theah->game->globals->get(Game::DUEL_ROUND);
                    $actor = $theah->cards[$event->actorId];
                    $technique = $theah->getTechniqueById($event->techniqueId);
                    $owningCard = $technique->getOwningCard($theah);

                    //Get the combat cards played in this round to determine if any are dashed
                    $dashedRiposte = true;
                    $dashedParry = true;
                    $dashedThrust = true;
                    $sql = "SELECT combat_card_id FROM duel_round_combat_card where duel_id = $duelId AND round = {$round}";
                    $db = $theah->getDBObject();
                    $combatCardIds = $db->getCollection($sql);
                    if (count($combatCardIds) == 0)
                    {
                        $dashedRiposte = false;
                        $dashedParry = false;
                        $dashedThrust = false;
                    }
                    
                    foreach ($combatCardIds as $combatCardId)
                    {
                        $combatCard = $theah->getCardById($combatCardId['combat_card_id']);
                        if (!$combatCard->DashedRiposte)
                            $dashedRiposte = false;
                        if (!$combatCard->DashedParry)
                            $dashedParry = false;
                        if (!$combatCard->DashedThrust)
                            $dashedThrust = false;
                    }

                    if ($dashedRiposte && $event->riposte > 0)
                    {
                        $event->riposte = 0;
                        $event->explanations[] = $theah->game->translate("Combat Card(s) Riposte is dashed so Technique Riposte will not be applied.");
                    }
                    if ($dashedParry && $event->parry > 0)
                    {
                        $event->parry = 0;
                        $event->explanations[] = $theah->game->translate("Combat Card(s) Parry is dashed so Technique Parry will not be applied.");
                    }
                    if ($dashedThrust && $event->thrust > 0)
                    {
                        $event->thrust = 0;
                        $event->explanations[] = $theah->game->translate("Combat Card(s) Thrust is dashed so Technique Thrust will not be applied.");
                    }

                    // WHY: Ren (_01121) -1 Parry once/round — after Technique Parry is on
                    // the event (card loop) and dashed zeroing, before DB write.
                    _01121::applyAdversaryParryReductionToTechnique($event);

                    foreach ($event->explanations as $explanation) {
                        $theah->game->notify->all("message", $theah->game->translate($explanation));
                    }

                    $results = $theah->getDBObject()->updateRoundWithCombatStats($duelId, $round, "technique", $event->riposte, $event->parry, $event->thrust);
                    $effects = "";

                    $riposteText = $theah->game->translate("Riposte");
                    $parryText = $theah->game->translate("Parry");
                    $thrustText = $theah->game->translate("Thrust");
                    if ($results["riposte"] > 0) 
                    {
                        $effects .= "<p>{$riposteText} +{$results["riposte"]}";
                    }
                    if ($results["parry"] > 0) 
                    {
                        $effects .= "<p>{$parryText} +{$results["parry"]}";
                    }
                    if ($results["thrust"] > 0) 
                    {
                        $effects .= "<p>{$thrustText} +{$results["thrust"]}";
                    }

                    if ($results["riposte"] < 0) 
                    {
                        $effects .= "<p>{$riposteText} {$results["riposte"]}";
                    }
                    if ($results["parry"] < 0) 
                    {
                        $effects .= "<p>{$parryText} {$results["parry"]}";
                    }
                    if ($results["thrust"] < 0) 
                    {
                        $effects .= "<p>{$thrustText} {$results["thrust"]}";
                    }

                    $challengerId = $theah->getDuelChallengerId();
                    $challeger = $theah->getCharacterById($challengerId);
                    $defenderId = $theah->getDuelDefenderId();
                    $defender = $theah->getCharacterById($defenderId);

                    $challengerThreatIsLethal = $results['challengerThreatIsLethal'];
                    $defenderThreatIsLethal = $results['defenderThreatIsLethal'];

                    $challengerThreatIsLethalText = $challengerThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $challeger->getInjectCode()) : "";
                    $defenderThreatIsLethalText = $defenderThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $defender->getInjectCode()) : "";

                    $effects .= "<p>At the end of the round, the following will occur:</p>";
                    if ($results["endingChallengerThreatBefore"] != $results["endingChallengerThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $results["endingChallengerThreatAfter"], $challengerThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $challengerThreatIsLethalText);

                    if ($results["endingDefenderThreatBefore"] != $results["endingDefenderThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $results["endingDefenderThreatAfter"], $defenderThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $defenderThreatIsLethalText);

                    $deck = $theah->game->getGameDeckObject();
                    $theah->game->notify->all("updateRoundWithCombatStats", clienttranslate('Duel Update: ${character_inject_code} adds the Technique [<strong>${effect_name}</strong>] from ${card_inject_code}. ${effects}'), [
                        'i18n' => ['character_name', 'effect_name', 'effects'],
                        "round" => $round,
                        "mode" => "technique",
                        "character_inject_code" => $actor->getInjectCode(),
                        "card_inject_code" => $owningCard->getInjectCode(),
                        "cardName" => $owningCard->Name,
                        "effect_name" => $technique->Name,
                        "effectName" => $technique->Name,
                        "effects" => $effects,
                        "riposte" => $results["riposte"],
                        "parry" => $results["parry"],
                        "thrust" => $results["thrust"],
                        "endingChallengerThreatBefore"  => $results["endingChallengerThreatBefore"],
                        "endingDefenderThreatBefore"  => $results["endingDefenderThreatBefore"],
                        "endingChallengerThreatAfter"  => $results["endingChallengerThreatAfter"],
                        "challengerThreatIsLethal"  => $results["challengerThreatIsLethal"],
                        "endingDefenderThreatAfter"  => $results["endingDefenderThreatAfter"],
                        "defenderThreatIsLethal"  => $results["defenderThreatIsLethal"],
                        "wounds" => $results["wounds"],
                        "handCount" => count($deck->getPlayerHand($actor->ControllerId)),
                    ]);                    
                };    
                $handler($this, $event);
                break;

            case $event instanceof EventManeuverActivated:
                $handler = function ($theah, EventManeuverActivated $event)
                {
                    $maneuver = $theah->getManeuverById($event->maneuverId);
                    $maneuver->setUsed($theah, true);

                    $theah->game->notify->all("maneuverActivated", clienttranslate('${player_name} has activated the Maneuver [${maneuver_name}].'), [
                        'i18n' => ['maneuver_name'],
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "maneuver_name" => $maneuver->Name,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventManeuverCanceled:
                $handler = function (Theah $theah, EventManeuverCanceled $event)
                {
                    $theah->recordCanceledAbilityInDuelTable('maneuver', $event->maneuverId);
                };
                $handler($this, $event);
                break;
    
            case $event instanceof EventResolveManeuver:
                $handler = function (Theah $theah, EventResolveManeuver $event)
                {
                    $maneuver = $theah->getManeuverById($event->maneuverId);
                    $maneuver->setUsed($theah, true);
                    $owningCard = $maneuver->getOwningCard($theah);
                    $duelId = $theah->game->globals->get(Game::DUEL_ID);
                    $round = $theah->game->globals->get(Game::DUEL_ROUND);
                    $name = substr(addslashes($owningCard->Name) . ": " . addslashes($maneuver->Name), 0, 500);
                    $sql = "INSERT INTO duel_round_maneuver (duel_id, round, maneuver_id, maneuver_name) VALUES ($duelId, $round, '{$event->maneuverId}', '$name')";
                    $event->theah->game->DbQuery($sql);    
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuelCalculateManeuverValues:
                //This is a post-handling event
                $handler = function ($theah, EventDuelCalculateManeuverValues $event)
                {
                    $duelId = $theah->game->globals->get(Game::DUEL_ID);
                    $round = $theah->game->globals->get(Game::DUEL_ROUND);
                    $actor = $theah->cards[$event->actorId];
                    $maneuver = $theah->getManeuverById($event->maneuverId);
                    $maneuverCard = $maneuver->getOwningCard($theah);

                    // WHY: Ren (_01121) -1 Parry once/round — after Maneuver Parry is on
                    // the event (card loop), before DB write. Same window as Technique.
                    _01121::applyAdversaryParryReductionToManeuver($event);

                    foreach ($event->explanations as $explanation) {
                        $theah->game->notify->all("message", $theah->game->translate($explanation));
                    }

                    $results = $theah->getDBObject()->updateRoundWithCombatStats($duelId, $round, "maneuver", $event->riposte, $event->parry, $event->thrust);
                    $effects = "";
                    $riposteText = $theah->game->translate("Riposte");
                    $parryText = $theah->game->translate("Parry");
                    $thrustText = $theah->game->translate("Thrust");
                    if ($results["riposte"] > 0) 
                    {
                        $effects .= "<p>{$riposteText} +{$results["riposte"]}";
                    }
                    if ($results["parry"] > 0) 
                    {
                        $effects .= "<p>{$parryText} +{$results["parry"]}";
                    }
                    if ($results["thrust"] > 0) 
                    {
                        $effects .= "<p>{$thrustText} +{$results["thrust"]}";
                    }

                    if ($results["riposte"] < 0) 
                    {
                        $effects .= "<p>{$riposteText} {$results["riposte"]}";
                    }
                    if ($results["parry"] < 0) 
                    {
                        $effects .= "<p>{$parryText} {$results["parry"]}";
                    }
                    if ($results["thrust"] < 0) 
                    {
                        $effects .= "<p>{$thrustText} {$results["thrust"]}";
                    }

                    $challengerId = $theah->getDuelChallengerId();
                    $challeger = $theah->getCharacterById($challengerId);
                    $defenderId = $theah->getDuelDefenderId();
                    $defender = $theah->getCharacterById($defenderId);

                    $challengerThreatIsLethal = $results['challengerThreatIsLethal'];
                    $defenderThreatIsLethal = $results['defenderThreatIsLethal'];

                    $challengerThreatIsLethalText = $challengerThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $challeger->getInjectCode()) : "";
                    $defenderThreatIsLethalText = $defenderThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $defender->getInjectCode()) : "";

                    $effects .= "<p>At the end of the round, the following will occur:</p>";
                    if ($results["endingChallengerThreatBefore"] != $results["endingChallengerThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $results["endingChallengerThreatAfter"], $challengerThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $challengerThreatIsLethalText);

                    if ($results["endingDefenderThreatBefore"] != $results["endingDefenderThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $results["endingDefenderThreatAfter"], $defenderThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $defenderThreatIsLethalText);

                    $message = clienttranslate('Duel Update: ${character_inject_code} activated the Maneuver [${effect_name}] ${effects}');
                    if (! $maneuverCard instanceof Character)
                    {
                        $message = clienttranslate('Duel Update: ${character_inject_code} has activated the Maneuver [${effect_name}] from ${card_inject_code} ${effects}');
                    }

                    $deck = $theah->game->getGameDeckObject();
                    $theah->game->notify->all("updateRoundWithCombatStats", $message, [
                        'i18n' => ['character_name', 'effect_name', 'effects'],
                        "round" => $round,
                        "mode" => "maneuver",
                        "character_inject_code" => $actor->getInjectCode(),
                        "card_inject_code" => $maneuverCard->getInjectCode(),
                        "effect_name" => $maneuver->Name,
                        "effectName" => $maneuver->Name,
                        "cardName" => $maneuverCard->Name,
                        "effects" => $effects,
                        "riposte" => $results["riposte"],
                        "parry" => $results["parry"],
                        "thrust" => $results["thrust"],
                        "endingChallengerThreatBefore"  => $results["endingChallengerThreatBefore"],
                        "endingDefenderThreatBefore"  => $results["endingDefenderThreatBefore"],
                        "endingChallengerThreatAfter"  => $results["endingChallengerThreatAfter"],
                        "endingDefenderThreatAfter"  => $results["endingDefenderThreatAfter"],
                        "challengerThreatIsLethal"  => $results["challengerThreatIsLethal"],
                        "defenderThreatIsLethal"  => $results["defenderThreatIsLethal"],
                        "wounds" => $results["wounds"],
                        "handCount" => count($deck->getPlayerHand($actor->ControllerId)),
                    ]);                    
                };    
                $handler($this, $event);
                break;    

            case $event instanceof EventDuelCalculateCombatCardStats:
                $handler = function ($theah, EventDuelCalculateCombatCardStats $event)
                {
                    $duelId = $theah->game->globals->get(Game::DUEL_ID);
                    $round = $theah->game->globals->get(Game::DUEL_ROUND);
                    $card = $theah->game->getCardObjectFromDb($event->combatCardId);
                    // WHY prefer actor ControllerId: gambled faction-deck Risks can carry a
                    // stale card->ControllerId (moveCard never rewrites it). The duel-round
                    // actor is who is playing the combat card this round.
                    $actor = $theah->getCharacterById($event->actorId);
                    $playerId = $actor !== null && $actor->ControllerId
                        ? $actor->ControllerId
                        : $card->ControllerId;
                    $playerName = $theah->game->getPlayerNameById($playerId);

                    // WHY: Unravel the Thread (_04010) may already be back in the faction
                    // deck (not in $theah->cards) when combat stats calc. Global survives.
                    // Hub runs after cards (runEventHubAfterCards=true) — apply before DB write.
                    // Per-player count map lets Cesca (Reaction_01008) copies stack (+2 Parry).
                    $unravelBonuses = $theah->game->globals->get(Game::UNRAVEL_THE_THREAD_BONUSES, []);
                    $unravelBonus = is_array($unravelBonuses) ? (int) ($unravelBonuses[$card->ControllerId] ?? 0) : 0;
                    if ($unravelBonus === 0)
                    {
                        $unravelControllerId = $theah->game->globals->get(Game::UNRAVEL_THE_THREAD_CONTROLLER_ID, 0);
                        if ($unravelControllerId && $card->ControllerId == $unravelControllerId)
                        {
                            $unravelBonus = 1;
                        }
                    }
                    if ($unravelBonus > 0 && $card->hasTrait("Sorcery"))
                    {
                        $event->addParry($unravelBonus);
                        $event->explanations[] = sprintf(
                            $theah->game->translate("Unravel the Thread: %s gains +%d Parry (Sorcery this round)."),
                            $card->getInjectCode(),
                            $unravelBonus
                        );

                        // WHY Maneuver column: So It Begins — Unravel may already be back
                        // in the deck (no card handleEvent). Skip when Parry is dashed.
                        if (! $event->dashedParry)
                        {
                            $note = sprintf($theah->game->translate("Unravel the Thread: +%d Parry to combat card"), $unravelBonus);
                            $theah->recordDuelRoundColumnNote('maneuver', 'note_unravel', $note);
                        }
                    }

                    // WHY: Mireli's Revision (01135) -2 Thrust next round. Same locker /
                    // left-$theah->cards problem as Unravel (Miyato/Ota 02043a). Apply from
                    // global here — do not load locker into buildCity.
                    Maneuver_01135::applyPendingThrustReductions($event);

                    // WHY: Ren (_01121) -1 Parry once/round — after Unravel +1 so that
                    // bonus is inside the reduction window; before DB write.
                    _01121::applyAdversaryParryReductionToCombatCard($event);

                    foreach ($event->explanations as $explanation) {
                        $theah->game->notify->all("message", $theah->game->translate($explanation));
                    }

                    $results = $theah->getDBObject()->updateRoundWithCombatStats($duelId, $round, "combat", $event->riposte, $event->parry, $event->thrust);
                    $effects = "";  
                    $riposteText = $theah->game->translate("Riposte");
                    $parryText = $theah->game->translate("Parry");
                    $thrustText = $theah->game->translate("Thrust");
                    if ($results["riposte"] > 0) 
                    {
                        $effects .= "<p>{$riposteText} +{$results["riposte"]}";
                    }
                    if ($results["parry"] > 0) 
                    {
                        $effects .= "<p>{$parryText} +{$results["parry"]}";
                    }
                    if ($results["thrust"] > 0) 
                    {
                        $effects .= "<p>{$thrustText} +{$results["thrust"]}";
                    }

                    if ($results["riposte"] < 0) 
                    {
                        $effects .= "<p>{$riposteText} {$results["riposte"]}";
                    }
                    if ($results["parry"] < 0) 
                    {
                        $effects .= "<p>{$parryText} {$results["parry"]}";
                    }
                    if ($results["thrust"] < 0)
                    {
                        $effects .= "<p>{$thrustText} {$results["thrust"]}";
                    }

                    $challengerId = $theah->getDuelChallengerId();
                    $challeger = $theah->getCharacterById($challengerId);
                    $defenderId = $theah->getDuelDefenderId();
                    $defender = $theah->getCharacterById($defenderId);

                    $challengerThreatIsLethal = $results['challengerThreatIsLethal'];
                    $defenderThreatIsLethal = $results['defenderThreatIsLethal'];

                    $challengerThreatIsLethalText = $challengerThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $challeger->getInjectCode()) : "";
                    $defenderThreatIsLethalText = $defenderThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $defender->getInjectCode()) : "";
    
                    $effects .= "<p>At the end of the round, the following will occur:</p>";
                    if ($results["endingChallengerThreatBefore"] != $results["endingChallengerThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $results["endingChallengerThreatAfter"], $challengerThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $challeger->getInjectCode(), $results["endingChallengerThreatBefore"], $challengerThreatIsLethalText);

                    if ($results["endingDefenderThreatBefore"] != $results["endingDefenderThreatAfter"])
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will go from %d to %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $results["endingDefenderThreatAfter"], $defenderThreatIsLethalText);
                    else
                        $effects .= sprintf($theah->game->translate("<p>%s Threat will remain at %d. %s"), $defender->getInjectCode(), $results["endingDefenderThreatBefore"], $defenderThreatIsLethalText);

                    $deck = $theah->game->getGameDeckObject();
                    $message = $event->statsAddedToExistingCombatCard
                        ? clienttranslate('Duel Update: combat values added to ${card_inject_code}. ${effects}')
                        : clienttranslate('Duel Update: ${player_name} has played ${card_inject_code} as their Combat Card. ${effects}');
                    $theah->game->notify->all("updateRoundWithCombatStats", $message, [
                        'i18n' => ['effect_name', 'effects'],
                        "round" => $round,
                        "mode" => "combat",
                        "player_name" => $playerName,
                        "playerId" => $playerId,
                        "card_inject_code" => $card->getInjectCode(),
                        "effectName" => $card->Name,
                        "combatCard" => $card->getPropertyArray($theah->game),
                        "effects" => $effects,
                        "riposte" => $results["riposte"],
                        "parry" => $results["parry"],
                        "thrust" => $results["thrust"],
                        "gambled" => $event->gambled,
                        "statsAddedToExistingCombatCard" => $event->statsAddedToExistingCombatCard,
                        "endingChallengerThreatBefore"  => $results["endingChallengerThreatBefore"],
                        "endingDefenderThreatBefore"  => $results["endingDefenderThreatBefore"],
                        "endingChallengerThreatAfter"  => $results["endingChallengerThreatAfter"],
                        "endingDefenderThreatAfter"  => $results["endingDefenderThreatAfter"],
                        "challengerThreatIsLethal"  => $results["challengerThreatIsLethal"],
                        "defenderThreatIsLethal"  => $results["defenderThreatIsLethal"],
                        "wounds" => $results["wounds"],
                        "handCount" => count($deck->getPlayerHand($playerId)),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuelNewRound:
                $handler = function (Theah $theah, EventDuelNewRound $event)
                {
                    $playerName = $theah->game->getPlayerNameById($event->playerId);
                    $actor = $theah->getCardById($event->actorId);
                    $challenger = $theah->getCardById($event->challengerId);
                    $defender = $theah->getCardById($event->defenderId);
                    $theah->game->notify->all("newDuelRound", clienttranslate('DUEL ROUND #${round} HAS STARTED for ${player_name} and their ${role} ${character_inject_code}.'), [
                        'i18n' => ['role'],
                        "player_name" => $playerName,
                        "role" => $event->round % 2 == 1 ? "Defending Character" : "Challenging Character",
                        "character_inject_code" => $actor->getInjectCode(),
                        "round" => $event->round,
                        "playerId" => $event->playerId,
                        "challengerId" => $event->challengerId,
                        "defenderId" => $event->defenderId,
                        "actorId" => $event->actorId,
                        "actor" => $actor->getPropertyArray($theah->game),
                        "challengerName" => $challenger->Name,
                        "defenderName" => $defender->Name,
                        "startingChallengerThreat" => $event->challengerThreat,
                        "startingDefenderThreat" => $event->defenderThreat,
                        "endingChallengerThreat" => $event->challengerThreat,
                        "endingDefenderThreat" => $event->defenderThreat,
                        "challengerThreatIsLethal" => $event->challengerThreatIsLethal,
                        "defenderThreatIsLethal" => $event->defenderThreatIsLethal,
                        "wounds" => $event->wounds
                    ]);            
                };
                $handler($this, $event);
                break;

            case $event instanceof EventGambleSetup:
                break;

            case $event instanceof EventDuelGambleCardsRevealed:
                $handler = function(Theah $theah, EventDuelGambleCardsRevealed $event) {
                    // WHY: Gamble is a reveal — names belong in the public log so
                    // opponents/spectators/history see them even though the stock
                    // choose UI keeps cards in _private args (active player only).
                    // WHY addCardToWorld: faction-deck cards are not in buildCity();
                    // deck-card Reactions (e.g. Unravel the Thread _04010) must receive
                    // this event. Hub runs before cards (runEventHubAfterCards=false).
                    // WHY cards[]: opponents never had these deck cards in cardProperties;
                    // format_string_recursive_with_injection seeds logCardCache from
                    // notify args (objects with id+type, including arrays) so text/image
                    // log tooltips hydrate. Same pattern as Risk-play notify (May 2026).
                    $names = [];
                    $cards = [];
                    foreach ($event->revealedCardIds as $cardId)
                    {
                        $card = $theah->game->getCardObjectFromDb($cardId);
                        if ($card)
                        {
                            $theah->addCardToWorld($card);
                            $names[] = $card->getInjectCode();
                            $cards[] = $card->getPropertyArray($theah->game);
                        }
                    }

                    $theah->game->notify->all("message", clienttranslate('${player_name} reveals the following cards for their Gamble: ${names}.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "names" => implode(', ', $names),
                        "cards" => $cards,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuelPlayerGambled:
                $handler = function(Theah $theah, EventDuelPlayerGambled $event) {
                    $card = $theah->game->getCardObjectFromDb($event->chosenCardId);
                    $theah->addCardToWorld($card);

                    $message = clienttranslate('${player_name} has gambled with ${card_inject_code}. ${count} cards were revealed.');
                    if ($event->explanations != '')
                    {
                        $message .= clienttranslate('<br>${explanations}');
                    }

                    $theah->game->notify->all("message", $message, [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "card_inject_code" => $card->getInjectCode(),
                        "count" => $event->revealCount,
                        "explanations" => $event->explanations,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuelActionsDone:
                $handler = function (Theah $theah, EventDuelActionsDone $event)
                {
                    $theah->game->notify->all("message", clienttranslate('${player_name} is done with their actions for the round.'), [
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuelEnd:
                $handler = function (Theah $theah, EventDuelEnd $event)
                {
                    // WHY null-safe: Stiletto can leave a participant in Locker; getCardById
                    // usually finds them, but a missing id must not skip the survivor's clear
                    // or the duelEnd notify (Mourad kept Defender chips when challenger died).
                    $challenger = $theah->getCardById($event->challengerId);
                    if ($challenger !== null)
                    {
                        $challenger->removeCondition(GAME::DUEL_CHALLENGER);
                        $theah->game->updateCardObjectInDb($challenger);
                    }
                    
                    $defender = $theah->getCardById($event->defenderId);
                    if ($defender !== null)
                    {
                        $defender->removeCondition(GAME::DUEL_DEFENDER);
                        $theah->game->updateCardObjectInDb($defender);
                    }

                    $theah->game->notify->all("duelEnd", clienttranslate('The Duel has ended.'), [
                        "challengerId" => $event->challengerId,
                        "defenderId" => $event->defenderId,
                        "challengingPlayerId" => $event->challengingPlayerId,
                        "defendingPlayerId" => $event->defendingPlayerId
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventChallengeRejected:
                $handler = function (Theah $theah, EventChallengeRejected $event)
                {
                    $challenger = $theah->getCardById($event->challengerId);
                    $challenger->removeCondition(GAME::DUEL_CHALLENGER);
                    $theah->game->updateCardObjectInDb($challenger);
                    
                    $defender = $theah->getCardById($event->targetId);
                    $defender->removeCondition(GAME::DUEL_DEFENDER);
                    $theah->game->updateCardObjectInDb($defender);

                    $theah->game->notify->all("challengeRejected", clienttranslate('${player_name} REFUSES The Challenge.'), [
                        "player_name" => $theah->game->getPlayerNameById($defender->ControllerId),
                        "challengerId" => $event->challengerId,
                        "defenderId" => $event->targetId,
                    ]);                       
                };
                $handler($this, $event);
                break;

                case $event instanceof EventCharacterBeingHealed:
                    $handler = function ($theah, EventCharacterBeingHealed $event)
                    {
                        if ($event->wounds > 0)
                        {
                            $healedEvent = $theah->createEvent(Events::CharacterHealed);
                            if ($healedEvent instanceof EventCharacterHealed)
                            {
                                $healedEvent->characterId = $event->characterId;
                                $healedEvent->sourceId = $event->sourceId;
                                $healedEvent->wounds = $event->wounds;
                                $healedEvent->reason = $event->reason;
                                $healedEvent->abilityId = $event->abilityId;
                            }
                            $event->theah->queueEvent($healedEvent);
                        }
                    };
                    $handler($this, $event);
                    break;

            case $event instanceof EventCharacterBeingWounded:
                $handler = function ($theah, EventCharacterBeingWounded $event)
                {
                    if ($event->wounds > 0)
                    {
                        $woundedEvent = $theah->createEvent(Events::CharacterWounded);
                        if ($woundedEvent instanceof EventCharacterWounded)
                        {
                            $woundedEvent->characterId = $event->characterId;
                            $woundedEvent->sourceId = $event->sourceId;
                            $woundedEvent->wounds = $event->wounds;
                            $woundedEvent->reason = $event->reason;
                            $woundedEvent->abilityId = $event->abilityId;
                            // WHY: Inherit so HIGH leftover-threat BeingWounded (stDuelEndOfRound)
                            // still drains CharacterWounded before MEDIUM EventDuelEndOfRound.
                            $woundedEvent->priority = $event->priority;
                        }
                        $event->theah->queueEvent($woundedEvent);
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCharacterWounded:
                $handler = function ($theah, EventCharacterWounded $event)
                {
                    $inDuel = $theah->game->globals->get(Game::IN_DUEL);
                    if ($inDuel)
                    {
                        $character = $theah->getCardById($event->characterId);
                        $actor = $theah->getDuelRoundActor();
                        // WHY skip discard/locker: Destroy recreates printed Modified* (attachments
                        // gone). Leftover-threat wounds on a corpse must not overwrite the in-play
                        // actor_serialized used for Restricted Hostilities / Last Known Information.
                        if (
                            $character instanceof Character
                            && $actor !== null
                            && $character->Id == $actor->Id
                            && ! $theah->game->characterIsInDiscardOrLocker($character)
                        )
                        {
                            $serialized = addslashes(serialize($character));
                            $duelId = $theah->game->globals->get(Game::DUEL_ID);
                            $round = $theah->game->globals->get(Game::DUEL_ROUND);
                            $sql = "UPDATE duel_round set actor_serialized = '$serialized' where duel_id = $duelId and round = $round";
                            $theah->game->DbQuery($sql);
                        }
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCharacterDestroyed:
                $handler = function ($theah, EventCharacterDestroyed $event)
                {
                    $character = $theah->getCardById($event->characterId);
                    $ownerId = $character->OwnerId;
                    $controllerId = $character->ControllerId;
                    $locker = $theah->game->getPlayerLockerName($character->ControllerId);
                    $location = $locker;

                    // WHY: Capture before recreate wipes Conditions. Challenge-step Stiletto
                    // (etc.) destroys a participant while !IN_DUEL — survivor still wears
                    // Challenger/Defender + challenge-stat chips (Mourad after intervene).
                    $wasChallengeParticipant = $character instanceof Character
                        && ($character->hasCondition(Game::DUEL_CHALLENGER)
                            || $character->hasCondition(Game::DUEL_DEFENDER));
                    $inDuel = (bool) $theah->game->globals->get(Game::IN_DUEL, false);

                    if ($character instanceof Brute)
                    {
                        $discardPileName = $theah->game->getPlayerDiscardDeckName($character->ControllerId);
                        $location = $discardPileName;
                        // WHY: moveCardInDeck — card is recreated below; Location set on the new instance.
                        $theah->game->moveCardInDeck($event->characterId, $discardPileName);

                        $theah->game->notify->all("cardDiscardedFromPlay", clienttranslate('${card_inject_code} has been destroyed and sent to the discard pile due to: ${reason} '), [
                            'i18n' => ['location'],
                            "playerId" => $character->ControllerId,
                            "card_inject_code" => $character->getInjectCode(),
                            "cardId" => $character->Id,
                            "location" => $character->Location,
                            "reason" => $event->reason,
                        ]);
                        }
                    else
                    {
                        //Agent006: "Mercenary characters granted Brute by Cirilo's Passive would not have the Brute keyword upon destruction and leaving play and would be sent to the 'The Locker'"
                        // WHY: moveCardInDeck — card is recreated below; Location set on the new instance.
                        $theah->game->moveCardInDeck($event->characterId, $locker);

                        // WHY: Brutes go to discard, not locker — only count the locker path.
                        if ($controllerId) {
                            $theah->game->bga->playerStats->inc(Game::STAT_CHARACTERS_SENT_TO_LOCKER, 1, $controllerId);
                        }

                        $theah->game->notify->all("characterDestroyed", clienttranslate('${target_inject_code} has been destroyed and sent to the locker due to: ${reason} '), [
                            'i18n' => ['reason'],
                            "playerId" => $event->playerId,
                            "target_inject_code" => $character->getInjectCode(),
                            "characterId" => $event->characterId,
                            "reason" => $event->reason,
                        ]);
                    }

                    //Card has been destroyed, so recreate it because it has no memory of past state
                    $character->clearAbilityUsedFlags($theah);
                    $fullClassname = get_class($character);
                    $pos = strrpos($fullClassname, '\\');
                    $className = substr($fullClassname, $pos + 2);
                    $character = $theah->game->instantiateCard($className, $event->characterId);            
                    $character->ControllerId = $controllerId;
                    $character->OwnerId = $ownerId;
                    $character->Location = $location;
                    $character->IsUpdated = true;
                    $theah->addCardToWorld($character);

                    if ($wasChallengeParticipant && ! $inDuel)
                    {
                        $theah->game->clearChallengeParticipantMarkers(
                            (int) $theah->game->globals->get(Game::CHOSEN_PERFORMER, 0),
                            (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0)
                        );
                    }
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCardSentToLocker:
                $handler = function ($theah, EventCardSentToLocker $event)
                {
                    $card = $theah->getCardById($event->cardId);

                    // WHY: Hub runs before card handlers on CardSentToLocker. End IW while
                    // Location is still the city site so endEffect can unclaim. Crew-cap sink
                    // and spend-to-locker use this path (not Destroy).
                    if ($card instanceof Character
                        && $card->hasCondition(Game::INDOMITABLE_WILL_CONDITION))
                    {
                        Action_01130::endEffect($theah->game, $card, $card->Location);
                    }

                    $locker = $theah->game->getPlayerLockerName($event->playerId);
                    $theah->game->moveCard($event->cardId, $locker, 0, $card);
                    $card->IsUpdated = true;

                    // WHY: Stolen Schematics (_05Hacked) same-Id-swapped to an opponent's
                    // scheme class for the day. Revert after the locker write so next-day
                    // scheme pick is still 05Hacked. Hub-before-cards — do this here, not
                    // on the source scheme's handleEvent.
                    if ($card instanceof Scheme && $card->hasCondition(Game::STOLEN_SCHEMATICS_COPY))
                    {
                        _05Hacked::revertStolenSchematicsCopy($theah, $card);
                        $card = $theah->getCardById($event->cardId) ?? $card;
                    }

                    // WHY: Destroy path does not fire CardSentToLocker; this covers Spend-to-Locker
                    // characters (e.g. Deal with the Devil dusk, Action_03067) and crew-cap sink.
                    // Schemes/attachments skip. Do NOT recreate Characters here — hub runs
                    // before card handlers; recreating would wipe conditions (Deal with the Devil)
                    // before those handlers can clean up. Deal with the Devil recreates itself.
                    if ($card instanceof Character && $event->playerId) {
                        $theah->game->bga->playerStats->inc(Game::STAT_CHARACTERS_SENT_TO_LOCKER, 1, $event->playerId);
                    }

                    // WHY: Dusk cleanup queues scheme→locker at MEDIUM priority, while
                    // reaction transitions sit at REACTION_PRIORITY (lower). A destroy in
                    // the same batch can leave a scheme reaction transition queued after
                    // the scheme is already sunk (Great Game draw after move-home). Drop
                    // those prompts — the scheme is out of play.
                    if ($card instanceof Scheme) {
                        $theah->deleteTransitionEventsBySourceId($card->Id);
                    }

                    $theah->game->notify->all("cardSentToLocker", clienttranslate('${card_inject_code} has been sent to the locker.'), [
                        "playerId" => $event->playerId,
                        "card_inject_code" => $card->getInjectCode(),
                        "card" => $card->getPropertyArray($theah->game),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventEnteringPayState:
                $handler = function ($theah, EventEnteringPayState $event)
                {
                    // WHY: HD equip pay args/act read CHOSEN_ATTACHMENT. Nested reactions
                    // during this window reuse CHOSEN_CARD; re-pin from the event's cardId
                    // so endOfEvents → pay still has the attachment after Pass/Activate.
                    if ($event->payStateType == Game::PAY_STATE_EQUIP_ATTACHMENT && $event->cardId > 0)
                    {
                        $theah->game->globals->set(Game::CHOSEN_ATTACHMENT, $event->cardId);
                    }

                    $payDiscountEvent = EventFactory::createCalculatePayDiscountEvent($event->playerId, $event->cardId, $event->payStateType, $event->internalId);
                    $payDiscountEvent->priority = $event->priority;
                    
                    // Always stack so the discount is calculated before any subsequent
                    // TransitionEvent that moves the player into the pay state.
                    $theah->stackEvent($payDiscountEvent);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventCalculatePayDiscount:
                $handler = function ($theah, EventCalculatePayDiscount $event)
                {
                    [$discount, $explanations] = $theah->calculateInHandPayDiscount($event->playerId, $event->payStateType, $event->cardId, $event->internalId);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventHighDramaPhasePlayerPassed:
                $handler = function ($theah, EventHighDramaPhasePlayerPassed $event)
                {
                    // Notify all players about the choice to pass.
                    $theah->game->notify->all("message", clienttranslate('${player_name} has passed for their High Drama Action.'), [
                        "player_id" => $event->playerId,
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventHighDramaPhaseEnd:
                $handler = function ($theah, EventHighDramaPhaseEnd $event)
                {
                    $theah->game->notify->all("highDramaPhaseEnd", clienttranslate('<strong>END OF HIGH DRAMA PHASE</strong>'), []);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventPlunderPhaseBegin:
                $handler = function ($theah, EventPlunderPhaseBegin $event)
                {
                    $theah->game->notify->all("plunderPhaseBegin", clienttranslate('<strong>BEGINNING OF PLUNDER PHASE</strong>'), []);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventPlayerTakeReknownForControlledLocation:
                $handler = function ($theah, EventPlayerTakeReknownForControlledLocation $event)
                {
                    $theah->game->notify->all("message", clienttranslate('${player_name} controls ${location_name} and will receive ${reknown} Renown.'), [
                        'i18n' => ['location_name'],
                        "player_name" => $theah->game->getPlayerNameById($event->playerId),
                        "location_name" => $event->location,
                        "reknown" => $event->reknown,
                    ]);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventPlunderPhaseEnd:
                $handler = function ($theah, EventPlunderPhaseEnd $event)
                {
                    $theah->game->notify->all("plunderPhaseEnd", clienttranslate('<strong>END OF PLUNDER PHASE</strong>'), []);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventThreatModified:
                $handler = function ($theah, EventThreatModified $event)
                {
                    $duelId = $theah->game->globals->get(Game::DUEL_ID);
                    $round = $theah->game->globals->get(Game::DUEL_ROUND);
                    $challengerId = $theah->getDuelChallengerId();
                    $defenderId = $theah->getDuelDefenderId();
                    $challenger = $theah->getCardById($challengerId);
                    $defender = $theah->getCardById($defenderId);

                    // WHY: A destroyed participant (in The Locker or Discard) cannot receive new threat
                    // (Absent Adversary, rulebook p.27). Allowing positive threat onto a destroyed
                    // participant leaves ending_*_threat > 0 and keeps the duel going into an extra
                    // round for a dead character (e.g. Raise the Stakes Reaction_02039 after Defender died).
                    $challengerDelta = $event->challengerThreat;
                    $defenderDelta = $event->defenderThreat;
                    if ($challengerDelta > 0 && ($challenger === null || ($challenger instanceof Character && $theah->game->characterIsInDiscardOrLocker($challenger))))
                    {
                        $challengerDelta = 0;
                    }
                    if ($defenderDelta > 0 && ($defender === null || ($defender instanceof Character && $theah->game->characterIsInDiscardOrLocker($defender))))
                    {
                        $defenderDelta = 0;
                    }

                    $db = $theah->getDBObject();
                    $db->updateRoundThreats($duelId, $round, $challengerDelta, $defenderDelta, $event->challengerThreatIsLethal, $event->defenderThreatIsLethal);

                    $result = $db->getRoundThreats($duelId, $round);
                    $startingChallengerThreat = $result['starting_challenger_threat'];
                    $startingDefenderThreat = $result['starting_defender_threat'];
                    $endingChallengerThreat = $result['ending_challenger_threat'];
                    $endingDefenderThreat = $result['ending_defender_threat'];
                    $wounds = $result['wounds_taken'];
                    $challengerThreatIsLethal = $result['challenger_threat_is_lethal'];
                    $defenderThreatIsLethal = $result['defender_threat_is_lethal'];

                    $challengerThreatIsLethalText = $challengerThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $challenger->getInjectCode()) : "";
                    $defenderThreatIsLethalText = $defenderThreatIsLethal ? sprintf(clienttranslate("<br><strong>%s Threat is LETHAL</strong>"), $defender->getInjectCode()) : "";

                    $theah->game->notify->all("updateRoundThreats", clienttranslate(
                        'Threat for ${challenger_inject_code} has been modified by ${challenger_modification}.
                        <br>
                        Threat for ${defender_inject_code} has been modified by ${defender_modification}.
                        <br>
                        Current Threat for ${challenger_inject_code}: ${challenger_threat}. ${challenger_lethal_text}
                        <br>
                        Current Threat for ${defender_inject_code}: ${defender_threat}. ${defender_lethal_text}'), [
                        'i18n' => ['challenger_inject_code', 'defender_inject_code'],
                        "challenger_inject_code" => $challenger->getInjectCode(),
                        "defender_inject_code" => $defender->getInjectCode(),
                        "challenger_modification" => $challengerDelta,
                        "defender_modification" => $defenderDelta,
                        "starting_challenger_threat" => $startingChallengerThreat,
                        "starting_defender_threat" => $startingDefenderThreat,
                        "challenger_threat" => $endingChallengerThreat,
                        "defender_threat" => $endingDefenderThreat,
                        "challenger_lethal_text" => $challengerThreatIsLethalText,
                        "defender_lethal_text" => $defenderThreatIsLethalText,
                        "challengerThreatIsLethal" => $challengerThreatIsLethal,
                        "defenderThreatIsLethal" => $defenderThreatIsLethal,
                        "wounds" => $wounds,
                        "round" => $round,
                    ]);

                };
                $handler($this, $event);
                break;
    
            case $event instanceof EventDuskPhaseBegin:
                $handler = function ($theah, EventDuskPhaseBegin $event)
                {
                    $theah->game->notify->all("duskPhaseBegin", clienttranslate('<strong>BEGINNING OF DUSK PHASE</strong>'), []);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuskPhaseEnd:
                $handler = function ($theah, EventDuskPhaseEnd $event)
                {
                    $theah->game->notify->all("duskPhaseEnd", clienttranslate('<strong>END OF DUSK PHASE</strong>'), []);
                };
                $handler($this, $event);
                break;

            case $event instanceof EventDuskEndOfDay:
                $handler = function ($theah, EventDuskEndOfDay $event)
                {
                    $theah->game->notify->all("duskEndOfDay", clienttranslate('<strong>END OF DAY</strong>'), []);
                };
                $handler($this, $event);
                break;
    
        }

    }

    // WHY: See EventAttachmentEquipped. statCorrection tells the client to update the
    // old host's chips and drop the attachment from that character without parking a
    // new city-row copy — the card is already in hand or about to be equipped elsewhere.
    private function releaseAttachmentStillOnOtherCharacters(Attachment $attachment, int $keepingCharacterId): void
    {
        foreach ($this->cards as $card) {
            if (! $card instanceof Character || $card->Id == $keepingCharacterId) {
                continue;
            }
            if (! in_array($attachment->Id, $card->Attachments, false)) {
                continue;
            }

            $card->removeAttachment($this, $attachment);

            $this->game->notify->all("attachmentUnequipped", clienttranslate('${attachment_inject_code} has been unequipped from ${character_inject_code}.'), [
                "player_id" => $card->ControllerId,
                "attachment_inject_code" => $attachment->getInjectCode(),
                "character_inject_code" => $card->getInjectCode(),
                "attachmentId" => $attachment->Id,
                "characterId" => $card->Id,
                "modifiedResolve" => $card->ModifiedResolve,
                "modifiedCombat" => $card->ModifiedCombat,
                "modifiedFinesse" => $card->ModifiedFinesse,
                "modifiedInfluence" => $card->ModifiedInfluence,
                "statCorrection" => true,
            ]);

            if ($card->Wounds >= $card->ModifiedResolve && ! $card->IsDying) {
                $card->IsDying = true;
                $card->IsUpdated = true;
                $card->unEquipAllAttachments($this);
                $destroyEvent = EventFactory::createCharacterDestroyedEvent(
                    $card->ControllerId,
                    $card->Id,
                    sprintf($this->game->translate("Has unequipped %s"), $attachment->Name)
                );
                $this->queueEvent($destroyEvent);
            }
        }
    }
}