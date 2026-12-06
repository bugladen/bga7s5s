<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\SchemeAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_05Bloodpact extends SchemeAction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Wound; reveal City Deck; may lose control to recruit Mercenary at -1";
        // WHY: Printed Action (not City Action) but needs a performer for the wound cost.
        // Recruit goes to the lost-control location, so Home performers are legal.
        $this->RequiresPerformerSelected = true;
    }

    /**
     * @return list<Character>
     */
    public function getPerformersForAction(int $playerId, Theah $theah): array
    {
        // WHY: SchemeAction parent returns []. Pull all in-play characters the scheme
        // can use — not SchemeCityAction (recruit destination ≠ performer location).
        $performers = $theah->getCharactersInPlayByPlayerId($playerId);

        return array_values(array_filter(
            $performers,
            fn($performer) => $performer instanceof Character && $performer->canPerformRiskAndSchemeAbilities()
        ));
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        return count($this->getPerformersForAction($playerId, $theah)) > 0;
    }

    /**
     * City locations the player controls that may become uncontrolled.
     *
     * @return list<string>
     */
    public function getLocationsPlayerCanLoseControl(Theah $theah, int $playerId): array
    {
        $eligible = [];

        foreach ($theah->getCityLocations() as $cityLocation)
        {
            if ($cityLocation->Controller != $playerId)
            {
                continue;
            }

            if (! $theah->canLocationBecomeUncontrolledBy($playerId, $cityLocation->Name))
            {
                continue;
            }

            $eligible[] = $cityLocation->Name;
        }

        return $eligible;
    }

    /**
     * @return list<object>
     */
    private function peekTopCityDeckCards(Game $game, int $count): array
    {
        $deckCards = $game->getCardsOnTopOfCityDeck($count);
        $cards = [];
        foreach ($deckCards as $deckCard)
        {
            $card = $game->getCardObjectFromDb((int)$deckCard['id']);
            if ($card !== null)
            {
                $cards[] = $card->getPropertyArray($game);
            }
        }

        return $cards;
    }

    /**
     * @param list<object>|list<array> $revealed
     * @return list<int>
     */
    private function getRevealedMercenaryIds(Game $game, array $revealed): array
    {
        $ids = [];
        foreach ($revealed as $row)
        {
            $id = (int)(is_object($row) ? ($row->id ?? 0) : ($row['id'] ?? 0));
            if ($id === 0)
            {
                continue;
            }

            $card = $game->getCardObjectFromDb($id);
            if ($card !== null && $card->hasTrait("Mercenary"))
            {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<object>|list<array>
     */
    private function getStoredRevealedCards(Game $game): array
    {
        $decoded = json_decode($game->globals->get(Game::REVEALED_CARDS, '[]'));
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Rulebook Parley cost is engage a non-Mercenary — same gate as stRecruit Parleyable.
     */
    private function canPerformerParley(Character $performer): bool
    {
        return ! $performer->Engaged && ! $performer->hasTrait("Mercenary");
    }

    /**
     * Commit lose-control + place merc + sink rest, then enter the framework pay state.
     */
    private function commitRecruitAndEnterPay(Game $game, bool $parleying): void
    {
        $owner = $this->getOwningCard($game->theah);
        $playerId = (int)$owner->ControllerId;
        $performerId = (int)$game->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $game->getCardObjectFromDb($performerId);
        $mercenaryId = (int)$game->globals->get(Game::CHOSEN_CARD);
        $mercenary = $game->getCardObjectFromDb($mercenaryId);
        $location = (string)$game->globals->get(Game::CHOSEN_LOCATION);

        if ($performer === null || ! ($performer instanceof Character))
        {
            throw new UserException("Invalid performer");
        }

        if ($mercenary === null || ! $mercenary->hasTrait("Mercenary"))
        {
            throw new UserException("Invalid Mercenary");
        }

        $validLocations = $this->getLocationsPlayerCanLoseControl($game->theah, $playerId);
        if (! in_array($location, $validLocations, true))
        {
            throw new UserException("You cannot lose control of that location.");
        }

        if ($parleying && (! ($mercenary instanceof CityCharacter) || ! $mercenary->Negotiable))
        {
            throw new UserException("You cannot Parley when recruiting this character.");
        }

        if ($parleying && ! $this->canPerformerParley($performer))
        {
            throw new UserException("Your performer cannot Parley (engaged or Mercenary).");
        }

        // WHY: Rulebook Parley = engage your non-Mercenary • Influence discount. NORMAL recruit
        // engages in actHighDramaRecruitActionMercenaryChosen only for NORMAL_RECRUIT_TYPE;
        // BLOODPACT_RECRUIT_TYPE skips that state and goes straight to PAY, so engage here.
        // Silver Tongue is the explicit "parley without engaging" exception — not this card.
        if ($parleying)
        {
            $engageEvent = EventFactory::createCardEngagedEvent($playerId, $performerId);
            $game->theah->eventCheck($engageEvent);
            $game->theah->queueEvent($engageEvent);
        }

        // Lose control (cost of the recruit package).
        if ($game->theah->canLocationBecomeUncontrolledBy($playerId, $location))
        {
            $uncontrolledEvent = EventFactory::createLocationBecomesUncontrolledEvent($playerId, $location);
            $game->theah->queueEvent($uncontrolledEvent);
        }
        else
        {
            $game->notify->all("message", '${location} cannot become uncontrolled.', [
                'location' => $location,
            ]);
        }

        // Place merc at the surrendered location so CharacterRecruited can take control there.
        $addEvent = EventFactory::createCityCardAddedToLocationEvent($mercenaryId, $location);
        $game->theah->queueEvent($addEvent);

        // Sink the rest of the revealed cards (not the recruited merc).
        $revealed = $this->getStoredRevealedCards($game);
        foreach ($revealed as $row)
        {
            $id = (int)(is_object($row) ? ($row->id ?? 0) : ($row['id'] ?? 0));
            if ($id === 0 || $id === $mercenaryId)
            {
                continue;
            }

            $sinkEvent = EventFactory::createCardAddedToCityDeckEvent($playerId, $id, false);
            $game->theah->queueEvent($sinkEvent);
        }

        $game->notify->all("message", 'The rest of the revealed cards have been sunk.', []);

        [$discount, $explanations] = $game->theah->getParleyDiscount($performer, $parleying);
        // WHY: Printed "-1 cost" is a fixed discount on top of any Parley/board discounts.
        $discount += 1;
        $explanations = ($explanations === '' ? '' : $explanations . '<br>')
            . sprintf('%s: -1 from Signed in Blood.', $owner->getInjectCode());

        if ($discount != 0)
        {
            $game->notify->player($playerId, "message", 'Private: Explanations for discount:<br>${explanations}', [
                "explanations" => $explanations,
            ]);
        }

        $game->globals->set(Game::DISCOUNT, $discount);
        $game->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);
        $game->globals->set(Game::PERFORMER_PARLEYED, $parleying);
        $game->globals->set(Game::RECRUIT_TYPE, Game::BLOODPACT_RECRUIT_TYPE);
        $game->globals->set(Game::CHOSEN_PERFORMER, $performerId);
        $game->globals->set(Game::CHOSEN_CARD, $mercenaryId);

        $payEvent = EventFactory::createEnteringPayStateEvent($playerId, $mercenaryId, Game::PAY_STATE_RECRUIT_MERCENARY);
        $game->theah->queueEvent($payEvent);

        // WHY: Transition after place/sink so HD_EVENTS drains board updates before PAY UI
        // looks up cardProperties[recruitId] (Kaspar places the merc much earlier in its flow).
        $transition = EventFactory::createTransitionEvent($playerId, $owner->Id, "05Bloodpact_pay", $this->Id);
        $game->theah->queueEvent($transition);
    }

    private function sinkAllRevealed(Game $game): void
    {
        $owner = $this->getOwningCard($game->theah);
        $revealed = $this->getStoredRevealedCards($game);
        foreach ($revealed as $row)
        {
            $id = (int)(is_object($row) ? ($row->id ?? 0) : ($row['id'] ?? 0));
            if ($id === 0)
            {
                continue;
            }

            $sinkEvent = EventFactory::createCardAddedToCityDeckEvent($owner->ControllerId, $id, false);
            $game->theah->queueEvent($sinkEvent);
        }

        $game->notify->all("message", 'The revealed cards have been sunk.', []);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $game = $event->theah->game;
            $owner = $this->getOwningCard($event->theah);
            $playerId = $event->playerId;
            $performerId = (int)$game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $event->theah->getCharacterById($performerId);

            if ($performer === null || $performer->ControllerId != $playerId)
            {
                throw new UserException("Invalid performer");
            }

            // Cost left of • — wound before reveal.
            $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                $performer->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $event->theah->eventCheck($woundEvent);
            $event->theah->queueEvent($woundEvent);

            // WHY: No multi-player acknowledge — revealed cards live in the log (Kaj 01180).
            // cards[] seeds logCardCache so opponents get hydrated tooltips.
            $revealed = $this->peekTopCityDeckCards($game, 6);
            $names = [];
            $mercenaryCount = 0;
            foreach ($revealed as $cardProps)
            {
                $id = (int)$cardProps['id'];
                $card = $game->getCardObjectFromDb($id);
                $names[] = $card->getInjectCode();
                if ($card->hasTrait("Mercenary"))
                {
                    $mercenaryCount++;
                }
            }

            $game->globals->set(Game::REVEALED_CARDS, json_encode($revealed));

            $game->notify->all("message", '${player_name} has used the [${action}] Action from ${owner_inject_code}', [
                'player_name' => $game->getPlayerNameById($playerId),
                'action' => $this->Name,
                'owner_inject_code' => $owner->getInjectCode(),
            ]);

            $game->notify->all('message', '${action_inject_code}: ${count} Mercenaries found in the top 6 cards of the City Deck. (${names})', [
                'action_inject_code' => $owner->getInjectCode(),
                'count' => $mercenaryCount,
                'names' => implode(', ', $names),
                'cards' => $revealed,
            ]);

            $loseable = $this->getLocationsPlayerCanLoseControl($event->theah, $playerId);
            $mercenaryIds = $this->getRevealedMercenaryIds($game, $revealed);

            // WHY: "You may lose control … to recruit" — if either half is impossible,
            // the may fails; still sink (complete as much as possible) and resolve.
            if (count($mercenaryIds) === 0 || count($loseable) === 0)
            {
                if (count($mercenaryIds) === 0)
                {
                    $game->notify->all("message", 'No Mercenary was revealed.', []);
                }
                else
                {
                    $game->notify->all("message", 'No controlled location can become uncontrolled.', []);
                }

                $this->sinkAllRevealed($game);

                $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
                $event->theah->queueEvent($actionResolvedEvent);
                return;
            }

            $transition = EventFactory::createTransitionEvent($playerId, $owner->Id, "05Bloodpact", $this->Id);
            $event->theah->queueEvent($transition);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        $performerId = (int)$game->globals->get(Game::CHOSEN_PERFORMER);
        $args["performerId"] = $performerId;

        $revealed = $this->getStoredRevealedCards($game);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT)
        {
            $cards = [];
            foreach ($revealed as $row)
            {
                $id = (int)(is_object($row) ? ($row->id ?? 0) : ($row['id'] ?? 0));
                if ($id === 0)
                {
                    continue;
                }
                $card = $game->getCardObjectFromDb($id);
                if ($card !== null)
                {
                    $cards[] = $card->getPropertyArray($game);
                }
            }
            $args["cards"] = $cards;
            $args["mercenaryIds"] = $this->getRevealedMercenaryIds($game, $revealed);
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2
            || $state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3)
        {
            $mercenaryId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $mercenary = $game->getCardObjectFromDb($mercenaryId);
            if ($mercenary !== null)
            {
                $args["character"] = $mercenary->getPropertyArray($game);
            }
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2)
        {
            $owner = $this->getOwningCard($game->theah);
            $args["locationIds"] = $this->getLocationsPlayerCanLoseControl($game->theah, (int)$owner->ControllerId);
        }

        return $args;
    }

    public function actFromActionPass(Game $game, int $state): void
    {
        parent::actFromActionPass($game, $state);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT)
        {
            $owner = $this->getOwningCard($game->theah);

            $game->notify->all("message", '${player_name} chooses not to recruit a revealed Mercenary.', [
                "player_name" => $game->getActivePlayerName(),
            ]);

            $this->sinkAllRevealed($game);

            $actionResolvedEvent = EventFactory::createActionResolvedEvent($owner->ControllerId);
            $game->theah->queueEvent($actionResolvedEvent);

            $game->gamestate->nextState("pass");
        }
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT)
        {
            $revealed = $this->getStoredRevealedCards($game);
            $mercenaryIds = $this->getRevealedMercenaryIds($game, $revealed);
            if (! in_array($id, $mercenaryIds, true))
            {
                throw new UserException("Card is not a revealed Mercenary.");
            }

            $card = $game->getCardObjectFromDb($id);
            if ($card === null || $card->Location != Game::LOCATION_CITY_DECK)
            {
                throw new UserException("Card is not in the City Deck.");
            }

            $game->globals->set(Game::CHOSEN_CARD, $id);

            $game->notify->all("message", '${player_name} chooses to recruit ${mercenary}.', [
                "player_name" => $game->getActivePlayerName(),
                "mercenary" => $card->Name,
            ]);

            $game->gamestate->nextState("mercenaryChosen");
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3)
        {
            // id 1 = Parley Yes; id 2 = Parley No
            if ($id !== 1 && $id !== 2)
            {
                throw new UserException("Invalid Parley choice.");
            }

            $mercenaryId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $mercenary = $game->getCardObjectFromDb($mercenaryId);
            $parleying = ($id === 1);

            if ($parleying)
            {
                $game->notify->all("message", '${player_name} chooses to Parley with ${mercenary}.', [
                    "player_name" => $game->getActivePlayerName(),
                    "mercenary" => $mercenary->Name,
                ]);
            }
            else
            {
                $game->notify->all("message", '${player_name} chooses not to Parley with ${mercenary}.', [
                    "player_name" => $game->getActivePlayerName(),
                    "mercenary" => $mercenary->Name,
                ]);
            }

            $this->commitRecruitAndEnterPay($game, $parleying);
            $game->gamestate->nextState("parleyChosen");
        }
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2)
        {
            $location = $ids[0] ?? null;
            if ($location === null || $location === '')
            {
                throw new UserException("No location chosen.");
            }

            $owner = $this->getOwningCard($game->theah);
            $validLocations = $this->getLocationsPlayerCanLoseControl($game->theah, (int)$owner->ControllerId);
            if (! in_array($location, $validLocations, true))
            {
                throw new UserException("You cannot lose control of that location.");
            }

            $game->globals->set(Game::CHOSEN_LOCATION, $location);

            $mercenaryId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $mercenary = $game->getCardObjectFromDb($mercenaryId);
            $performerId = (int)$game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->getCardObjectFromDb($performerId);

            // WHY: Offer Parley only when the merc is Negotiable AND the performer can pay
            // the engage cost (stRecruit Parleyable: !Engaged && !Mercenary). Wound may have
            // left them Engaged from an earlier effect; engaged → skip straight to pay.
            if ($mercenary instanceof CityCharacter
                && $mercenary->Negotiable
                && $performer instanceof Character
                && $this->canPerformerParley($performer))
            {
                $game->gamestate->nextState("locationChosen");
            }
            else
            {
                $this->commitRecruitAndEnterPay($game, false);
                $game->gamestate->nextState("recruitNoParley");
            }
        }
    }
}
