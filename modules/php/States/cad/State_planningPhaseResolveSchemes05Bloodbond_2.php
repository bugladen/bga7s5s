<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_planningPhaseResolveSchemes05Bloodbond_2 extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND_2,
            type: StateType::ACTIVE_PLAYER,
            name: "planningPhaseResolveSchemes_05Bloodbond_2",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: 'Il Taglio che Lega: ${actplayer} may shuffle up to three Thugs from their discard into their deck.',
            descriptionMyTurn: 'Il Taglio che Lega: ${you} may shuffle up to three Thugs from your discard into your deck:',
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
    public function actFromCardWithIds(string $ids): void
    {
        $this->game->actFromCardWithIds($ids);
    }

    #[PossibleAction]
    public function actFromCardPass(): void
    {
        $this->game->actFromCardPass();
    }

    public function zombie(int $playerId): void
    {
        // Pass = shuffle zero.
        $this->game->actFromCardPass();
    }
}
