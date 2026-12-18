<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_03025b extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("Move Both Participants to Any City Location");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        // Gambling Technique: actor must have gambled for their combat card this round.
        if (! $theah->game->globals->get(Game::DUEL_GAMBLED, false))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($actor === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

        // WHY: Cannot move both participants if the adversary is already in discard/locker.
        $adversaryId = $theah->getDuelOpponentId($actor->Id);
        $adversary = $theah->getCharacterById($adversaryId);
        if ($adversary === null || $theah->game->characterIsInDiscardOrLocker($adversary))
        {
            return false;
        }

        return true;
    }

    // WHY: Keep the technique button visible when either participant cannot move so
    // the player can attempt it and see why it failed (Technique_01036 / Maneuver_01033
    // shape). Without an activate-time gate, actFromTechniqueWithIds queues two separate
    // moves: queueEvent drops only the Harpooned/Shackled participant and moves the
    // other, splitting the duel across two locations.
    public function eventCheck(Event $event)
    {
        parent::eventCheck($event);

        if ($event instanceof EventTechniqueActivated && $event->techniqueId == $this->Id)
        {
            $inDuel = $event->theah->game->globals->get(Game::IN_DUEL, false);
            $actor = $inDuel ? $event->theah->getDuelRoundActor() : $this->getOwningCharacter($event->theah);
            $adversary = $inDuel ? $event->theah->getDuelRoundOpponent() : null;

            foreach ([$actor, $adversary] as $participant)
            {
                if ($participant === null)
                {
                    continue;
                }
                if ($inDuel && $participant->hasCondition(Game::HARPOON_CONDITION))
                {
                    throw new UserException(sprintf(
                        $event->theah->game->translate("%s is Harpooned and cannot move for the remainder of the duel."),
                        $participant->Name
                    ));
                }
                if ($participant->hasCondition(Game::SHACKLES_CONDITION))
                {
                    throw new UserException(sprintf(
                        $event->theah->game->translate("%s is Shackled and cannot move."),
                        $participant->Name
                    ));
                }
            }
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            // WHY: Dame of Swords can copy 03025b on a Challenge (inDuel=false).
            // Defer challenge-time picker to EventGenerateChallengeThreat + CHALLENGE_ACCEPTED
            // so the transition routes through GENERATE_THREAT_EVENTS (4580), not 4550.
            if ($event->inDuel)
            {
                $owner = $this->getOwningCharacter($event->theah);
                $transitionEvent = EventFactory::createTransitionEvent($event->playerId, $owner->Id, "03025b", $this->Id);
                $event->theah->queueEvent($transitionEvent);
                $this->setUsed($event->theah, true);
            }
        }

        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $owner = $this->getOwningCharacter($event->theah);
                $adversaryId = (int) $event->theah->game->globals->get(Game::CHOSEN_TARGET, 0);
                $adversary = $adversaryId > 0 ? $event->theah->getCharacterById($adversaryId) : null;
                if ($owner !== null && $adversary !== null && ! $event->theah->game->characterIsInDiscardOrLocker($adversary))
                {
                    $transitionEvent = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "03025b", $this->Id);
                    $event->theah->queueEvent($transitionEvent);
                    $this->setUsed($event->theah, true);
                }
            }
        }
    }

    public function getArgsFromTechnique(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromTechnique($game, $state, $stateName);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_03025B
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B)
        {
            $args["locationIds"] = array_keys($game->theah->getCityLocations());
        }

        return $args;
    }

    public function actFromTechniqueWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromTechniqueWithIds($game, $state, $stateName, $ids);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_03025B
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B)
        {
            $location = $ids[0];
            if (! array_key_exists($location, $game->theah->getCityLocations()))
            {
                throw new UserException($game->translate('Invalid location.'));
            }

            $inDuel = $state == States::DUEL_CHOOSE_TECHNIQUE_03025B;
            $actor = $inDuel
                ? $game->theah->getDuelRoundActor()
                : $this->getOwningCharacter($game->theah);
            $adversaryId = $inDuel
                ? ($actor !== null ? $game->theah->getDuelOpponentId($actor->Id) : 0)
                : (int) $game->globals->get(Game::CHOSEN_TARGET, 0);
            $adversary = $adversaryId > 0 ? $game->theah->getCharacterById($adversaryId) : null;

            if ($actor === null || $adversary === null)
            {
                $game->gamestate->nextState();
                return;
            }

            // WHY shared batchId: Cornered/UL deleteEventBatch at intercept strips both
            // halves before either converts to CardMoved. Adversary first so Cornered's
            // offer stacks before the actor sibling would drain.
            $batchId = $game->getNextEventBatchId();

            $moveAdversary = EventFactory::createCardMovingEvent(
                $adversary->ControllerId,
                $adversary->Id,
                $adversary->Location,
                $location,
                $engage = false,
                $actor->Id,
                $this->Id
            );
            $moveAdversary->batchId = $batchId;

            $moveActor = EventFactory::createCardMovingEvent(
                $actor->ControllerId,
                $actor->Id,
                $actor->Location,
                $location,
                $engage = false,
                $actor->Id,
                $this->Id
            );
            $moveActor->batchId = $batchId;

            // WHY eventCheck both before queueing either: if one participant cannot move
            // (Harpoon/Shackles), neither may move — otherwise the duel splits across locations.
            $game->theah->eventCheck($moveAdversary);
            $game->theah->eventCheck($moveActor);

            $game->notify->all("message", clienttranslate('${player_name} has chosen to move both participants to ${location_name}.'), [
                "i18n" => ["location_name"],
                "player_name" => $game->getPlayerNameById($actor->ControllerId),
                "location_name" => $location,
            ]);

            $game->theah->queueEvent($moveAdversary);
            $game->theah->queueEvent($moveActor);

            $game->gamestate->nextState();
        }
    }
}
