<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Bloodpact_2 extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Bloodpact_2",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: 'Signed in Blood: ${actplayer} must choose a location to lose control of.',
            descriptionMyTurn: 'Signed in Blood: ${you} must choose a location to lose control of (Mercenary recruits there):',
            transitions: [
                "back" => States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT,
                "locationChosen" => States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3,
                // WHY: Commit queues lose-control/place/sink + Transition("05Bloodpact_pay").
                // Drain via HD_EVENTS so the merc is on the board before PAY UI (Kaspar places earlier).
                "recruitNoParley" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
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

    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        $args = $this->game->argsForState();
        $locationIds = $args['args']['locationIds'] ?? ($args['locationIds'] ?? []);
        if (! is_array($locationIds) || count($locationIds) === 0)
        {
            $this->game->actBack();
            return;
        }

        $this->game->actFromCardWithLocations(json_encode([$locationIds[0]]));
    }
}
