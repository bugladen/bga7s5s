<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Retainer_2 extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Retainer_2",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: '${actplayer} is choosing options to perform an Action.',
            descriptionMyTurn: 'Retainer: ${you} must choose an adjacent City location to move to:',
            transitions: [
                "locationChosen" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
                "back" => States::HIGH_DRAMA_PLAYER_TURN_05RETAINER,
                "zombie" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        return $this->game->argsForState();
    }

    #[PossibleAction]
    public function actFromCardWithLocations(string $locations): void
    {
        $this->game->actFromCardWithLocations($locations);
    }

    // WHY: Engage cost not paid until location confirm — Back re-picks the Diplomat.
    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->gamestate->nextState("back");
    }

    public function zombie(int $playerId): void
    {
        $this->game->theah->buildCity();
        $sourceId = (int) $this->game->globals->get(Game::TRANSITION_SOURCE_ID);
        $retainer = $this->game->theah->getCardById($sourceId);
        $current = $retainer === null ? '' : $retainer->Location;

        $locations = $current === ''
            ? []
            : $this->game->theah->getAdjacentCityLocations($current, $includeHome = false);

        if (count($locations) === 0)
        {
            $resolved = EventFactory::createActionResolvedEvent($playerId);
            $this->game->theah->queueEvent($resolved);
            $this->game->gamestate->nextState("zombie");
            return;
        }

        $this->game->actFromCardWithLocations(json_encode([$locations[0]]));
    }
}
