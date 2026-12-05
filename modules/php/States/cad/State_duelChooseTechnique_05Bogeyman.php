<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\States\cad;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;

class State_duelChooseTechnique_05Bogeyman extends GameState
{
    function __construct(
        protected Game $game,
    )
    {
        parent::__construct($game,
            id: States::DUEL_CHOOSE_TECHNIQUE_05BOGEYMAN,
            type: StateType::ACTIVE_PLAYER,
            name: "duelChooseTechnique_05Bogeyman",

            // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
            description: '${actplayer} is choosing options to perform a Technique.',
            // WHY: ${technique_choices} swaps when combat card(s) have dashed Riposte.
            descriptionMyTurn: 'Il Ragno' . ': ${you} must choose ${technique_choices}: ',
            transitions: [
                "" => States::DUEL_CHOOSE_TECHNIQUE_EVENTS,
            ],
        );
    }

    public function getArgs(): array
    {
        $this->game->theah->buildCity();

        // WHY: EventHub zeroes Technique Riposte when every combat card this round
        // is DashedRiposte — hide the option so the player is not offered a no-op.
        $riposteAvailable = ! $this->game->theah->currentRoundCombatCardsHaveDashedRiposte();

        // WHY: Prototype CAD — plain English fragments, no clienttranslate / no i18n arg.
        if ($riposteAvailable)
        {
            $techniqueChoices = '+1 Thrust or +1 Riposte';
        }
        else
        {
            $techniqueChoices = '+1 Thrust';
        }

        return [
            'technique_choices' => $techniqueChoices,
            'riposteAvailable' => $riposteAvailable,
        ];
    }

    #[PossibleAction]
    public function actFromCardWithId(string $id): void
    {
        $this->game->actFromCardWithId($id);
    }

    public function zombie(int $playerId): void
    {
        // WHY: Default UseThrust=false → Riposte. When Riposte is dashed, pick Thrust.
        if (! $this->game->theah->currentRoundCombatCardsHaveDashedRiposte())
        {
            $this->game->gamestate->nextState();
            return;
        }

        $this->game->actFromCardWithId('1');
    }
}
