<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Dandy43b_2 extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B_2,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Dandy43b_2",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            // Wealth already paid — no Back (heal-then-discard / pay-then-effect shape).
            description: '${actplayer} is choosing a Valet to Muster.',
            descriptionMyTurn: 'Claude de la Roche: ${you} must choose a Valet to Muster from out of play:',
            transitions: [
                "done" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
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
    public function actFromCardWithId(string $id): void
    {
        $this->game->actFromCardWithId($id);
    }

    public function zombie(int $playerId): void
    {
        $resolved = EventFactory::createActionResolvedEvent($playerId);
        $this->game->theah->queueEvent($resolved);
        $this->game->gamestate->nextState("zombie");
    }
}
