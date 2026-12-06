<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_planningPhaseResolveSchemes05Bloodpact extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODPACT,
            type: StateType::ACTIVE_PLAYER,
            name: "planningPhaseResolveSchemes_05Bloodpact",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: 'Signed in Blood: ${actplayer} must choose two different city locations to place Renown onto.',
            descriptionMyTurn: 'Signed in Blood: ${you} must choose two different city locations to place Renown onto: ',
            transitions: [
                "" => States::PLANNING_PHASE_RESOLVE_SCHEMES_EVENTS,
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
    public function actCityLocationsForRenownSelected(string $locations): void
    {
        $this->game->actCityLocationsForRenownSelected($locations);
    }

    public function zombie(int $playerId): void
    {
        $this->game->gamestate->nextState();
    }
}
