<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Hung;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _05Hung extends Scheme implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "The Measure of a Man";
        $this->Image = "05Hung.v4.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        // WHY: Stub CardNumber=10 matches CAD sequence; resolve state ids use 2605101*
        // because William already owns natural 2605010* for the same stub number.
        $this->CardNumber = 10;

        $this->initializeFaction("Montaigne");

        $this->Initiative = 51;
        $this->PanacheModifier = -1;

        $this->Traits = [
            "Fashion",
            "Commerce",
        ];

        $this->Text = "<p>Add a Renown to [The City Forum] and another location.</p>
<p>Put target Attire from your discard pile into your hand.</p>
<hr />
<p><b>Merchant Reaction:</b> When a pressure occurs at your performer's location • Count only characters equipped with <b>Attire</b>.</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Hung(),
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

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveScheme && $event->scheme->Id == $this->Id)
        {
            $game = $event->theah->game;

            $game->notify->all("message", '${scheme_inject_code} now resolves. Renown will be added to The City Forum. ${player_name} must choose another location for a second Renown, then will search their discard pile for an Attire.', [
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

            // WHY: MEDIUM so Forum Renown drains before the pick state.
            $transition = EventFactory::createTransitionEvent($event->playerId, $this->Id, "05Hung");
            $transition->priority = Event::MEDIUM_PRIORITY;
            $event->theah->queueEvent($transition);
        }
    }

    public function argsFromCard(Game $game, int $state, string $stateName, string $internalId): array
    {
        $args = parent::argsFromCard($game, $state, $stateName, $internalId);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG)
        {
            $args["locationIds"] = $this->getOtherCityLocationNames($game->theah);
        }

        return $args;
    }

    public function actFromCardWithIds(Game $game, int $state, string $stateName, string $internalId, array $ids): void
    {
        parent::actFromCardWithIds($game, $state, $stateName, $internalId, $ids);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG)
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

            // WHY: MEDIUM via EVENTS so the second Renown settles before the Attire discard pick.
            $transition = EventFactory::createTransitionEvent(
                $game->getActivePlayerId(),
                $this->Id,
                "05Hung_2"
            );
            $transition->priority = Event::MEDIUM_PRIORITY;
            $game->theah->queueEvent($transition);

            $game->gamestate->nextState();
        }
    }

    public function actFromCardWithId(Game $game, int $state, string $stateName, string $internalId, int $id): void
    {
        parent::actFromCardWithId($game, $state, $stateName, $internalId, $id);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG_2)
        {
            $playerId = $game->getActivePlayerId();
            $card = $game->getCardObjectFromDb($id);
            if (! $card)
            {
                throw new UserException("Invalid card");
            }

            if (! $card->hasTrait("Attire"))
            {
                throw new UserException("Card must have the Attire trait.");
            }

            $deck = $game->getGameDeckObject($playerId);
            $discardPileName = $game->getPlayerDiscardDeckName($playerId);
            $cardObjects = $deck->getCardsInLocation($discardPileName);
            if (! in_array($card->Id, array_column($cardObjects, 'id')))
            {
                throw new UserException("Card is not in your discard pile.");
            }

            $removeEvent = EventFactory::createCardRemovedFromPlayerDiscardPileEvent($playerId, $card->Id);
            $game->theah->eventCheck($removeEvent);

            $addEvent = EventFactory::createCardAddedToHandEvent($playerId, $card->Id);
            $game->theah->eventCheck($addEvent);

            $game->theah->queueEvent($removeEvent);
            $game->theah->queueEvent($addEvent);

            $game->gamestate->nextState();
        }
    }

    public function actFromCardPass(Game $game, int $state, string $stateName, string $internalId): void
    {
        parent::actFromCardPass($game, $state, $stateName, $internalId);

        if ($state == States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG_2)
        {
            $playerId = $game->getActivePlayerId();
            $deck = $game->getGameDeckObject($playerId);
            $discardPileName = $game->getPlayerDiscardDeckName($playerId);
            foreach ($deck->getCardsInLocation($discardPileName) as $row)
            {
                $card = $game->getCardObjectFromDb($row['id']);
                if ($card && $card->hasTrait("Attire"))
                {
                    throw new UserException("There is an Attire card in your discard pile that you must choose.");
                }
            }

            $game->gamestate->nextState();
        }
    }
}
