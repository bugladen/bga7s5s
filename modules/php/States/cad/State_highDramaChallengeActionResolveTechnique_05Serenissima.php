<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_highDramaChallengeActionResolveTechnique_05Serenissima extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_05SERENISSIMA,
            type: StateType::ACTIVE_PLAYER,
            // WHY: challenge picker name matches duel picker for JS reuse.
            name: "highDramaChallengeActionResolveTechnique_05Serenissima",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: '${actplayer} is choosing a card to discard.',
            descriptionMyTurn: 'Patricia Moustakas: ${you} must discard a card:',
            transitions: [
                // WHY: Discard fires after Accept/Intervene from GENERATE_THREAT_EVENTS —
                // return there so threat resolution / duel start can finish (04017 shape).
                "" => States::HIGH_DRAMA_CHALLENGE_ACTION_GENERATE_THREAT_EVENTS,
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
        // WHY: Cost-bearing Technique — prefer discarding first hand card over skipping.
        $hand = $this->game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId);
        if (count($hand) > 0)
        {
            $card = reset($hand);
            $this->game->actFromCardWithId((string)$card->Id);
            return;
        }

        $this->game->gamestate->nextState();
    }
}
