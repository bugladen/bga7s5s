<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_05Bloodbond extends CardReaction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no translate (hide from translators).
        $this->Name = "Lose Brute; Leader +1 Crew Cap";
    }

    public function getReactionDescription(Theah $theah): string
    {
        return parent::getReactionDescription($theah)
            . '${you} may choose a character to lose Brute; your Leader gains +1 Crew Cap: ';
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $brutes = $this->getBruteTargets($theah);
        foreach ($brutes as $character)
        {
            $array[] = $this->createButtonProperty(
                $theah->game,
                $character->Name . ' loses Brute',
                'loseBrute-' . $character->Id
            );
        }

        // WHY: Ability grammar — if no legal Brute target, skip that effect and still
        // offer the Crew Cap gain via Resolve.
        if (count($brutes) == 0)
        {
            $array[] = $this->createButtonProperty($theah->game, 'Gain +1 Crew Cap', 'resolve');
        }

        $array[] = $this->createButtonProperty($theah->game, 'Pass', 'pass');

        return $array;
    }

    /**
     * Any in-play character with Brute (printed text does not say your/opposing).
     *
     * @return list<Character>
     */
    private function getBruteTargets(Theah $theah): array
    {
        return array_values(array_filter(
            $theah->getCharactersInPlay(),
            fn($character) => $character instanceof Character && $character->hasTrait('Brute')
        ));
    }

    private function handCount(Theah $theah, int $playerId): int
    {
        return count($theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $playerId));
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventDuskPhaseEnd && $this->isAvailable())
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner === null)
            {
                return;
            }

            $leader = $event->theah->getLeaderByPlayerId($owner->ControllerId);
            if (! ($leader instanceof Leader) || ! $leader->hasCondition(Game::BLOODBOND_ACTIVE))
            {
                return;
            }

            // Cost left of •: three or fewer cards in hand (post dusk discard).
            if ($this->handCount($event->theah, $owner->ControllerId) > 3)
            {
                $leader->removeCondition(Game::BLOODBOND_ACTIVE);
                $leader->IsUpdated = true;
                $event->theah->game->updateCardObjectInDb($leader);
                return;
            }

            // WHY: Belt-and-suspenders vs Theah deliver + stale world double-fire when
            // dusk phases chain in one request (see deliverDuskPhaseEndToBloodbondSchemes).
            if ($event->theah->areTransitionEventsOfTypeForPlayerQueued($owner->ControllerId, $this->Id))
            {
                return;
            }

            $transition = EventFactory::createReactionTransitionEvent(
                $owner->ControllerId,
                $owner->Id,
                $this->Id
            );
            $event->theah->queueEvent($transition);
        }

        // Safety: clear arming if the player never saw/resolved the offer.
        if ($event instanceof EventDuskEndOfDay)
        {
            $owner = $this->getOwningCard($event->theah);
            if ($owner === null)
            {
                return;
            }

            $leader = $event->theah->getLeaderByPlayerId($owner->ControllerId);
            if ($leader instanceof Leader && $leader->hasCondition(Game::BLOODBOND_ACTIVE))
            {
                $leader->removeCondition(Game::BLOODBOND_ACTIVE);
                $leader->IsUpdated = true;
                $event->theah->game->updateCardObjectInDb($leader);
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        $owner = $this->getOwningCard($game->theah);
        $leader = $owner !== null
            ? $game->theah->getLeaderByPlayerId($owner->ControllerId)
            : null;

        if ($reactionId === 'pass')
        {
            if ($leader instanceof Leader && $leader->hasCondition(Game::BLOODBOND_ACTIVE))
            {
                $leader->removeCondition(Game::BLOODBOND_ACTIVE);
                $leader->IsUpdated = true;
                $game->updateCardObjectInDb($leader);
            }
            $game->gamestate->nextState('done');
            return;
        }

        if ($owner === null || ! ($leader instanceof Leader))
        {
            $game->gamestate->nextState('done');
            return;
        }

        // Effects left-to-right: lose Brute (if targeted), then +1 Crew Cap.
        if (str_starts_with($reactionId, 'loseBrute-'))
        {
            $characterId = (int) substr($reactionId, strlen('loseBrute-'));
            $character = $game->theah->getCharacterById($characterId);
            if ($character === null || ! $character->hasTrait('Brute'))
            {
                $game->notify->all('message', '${scheme_inject_code}: that character can no longer lose Brute.', [
                    'scheme_inject_code' => $owner->getInjectCode(),
                ]);
            }
            else
            {
                $character->removeTrait($game, 'Brute');
                // WHY: Duration default (rulebook) — lasting effects end at End of Day.
                // Stamp for Character EndOfDay restore after stDuskEndOfDay's Brute-discard
                // snapshot (End of Dusk → End of Day: lose Brute so they skip discard,
                // then restore for the next Day).
                if (! $character->hasCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION))
                {
                    $character->addCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION);
                }
                $bruteEvent = EventFactory::createCharacterLostBruteEvent($character->ControllerId, $character->Id);
                $game->theah->queueEvent($bruteEvent);
                $character->IsUpdated = true;
                $game->updateCardObjectInDb($character);

                $game->notify->all('message', '${scheme_inject_code}: ${player_name} removed [Brute] from ${inject_code} (until end of day).', [
                    'scheme_inject_code' => $owner->getInjectCode(),
                    'player_name' => $game->getPlayerNameById($owner->ControllerId),
                    'inject_code' => $character->getInjectCode(),
                ]);
            }
        }

        // +1 Crew Cap until end of day — apply before LostBrute Cap check drains.
        if (! $leader->hasCondition(Game::BLOODBOND_CREW_CAP_CONDITION))
        {
            $leader->ModifiedCrewCap += 1;
            $leader->addCondition(Game::BLOODBOND_CREW_CAP_CONDITION);
            $leader->IsUpdated = true;

            $game->notify->all('bloodbondCrewCapConditionStarted', '${scheme_inject_code}: ${leader_inject_code} gains +1 Crew Cap (until end of day).', [
                'scheme_inject_code' => $owner->getInjectCode(),
                'leader_inject_code' => $leader->getInjectCode(),
                'cardId' => $leader->Id,
                'playerId' => $leader->ControllerId,
                'leader' => $leader->getPropertyArray($game),
            ]);
        }

        if ($leader->hasCondition(Game::BLOODBOND_ACTIVE))
        {
            $leader->removeCondition(Game::BLOODBOND_ACTIVE);
            $leader->IsUpdated = true;
        }
        $game->updateCardObjectInDb($leader);

        $this->setUsed($game->theah, true);
        $game->gamestate->nextState('done');
    }
}
