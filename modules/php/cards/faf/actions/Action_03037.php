<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_03037 extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Issue an Influence Challenge if Opponent Has Fewer Cards in Hand");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $sanjay = $this->getOwningCharacter($theah);

        if (! $theah->cardInCity($sanjay))
        {
            return false;
        }

        // WHY no !Engaged gate: this action does not Engage Sanjay, so engaged
        // Sanjay remains eligible.
        if (! $sanjay->canChallenge($theah) || $sanjay->DashedInfluence)
        {
            return false;
        }

        return count($this->getEligibleTargets($theah, $sanjay)) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $sanjay = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($event->playerId, $sanjay->Id, "03037", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Gate hub-exit on EventCharacterTargeted surviving so Vittoria/UL/
        // Premonition can redirect or cancel at the printed targeting moment
        // (framework challenge picker + Dabney Action_05DabneyUS01). Before this,
        // act queued 03037_2 alone — CharacterTargeted never fired.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $game = $event->theah->game;
            $sanjay = $this->getOwningCharacter($event->theah);
            $target = $event->theah->getCharacterById($event->targetId);
            if ($target == null)
            {
                return;
            }

            // Sync after Vittoria/DI redirect so the challenge defender matches.
            $game->globals->set(Game::CHOSEN_PERFORMER, $sanjay->Id);
            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);
            $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_INFLUENCE);
            // WHY SANJAY_CHALLENGE_TYPE (kept out of stIssueChallenge's auto-engage
            // list): this is not a basic challenge and the card does not Engage
            // Sanjay. NORMAL_CHALLENGE_TYPE would auto-engage him.
            $game->globals->set(Game::CHALLENGE_TYPE, Game::SANJAY_CHALLENGE_TYPE);

            // WHY: Decline/Pass re-delivers targeting — strip a prior hub-exit first.
            $event->theah->deleteQueuedTransitionsNamed("03037_2");
            $transitionEvent = EventFactory::createTransitionEvent($sanjay->ControllerId, $sanjay->Id, "03037_2", $this->Id);
            $event->theah->queueEvent($transitionEvent);
        }
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $sanjay = $this->getOwningCharacter($game->theah);

        if ($character->ControllerId == $sanjay->ControllerId || $character->ControllerId == 0)
        {
            return [false, $game->translate("Target must be controlled by an opponent.")];
        }

        if ($character->Location != $sanjay->Location)
        {
            return [false, $game->translate("Target must be at Sanjay's location.")];
        }

        if (! $this->opponentHasFewerCardsInHand($game->theah, $sanjay->ControllerId, $character->ControllerId))
        {
            return [false, $game->translate("Their controller must have fewer cards in hand than you.")];
        }

        // WHY: Challenge bans (Patricia, Diplomatic Envoy, ...) only throw later in
        // stIssueChallenge. Reject them here for direct picks and redirects.
        // Pass STAT_INFLUENCE because the global may still hold an earlier stat.
        if (! $game->theah->challengeCanBeIssued($sanjay->Id, $character->Id, Game::STAT_INFLUENCE))
        {
            return [false, $game->translate("That character cannot be issued an Influence challenge.")];
        }

        return [true, ""];
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_03037)
        {
            $sanjay = $this->getOwningCharacter($game->theah);
            $args['performerId'] = $sanjay->Id;

            $targets = $this->getEligibleTargets($game->theah, $sanjay);
            $args['ids'] = array_values(array_map(fn($character) => $character->Id, $targets));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_03037)
        {
            $target = $game->theah->getCharacterById($id);
            if ($target == null)
            {
                throw new UserException($game->translate("Invalid character."));
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $sanjay = $this->getOwningCharacter($game->theah);

            $game->globals->set(Game::CHOSEN_TARGET, $target->Id);

            // WHY: Fire targeting alone here. Challenge hub-exit is queued from
            // handleEvent only when EventCharacterTargeted is not canceled.
            // batchId: UL / Maryam / Vittoria deleteEventBatch on cancel so
            // Pass/Decline re-emit is clean (Dabney Action_05DabneyUS01).
            $batchId = $game->getNextEventBatchId();
            $targetedEvent = EventFactory::createCharacterTargetedEvent(
                $sanjay->ControllerId,
                $target->Id,
                $sanjay->Id,
                $this->Id
            );
            $targetedEvent->batchId = $batchId;
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            // createActionResolvedEvent is queued by the challenge resolution flow.

            $game->gamestate->nextState("targetChosen");
            return;
        }
    }

    // WHY: Escape hatch for tables already sitting in this picker when no legal
    // target remains. A player action (not onEnteringState) so a refresh exposes it.
    public function actFromActionPass(Game $game, int $state): void
    {
        parent::actFromActionPass($game, $state);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_03037)
        {
            $sanjay = $this->getOwningCharacter($game->theah);
            if (count($this->getEligibleTargets($game->theah, $sanjay)) > 0)
            {
                throw new UserException($game->translate("You must choose a target."));
            }

            // The challenge flow normally queues this, so resolve the action here.
            $game->theah->queueEvent(EventFactory::createActionResolvedEvent($sanjay->ControllerId));
            $game->gamestate->nextState("noTargets");
        }
    }

    /**
     * Opposing characters at Sanjay's location whose controller has fewer
     * cards in hand than Sanjay's controller and who can be issued the challenge.
     */
    private function getEligibleTargets(Theah $theah, Character $sanjay): array
    {
        $opposing = $theah->getOpposingCharactersAtLocation($sanjay->Location, $sanjay->ControllerId);
        return array_values(array_filter(
            $opposing,
            fn($character) => $this->opponentHasFewerCardsInHand($theah, $sanjay->ControllerId, $character->ControllerId)
                && $theah->challengeCanBeIssued($sanjay->Id, $character->Id, Game::STAT_INFLUENCE)
        ));
    }

    private function opponentHasFewerCardsInHand(Theah $theah, int $sanjayPlayerId, int $opponentPlayerId): bool
    {
        $sanjayHand = count($theah->game->getGameDeckObject()->getPlayerHand($sanjayPlayerId));
        $opponentHand = count($theah->game->getGameDeckObject()->getPlayerHand($opponentPlayerId));
        return $opponentHand < $sanjayHand;
    }
}
