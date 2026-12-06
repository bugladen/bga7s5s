<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Bloodbond;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Bloodbond extends Scheme implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Il Taglio che Lega";
        $this->Image = "05BloodBond.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 6;

        $this->initializeFaction("Vodacce");

        $this->Initiative = 29;
        $this->PanacheModifier = 1;

        $this->Traits = [
            "Oath",
            "Conscription",
        ];

        $this->Text = "<p>Add a Renown to [The City Forum] and another location. Shuffle up to three <b>Thugs</b> from your discard pile into your deck.</p>
<hr />
<p><b>Reaction:</b> At the end of Dusk, if you have three or fewer cards in hand • Target character loses Brute and your <b>Leader</b> gains +1 [Crew Cap]. (Until the end of the day.)</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Bloodbond(),
        ];
    }

    /**
     * City locations other than the Forum (the fixed Renown destination).
     *
     * @return string[]
     */
    public function getOtherCityLocationNames(Theah $theah): array
    {
        $names = [];
        foreach ($theah->getCityLocations() as $location)
        {
            if ($location->Name != Game::LOCATION_CITY_FORUM)
            {
                $names[] = $location->Name;
            }
        }

        return $names;
    }

    /**
     * Thug ids currently in the controller's discard pile.
     *
     * @return int[]
     */
    public function getThugIdsInDiscard(Game $game, int $playerId): array
    {
        $ids = [];
        $deck = $game->getGameDeckObject($playerId);
        $discardPileName = $game->getPlayerDiscardDeckName($playerId);
        foreach ($deck->getCardsInLocation($discardPileName) as $row)
        {
            $card = $game->getCardObjectFromDb((int)$row['id']);
            if ($card && $card->hasTrait("Thug"))
            {
                $ids[] = $card->Id;
            }
        }

        return $ids;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveScheme && $event->scheme->Id == $this->Id)
        {
            $game = $event->theah->game;

            $game->notify->all("message", '${scheme_inject_code} now resolves. Renown will be added to The City Forum. ${player_name} must choose another location for a second Renown, then may shuffle up to three Thugs from their discard into their deck.', [
                "scheme_inject_code" => $this->getInjectCode(),
                "player_name" => $game->getPlayerNameById($event->playerId),
            ]);

            $forum = EventFactory::createRenownAddedToLocationEvent(
                $this->ControllerId,
                Game::LOCATION_CITY_FORUM,
                1,
                $this->getInjectCode()
            );
            $event->theah->queueEvent($forum);

            // WHY: End-of-Dusk Reaction lives on this scheme, but cleanup sends schemes to
            // The Locker before EventDuskPhaseEnd (rulebook order). Arm the Leader so
            // Theah can re-deliver PhaseEnd to this locker scheme and the Locker
            // fail-closed can allow the reaction transition (Deal with the Devil shape).
            $leader = $event->theah->getLeaderByPlayerId($this->ControllerId);
            if ($leader instanceof Leader)
            {
                $leader->addCondition(Game::BLOODBOND_ACTIVE);
                $leader->IsUpdated = true;
                $game->updateCardObjectInDb($leader);
            }

            // WHY: MEDIUM so Forum Renown drains before the pick state.
            $transition = EventFactory::createTransitionEvent($event->playerId, $this->Id, "05Bloodbond");
            $transition->priority = Event::MEDIUM_PRIORITY;
            $event->theah->queueEvent($transition);
        }
    }

    public function argsFromCard(Game $game, int $state, string $stateName, string $internalId): array
    {
        $args = parent::argsFromCard($game, $state, $stateName, $internalId);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND)
        {
            $args["locationIds"] = $this->getOtherCityLocationNames($game->theah);
        }

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND_2)
        {
            $playerId = $game->getActivePlayerId();
            $args["ids"] = $this->getThugIdsInDiscard($game, $playerId);
        }

        return $args;
    }

    public function actFromCardWithIds(Game $game, int $state, string $stateName, string $internalId, array $ids): void
    {
        parent::actFromCardWithIds($game, $state, $stateName, $internalId, $ids);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND)
        {
            $locationName = $ids[0];
            $validLocations = $this->getOtherCityLocationNames($game->theah);
            if (! in_array($locationName, $validLocations, true))
            {
                throw new UserException("Location must be a City location other than The City Forum.");
            }

            $renownEvent = EventFactory::createRenownAddedToLocationEvent(
                $this->ControllerId,
                $locationName,
                1,
                $this->getInjectCode()
            );
            $game->theah->eventCheck($renownEvent);
            $game->theah->queueEvent($renownEvent);

            $playerId = $game->getActivePlayerId();
            $thugIds = $this->getThugIdsInDiscard($game, $playerId);
            if (count($thugIds) > 0)
            {
                // WHY: MEDIUM via EVENTS so the second Renown settles before the Thug pick.
                $transition = EventFactory::createTransitionEvent($playerId, $this->Id, "05Bloodbond_2");
                $transition->priority = Event::MEDIUM_PRIORITY;
                $game->theah->queueEvent($transition);
            }
            else
            {
                $game->notify->all("message", '${scheme_inject_code}: ${player_name} has no Thugs in their discard pile to shuffle.', [
                    "scheme_inject_code" => $this->getInjectCode(),
                    "player_name" => $game->getPlayerNameById($playerId),
                ]);
            }

            $game->gamestate->nextState();
        }

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND_2)
        {
            $playerId = $game->getActivePlayerId();
            if (count($ids) > 3)
            {
                throw new UserException("You may shuffle at most three Thugs.");
            }

            $eligible = $this->getThugIdsInDiscard($game, $playerId);
            foreach ($ids as $cardId)
            {
                $cardId = (int)$cardId;
                if (! in_array($cardId, $eligible, true))
                {
                    throw new UserException("Card must be a Thug in your discard pile.");
                }
            }

            $this->shuffleThugsIntoDeck($game, $playerId, array_map('intval', $ids));
            $game->gamestate->nextState();
        }
    }

    public function actFromCardPass(Game $game, int $state, string $stateName, string $internalId): void
    {
        parent::actFromCardPass($game, $state, $stateName, $internalId);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND_2)
        {
            // WHY: "Up to three" — Pass shuffles zero. Always legal (unlike Hung Attire).
            $playerId = $game->getActivePlayerId();
            $game->notify->all("message", '${scheme_inject_code}: ${player_name} chooses not to shuffle any Thugs into their deck.', [
                "scheme_inject_code" => $this->getInjectCode(),
                "player_name" => $game->getPlayerNameById($playerId),
            ]);
            $game->gamestate->nextState();
        }
    }

    /**
     * Sync discard→deck then shuffle. WHY not queue CardAddedToFactionDeck then shuffle:
     * hub inserts run later in stRunEvents, so an immediate shuffle would miss the new cards.
     *
     * @param int[] $ids
     */
    private function shuffleThugsIntoDeck(Game $game, int $playerId, array $ids): void
    {
        if (count($ids) == 0)
        {
            return;
        }

        $deckName = $game->getPlayerFactionDeckName($playerId);
        foreach ($ids as $cardId)
        {
            $card = $game->getCardObjectFromDb($cardId);
            if (! $card)
            {
                continue;
            }

            $game->notify->all("cardRemovedFromPlayerDiscardPile", '${card_inject_code} removed from ${player_name}\'s discard pile.', [
                "player_id" => $playerId,
                "player_name" => $game->getPlayerNameById($playerId),
                "card_inject_code" => $card->getInjectCode(),
                "card" => $card->getPropertyArray($game),
            ]);

            $card->Location = $deckName;
            $card->ControllerId = $playerId;
            $card->IsUpdated = true;
            $game->insertCardOnPlayerFactionDeckExtreme($cardId, $playerId, false);
            $game->updateCardObjectInDb($card);
        }

        $game->getGameDeckObject()->shuffle($deckName);
        $game->notify->all("message", '${scheme_inject_code}: ${player_name} shuffles ${count} Thug(s) into their deck.', [
            "scheme_inject_code" => $this->getInjectCode(),
            "player_name" => $game->getPlayerNameById($playerId),
            "count" => count($ids),
        ]);
    }
}
