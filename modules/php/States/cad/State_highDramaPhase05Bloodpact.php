<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Bloodpact extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Bloodpact",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: 'Signed in Blood: ${actplayer} may choose a revealed Mercenary to recruit.',
            descriptionMyTurn: 'Signed in Blood: ${you} may choose a revealed Mercenary to recruit (or Pass to sink all):',
            transitions: [
                "pass" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
                "mercenaryChosen" => States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2,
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
    public function actFromCardPass(): void
    {
        $this->game->actFromCardPass();
    }

    public function zombie(int $playerId): void
    {
        // WHY: "You may" — Pass sinks all without recruiting.
        $this->game->actFromCardPass();
    }
}
