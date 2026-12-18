<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskCityAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_01056 extends RiskCityAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Issue Challenge");
        $this->RequiresPerformerSelected = true;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $characters = $theah->getCharactersInCityByPlayerId($playerId);
        $characters = array_filter($characters, fn($character) => $character->canChallenge($theah));

        $charactersThatCanChallenge = [];
        foreach ($characters as $character)
        {
            $opponents = $theah->getCharactersAtLocation($character->Location);
            $opponents = array_filter($opponents, fn($opponent) => $opponent->isNotControlledByPlayer($playerId));
            if (count($opponents) > 0)
            {
                $charactersThatCanChallenge[] = $character;
            }
        }

        return count($charactersThatCanChallenge) > 0;
    }

    public function getPerformersForAction(int $playerId, Theah $theah): array
    {
        $performers = parent::getPerformersForAction($playerId, $theah);
        $performers = array_values(array_filter($performers, fn($character) => $character->canChallenge($theah)));

        $charactersThatCanChallenge = [];
        foreach ($performers as $performer)
        {
            $opponents = $theah->getCharactersAtLocation($performer->Location);
            $opponents = array_filter($opponents, fn($opponent) => $opponent->isNotControlledByPlayer($playerId));
            if (count($opponents) > 0)
            {
                $charactersThatCanChallenge[] = $performer;
            }
        }

        return $charactersThatCanChallenge;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTransitionEvent($event->playerId, $owner->Id, '01056', $this->Id);
            $event->theah->queueEvent($transition);

            // createActionResolvedEvent() is queued by stChallengeActionCheckCancelled — both
            // when the defender moves home (cancelled path) and when the challenge resolves
            // (accept/reject path). Risk-from-hand cleanup is handled by FrameworkActionsTrait.
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01056)
        {
            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);
            $args['performerId'] = $performerId;

            $opponents = $game->theah->getCharactersAtLocation($performer->Location);
            $opponents = array_values(array_filter($opponents, fn($opponent) => $opponent->isNotControlledByPlayer($game->getActivePlayerId())));
            $args['characterIds'] = array_map(fn($opponent) => $opponent->Id, $opponents);
        }

        return $args;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
        $performer = $game->theah->getCharacterById($performerId);

        if ($character->ControllerId == $performer->ControllerId)
        {
            return [false, $game->translate("You cannot challenge a character that is controlled by you.")];
        }

        if ($character->Location != $performer->Location)
        {
            return [false, $game->translate("You cannot challenge a character that is not at the same location as you.")];
        }

        return [true, ""];
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01056)
        {
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException($game->translate("Character not found."));
            }

            $performerId = $game->globals->get(Game::CHOSEN_PERFORMER);
            $performer = $game->theah->getCharacterById($performerId);

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $game->notify->all("message", clienttranslate('${player_name} chose ${performer_inject_code} to confront ${character_inject_code}.'), [
                'player_name' => $game->getPlayerNameById($performer->ControllerId),
                'performer_inject_code' => $performer->getInjectCode(),
                'character_inject_code' => $target->getInjectCode(),
            ]);

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            $owner = $this->getOwningCard($game->theah);

            // WHY: Standard technique → stIssueChallenge path fires ChallengeIssued (with
            // activatedTechniqueId) before CHECK_CANCELLED inserts the move-home choice.
            // Do not fire ChallengeIssued here — that would double-issue and skip techniques
            // (Langschwert +1 Thrust never offered). Card text: issue first, then they may
            // move Home and cancel.
            $game->globals->set(Game::CHALLENGE_TYPE, Game::MOVE_ALONG_CHALLENGE_TYPE);
            $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
            $game->globals->set(Game::CHALLENGE_CANCELLED, false);
            $game->globals->set(Game::CHOSEN_LOCATION, $performer->Location);
            $game->globals->delete(Game::CHOSEN_TECHNIQUE);

            // Challenger activates a Technique (or passes), then stIssueChallenge, then
            // CHECK_CANCELLED routes MOVE_ALONG to the defender's move-home choice.
            $transition = EventFactory::createTransitionEvent($performer->ControllerId, $owner->Id, '01056_3', $this->Id);
            $game->theah->queueEvent($transition);

            $game->gamestate->nextState();
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01056_2)
        {
            $targetId = $game->globals->get(Game::CHOSEN_TARGET);
            $target = $game->theah->getCharacterById($targetId);
            $owner = $this->getOwningCard($game->theah);

            // Move Home — CHECK_CANCELLED cancels only if they actually arrive Home
            // (card text: "If they do, cancel"). Stubborn / Lodestone leave them in city;
            // do not stamp CHALLENGE_CANCELLED here or a blocked move still kills the duel.
            if ($id == 1)
            {
                if ($target->cannotMove())
                {
                    $game->notify->all("message", clienttranslate('${target_inject_code} cannot move Home. The challenge continues.'), [
                        'target_inject_code' => $target->getInjectCode(),
                    ]);

                    $transition = EventFactory::createTransitionEvent($target->ControllerId, $owner->Id, '01056_5', $this->Id);
                    $game->theah->queueEvent($transition);
                }
                else
                {
                    $game->notify->all("message", clienttranslate('${player_name} chose to move ${target_inject_code} home.'), [
                        'player_name' => $game->getPlayerNameById($target->ControllerId),
                        'target_inject_code' => $target->getInjectCode(),
                    ]);

                    $moveEvent = EventFactory::createCardMovingEvent($target->ControllerId, $target->Id, $target->Location, Game::LOCATION_PLAYER_HOME, $engage = true, $owner->Id, $this->Id);
                    $game->theah->queueEvent($moveEvent);

                    $game->globals->set(Game::MOVE_ALONG_HOME_CHOSEN, true);

                    $transition = EventFactory::createTransitionEvent($target->ControllerId, $owner->Id, '01056_4', $this->Id);
                    $game->theah->queueEvent($transition);
                }
            }

            // Continue — Accept/Reject/Intervene. Skip CHECK_CANCELLED so MOVE_ALONG does
            // not re-offer move-home (that gate only runs once after technique/issue).
            if ($id == 2)
            {
                $game->notify->all("message", clienttranslate('${player_name} chose to continue with Challenge.'), [
                    'player_name' => $game->getPlayerNameById($target->ControllerId),
                ]);

                $transition = EventFactory::createTransitionEvent($target->ControllerId, $owner->Id, '01056_5', $this->Id);
                $game->theah->queueEvent($transition);
            }

            $game->gamestate->nextState();
        }
    }
}