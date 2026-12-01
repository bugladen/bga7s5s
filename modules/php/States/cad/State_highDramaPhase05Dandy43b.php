<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaPhase05Dandy43b extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase05Dandy43b",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            // Reuses 05DANDY43B state id for Action_05Dandy43c wealth pay.
            description: '${actplayer} is paying 2 Wealth.',
            descriptionMyTurn: 'Claude de la Roche: ${you} must discard cards to pay 2 Wealth:',
            transitions: [
                "done" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
                "back" => States::HIGH_DRAMA_IN_PLAY_ACTION_DISPATCH,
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
    public function actFromCardWithIds(string $ids): void
    {
        $this->game->actFromCardWithIds($ids);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        // WHY: Wealth not paid yet — Back returns to action dispatch.
        $this->game->gamestate->nextState("back");
    }

    public function zombie(int $playerId): void
    {
        $resolved = EventFactory::createActionResolvedEvent($playerId);
        $this->game->theah->queueEvent($resolved);
        $this->game->gamestate->nextState("zombie");
    }
}
