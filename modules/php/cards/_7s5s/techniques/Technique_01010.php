<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_01010 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Sink Cards from the Adversary's Faction Deck");
    }

    /**
     * WHY: Challenge has no duel round — getDuelRoundOpponent() fatals on a null actor.
     * Adversary is CHOSEN_TARGET via GenerateThreat (Intervene can retarget).
     * Same rule as Technique_01090 / 01193 / 02026.
     */
    private function getAdversary(Theah $theah, int $adversaryId = 0): ?Character
    {
        if ($adversaryId)
        {
            return $theah->getCharacterById($adversaryId);
        }

        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            return $theah->getDuelRoundOpponent();
        }

        $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0);
        if (! $chosenId)
        {
            return null;
        }

        return $theah->getCharacterById($chosenId);
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            // WHY: Challenge Resolve runs before Accept/Refuse. The sink picker must
            // not fire on Refuse — defer to EventGenerateChallengeThreat + CHALLENGE_ACCEPTED
            // (01090 / 04017 shape). In-duel Resolve is the real effect timing.
            if ($event->inDuel)
            {
                $owner = $this->getOwningCharacter($event->theah);
                $transition = EventFactory::createTechniqueTransitionEvent($owner->ControllerId, $owner->Id, "01010", $this->Id);
                $event->theah->queueEvent($transition);
            }
        }

        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            // WHY: Accept-gate the sink picker so Refuse never peeks at the adversary's
            // deck. Gate on CHALLENGE_ACCEPTED (Intervene sets this without
            // EventChallengeAccepted). !preview: Accept args dry-run must not queue.
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $owner = $this->getOwningCharacter($event->theah);
                if ($owner !== null)
                {
                    $transition = EventFactory::createTechniqueTransitionEvent(
                        $owner->ControllerId,
                        $owner->Id,
                        "01010",
                        $this->Id
                    );
                    $event->theah->queueEvent($transition);
                }
            }
        }
    }

    public function getArgsFromTechnique(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromTechnique($game, $state, $stateName);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_01010
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_01010)
        {
            $owner = $this->getOwningCharacter($game->theah);

            $adversary = $this->getAdversary($game->theah);

            $characters = $game->theah->getCharactersAtLocationByPlayerId($owner->Location, $owner->ControllerId);
            // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
            $characters = array_filter($characters, fn($character) => $character->hasTrait("Strega", $owner));
            $count = count($characters) > 0 ? 2 : 1;

            $cardInfos = $game->getCardsOnTopOfPlayerFactionDeck($adversary->ControllerId, $count);
            $cards = [];
            foreach ($cardInfos as $cardInfo)
            {
                $card = $game->getCardObjectFromDb($cardInfo['id']);
                $cards[] = $card->getPropertyArray($game);
            }
            $args['cards'] = $cards;

        }

        return $args;
    }

    public function actFromTechniqueWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromTechniqueWithIds($game, $state, $stateName, $ids);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_01010
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_01010)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $characters = $game->theah->getCharactersAtLocationByPlayerId($owner->Location, $owner->ControllerId);
            $characters = array_filter($characters, fn($character) => $character->hasTrait("Strega", $owner));
            $count = count($characters) > 0 ? 2 : 1;

            $adversary = $this->getAdversary($game->theah);
            $cardInfos = $game->getCardsOnTopOfPlayerFactionDeck($adversary->ControllerId, $count);
            $availableCards = [];
            foreach ($cardInfos as $cardInfo)
            {
                $card = $game->getCardObjectFromDb($cardInfo['id']);
                $availableCards[] = $card;
            }

            $availableIds = array_map(fn($card) => $card->Id, $availableCards);

            $deck = $game->getGameDeckObject();
            $deckName = $game->getPlayerFactionDeckName($adversary->ControllerId);
            foreach ($ids as $id)
            {
                if (! in_array($id, $availableIds))
                {
                    throw new \BgaUserException(sprintf($game->translate("Selected card is not in the top %s card(s) of your Adversary's Faction Deck"), $count));
                }

                $deck->insertCardOnExtremePosition($id, $deckName, false);
            }

            $game->notify->all("message", clienttranslate('${player_name} has chosen to sink ${count} card(s) from the top of the Adversary\'s Faction Deck.'), [
                'player_name' => $game->getActivePlayerName(),
                'count' => count($ids),
            ]);

            $game->gamestate->nextState();
        }
    }
}
