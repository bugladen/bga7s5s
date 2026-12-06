<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Bloodpact_3 extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Bloodpact_3",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: 'Signed in Blood: ${actplayer} must choose whether to Parley.',
            descriptionMyTurn: 'Signed in Blood: ${you} must choose whether to Parley with the Mercenary:',
            transitions: [
                "back" => States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2,
                // WHY: Same HD_EVENTS drain as recruitNoParley — place before PAY.
                "parleyChosen" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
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
    public function actFromCardWithId(int $id): void
    {
        $this->game->actFromCardWithId($id);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        // WHY: Prefer Parley when offered (same as Kaspar-style recruit zombies).
        $this->game->actFromCardWithId(1);
    }
}
