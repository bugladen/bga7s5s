<?php

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

 namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasManeuvers;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasTechniques;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRiskAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01006;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05DabneyUS01;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Orel;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02044;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventApproachCharacterPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCityCardAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;

trait UtilitiesTrait
{
    /**
     * Record end-of-game table/player stats and transition to the framework gameEnd state.
     * WHY: Victory can end via StatesTrait nextState or EventTransition (e.g. Leader
     * destroyed in 2p). Centralizing here keeps end stats consistent for every exit.
     */
    public function goToEndOfGame(int $victoryType): void
    {
        $this->recordEndOfGameStats($victoryType);
        $this->gamestate->nextState('endOfGame');
    }

    /**
     * Record end-of-game stats when an EventTransition will end the game (cannot call goToEndOfGame).
     */
    public function recordEndOfGameStats(int $victoryType): void
    {
        // WHY: Dominance, economic, and fifth-day victories fire in Plunder, and
        // assassination can fire any time. Dusk end-of-day is the other writer, and
        // those endings never reach it. The helper no-ops when this day was already snapshotted.
        $this->recordCharactersAtEndOfDayStat();

        $this->bga->tableStats->set(Game::STAT_DAY_ENDED, (int) $this->getGameStateValue(Game::DAY));
        $this->bga->tableStats->set(Game::STAT_VICTORY_TYPE, $victoryType);

        $players = $this->loadPlayersBasicInfos();
        foreach ($players as $playerId => $player) {
            $this->bga->playerStats->set(Game::STAT_RENOWN_ENDED, (int) $this->getPlayerReknown($playerId), $playerId);
        }
    }

    /**
     * Store each player's controlled-in-play character count for the current day.
     * Dusk calls this before Brute discard events are queued. Game end calls it too,
     * so a day that ends in Plunder or by assassination still has a count.
     * A second call on the same day is ignored: end-of-day discards must not replace the Dusk snapshot.
     */
    public function recordCharactersAtEndOfDayStat(): void
    {
        $day = (int) $this->getGameStateValue(Game::DAY);
        if ((int) $this->globals->get(Game::CHARACTERS_END_OF_DAY_RECORDED, 0) === $day) {
            return;
        }

        $statName = match ($day) {
            1 => Game::STAT_CHARACTERS_DAY_1,
            2 => Game::STAT_CHARACTERS_DAY_2,
            3 => Game::STAT_CHARACTERS_DAY_3,
            4 => Game::STAT_CHARACTERS_DAY_4,
            5 => Game::STAT_CHARACTERS_DAY_5,
            default => null,
        };
        if ($statName === null) {
            return;
        }

        $players = $this->loadPlayersBasicInfos();
        foreach ($players as $playerId => $player) {
            $count = count($this->theah->getCharactersInPlayByPlayerId($playerId));
            $this->bga->playerStats->set($statName, $count, $playerId);
        }

        $this->globals->set(Game::CHARACTERS_END_OF_DAY_RECORDED, $day);
    }

    function dbGetAuxScore($player_id) 
    {
        return $this->bga->playerScoreAux->get($player_id);
        // return $this->getUniqueValueFromDB("SELECT player_score_aux FROM player WHERE player_id = $player_id");
    }

    function dbSetAuxScore($player_id, $score) 
    {
        $this->bga->playerScoreAux->set($player_id, $score);
        // $this->DbQuery("UPDATE player SET player_score_aux = $score WHERE player_id = $player_id");
    }

    public function getAttachmentsInHand(int $playerId)
    {
        $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        $attachments = [];
        foreach ($hand as $handCard) {
            $card = $this->getCardObjectFromDb($handCard['id']);
            if ($card instanceof Attachment) {
                $attachments[] = $card;
            }
        }
        return $attachments;
    }

    public function getManeuversInHand(int $playerId)
    {
        $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        $maneuvers = [];
        foreach ($hand as $handCard) {
            $card = $this->getCardObjectFromDb($handCard['id']);
            if ($card instanceof IHasManeuvers) {
                $maneuvers[] = $card;
            }
        }
        return $maneuvers;
    }

    /**
     * Safely unserialize data, attempting to fix corrupted protected property null bytes.
     * 
     * When serialized PHP data with protected properties is copied from logs/bug reports,
     * the null bytes (\0) around the asterisk get stripped, causing unserialize to fail.
     * This function detects and fixes that corruption pattern.
     */
    public function safeUnserialize(string $data): mixed
    {
        // First, try normal unserialize.
        // WHY: gameinfos.inc.php sets 'exception_on_warning' => true, which makes BGA's
        // error handler convert unserialize() warnings into ErrorExceptions, bypassing @.
        // We must catch the exception to allow the repair logic below to run.
        $originalErrorMsg = 'unknown error';
        try {
            $result = @unserialize($data);
            if ($result !== false) {
                return $result;
            }
            $originalError = error_get_last();
            $originalErrorMsg = $originalError ? $originalError['message'] : 'unknown error';
        } catch (\ErrorException $e) {
            $originalErrorMsg = $e->getMessage();
        }

        // Count fixes applied for debugging
        $fixCount = 0;

        // WHY: Protected-property repair MUST run before length repair. Corrupted dumps keep
        // the original length (including two null bytes) but show "*Prop" without \0*\0.
        // Length-first "fixes" that to strlen("*Prop"), which drops the +2 signal this pass needs.
        // Fix 1: Corrupted protected property names (missing \0*\0)
        // Pattern: s:XX:"*PropertyName"; where XX is 2 more than visible length
        $fixed = preg_replace_callback(
            '/s:(\d+):"\*([A-Za-z_][A-Za-z0-9_]*)";/',
            function ($matches) use (&$fixCount) {
                $declaredLength = (int)$matches[1];
                $propertyName = $matches[2];
                $visibleLength = 1 + strlen($propertyName); // asterisk + property name
                
                // If declared length is 2 more than visible, null bytes are missing
                if ($declaredLength === $visibleLength + 2) {
                    $fixCount++;
                    // Reinsert the null bytes: \0*\0PropertyName
                    return 's:' . $declaredLength . ':"' . "\0*\0" . $propertyName . '";';
                }
                
                // No fix needed, return original
                return $matches[0];
            },
            $data
        );

        // Check if preg_replace failed
        if ($fixed === null) {
            throw new \Exception("Failed to fix serialized data: regex error. PCRE error code: " . preg_last_error());
        }

        // Fix 2: Correct remaining string length declarations that don't match actual content
        $fixed = preg_replace_callback(
            '/s:(\d+):"([^"]*)";/',
            function ($matches) use (&$fixCount) {
                $declaredLength = (int)$matches[1];
                $actualContent = $matches[2];
                $actualLength = strlen($actualContent);
                
                if ($declaredLength !== $actualLength) {
                    $fixCount++;
                    return 's:' . $actualLength . ':"' . $actualContent . '";';
                }
                
                return $matches[0];
            },
            $fixed
        );

        // Check if preg_replace failed
        if ($fixed === null) {
            throw new \Exception("Failed to fix serialized data (pass 2): regex error. PCRE error code: " . preg_last_error());
        }

        $errorMsg = 'unknown error';
        try {
            $result = @unserialize($fixed);
            if ($result !== false) {
                return $result;
            }
            $error = error_get_last();
            $errorMsg = $error ? $error['message'] : 'unknown error';
        } catch (\ErrorException $e) {
            $errorMsg = $e->getMessage();
        }
        
        // Find potential protected properties for debugging
        preg_match_all('/s:(\d+):"\*([^"]+)"/', $data, $protectedProps);
        $propsFound = count($protectedProps[0]);
        
        // Also search for asterisk patterns that might be malformed
        preg_match_all('/\*[A-Za-z]/', $data, $asteriskPatterns);
        $asteriskCount = count($asteriskPatterns[0]);
        
        // Check for any length mismatches in string declarations
        $lengthIssues = [];
        preg_match_all('/s:(\d+):"([^"]*)"/', $data, $stringMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($stringMatches as $match) {
            $declaredLen = (int)$match[1][0];
            $actualLen = strlen($match[2][0]);
            if ($declaredLen !== $actualLen) {
                $offset = $match[0][1];
                $preview = substr($match[2][0], 0, 20);
                $lengthIssues[] = "offset {$offset}: declared {$declaredLen}, actual {$actualLen} ('{$preview}...')";
                if (count($lengthIssues) >= 3) break; // Limit to first 3
            }
        }
        $lengthInfo = count($lengthIssues) > 0 ? " Length mismatches: " . implode("; ", $lengthIssues) : " No length mismatches found";
        
        // Extract offset from error message and show surrounding data
        $contextInfo = "";
        if (preg_match('/offset (\d+)/', $originalErrorMsg, $offsetMatch)) {
            $offset = (int)$offsetMatch[1];
            $start = max(0, $offset - 30);
            $snippet = substr($data, $start, 80);
            // Convert non-printable chars to hex for visibility
            $hexSnippet = '';
            for ($i = 0; $i < strlen($snippet); $i++) {
                $char = $snippet[$i];
                $ord = ord($char);
                if ($ord < 32 || $ord > 126) {
                    $hexSnippet .= '\\x' . sprintf('%02x', $ord);
                } else {
                    $hexSnippet .= $char;
                }
            }
            $contextInfo = " Context at offset {$offset}: [{$hexSnippet}]";
        }
        
        throw new \Exception(
            "Failed to unserialize data. " .
            "Original error: " . $originalErrorMsg . ". " .
            "Protected props (regex): " . $propsFound . ". " .
            "Asterisk patterns: " . $asteriskCount . ". " .
            "Fixes applied: " . $fixCount . "." .
            $lengthInfo . "." .
            $contextInfo
        );
    }

    public function getCardObjectFromDb($cardId) : Card 
    {
        // WHY: Null/empty interpolates to `WHERE card_id = ` (MySQL 1064). Equip pay
        // args hit this when CHOSEN_CARD was cleared mid-window; callers must pass a
        // real id — fail loud instead of a syntax error that softlocks page load.
        if ($cardId === null || $cardId === '' || $cardId === false)
        {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $data = $this->getObjectFromDB("SELECT card_serialized FROM card WHERE card_id = $cardId");
        $card = $this->safeUnserialize($data['card_serialized']);
        return $card;
    }

    public function getCardIdByType($type) : ?int
    {
        $id = $this->getUniqueValueFromDB("SELECT card_id FROM card WHERE card_type = '$type'");
        return $id;
    }

    public function getDuelRows() : Array
    {
        $rounds = [];
        $duelId = $this->globals->get(Game::DUEL_ID);
        $sql = "
        SELECT 
            round as round,
            player_id as playerId,
            actor_id as actorId, 
            actor_serialized as actorSerialized,
            challenger_id as challengerId,
            starting_challenger_threat as startingChallengerThreat,
            defender_id as defenderId,
            starting_defender_threat as startingDefenderThreat,
            technique_riposte as techniqueRiposte,
            technique_parry as techniqueParry,
            technique_thrust as techniqueThrust,
            maneuver_riposte as maneuverRiposte,
            maneuver_parry as maneuverParry,
            maneuver_thrust as maneuverThrust,
            combat_riposte as combatRiposte,
            combat_parry as combatParry,
            combat_thrust as combatThrust,
            gambled,
            ending_challenger_threat as endingChallengerThreat,
            ending_defender_threat as endingDefenderThreat,
            challenger_threat_is_lethal as challengerThreatIsLethal,
            defender_threat_is_lethal as defenderThreatIsLethal,
            wounds_taken as wounds
            FROM duel_round
            WHERE duel_id = $duelId";
        $rounds_result = $this->getCollectionFromDb($sql);

        foreach ($rounds_result as $round)
        {
            $row = [];
            $row['round'] = $round['round'];
            $row['playerId'] = $round['playerId'];
            $row['challengerId'] = $round['challengerId'];
            $row['defenderId'] = $round['defenderId'];
            $row['actorId'] = $round['actorId'];

            $actor = $this->safeUnserialize($round['actorSerialized']);
            $row['actor'] = $actor->getPropertyArray($this);

            //Some attachements have been destroyed from play so we need to buffer them
            //so they can be displayed
            $attachments = [];
            foreach ($actor->Attachments as $attachmentId)
            {
                $attachment = $this->theah->getCardById($attachmentId);
                if ($attachment)
                {
                    $attachments[] = $attachment->getPropertyArray($this);
                }
            }
            $row['attachments'] = $attachments;

            $challenger = $this->theah->getCardById($round['challengerId']);
            if ( ! $challenger)
                $challenger = $this->getCardObjectFromDb($round['challengerId']);

            $row['challengerName'] = $challenger->Name;
            $row['startingChallengerThreat'] = $round['startingChallengerThreat'];

            $defender = $this->theah->getCardById($round['defenderId']);
            if ( ! $defender)
                $defender = $this->getCardObjectFromDb($round['defenderId']);
            
            $row['defenderName'] = $defender->Name;
            $row['startingDefenderThreat'] = $round['startingDefenderThreat'];

            // WHY: Select both *_id and *_name so Dueling Line UI can separate passive
            // combat-card notes (sourceId starting with "note_") from real Maneuvers/Techniques,
            // while keeping maneuverNames/techniqueNames intact for the Classic Table.
            $combatNotes = [];

            $sql = "SELECT technique_id, technique_name FROM duel_round_technique where duel_id = $duelId AND round = {$round['round']}";
            $techniqueRows = $this->getObjectListFromDB($sql);

            if (count($techniqueRows) == 0)
            {
                $row['techniqueName'] = null;
                $row['realTechniqueNames'] = null;
            }
            else
            {
                $techniques = [];
                $realTechniques = [];
                foreach ($techniqueRows as $techniqueRow)
                {
                    $techniques[] = $techniqueRow['technique_name'];
                    if (str_starts_with((string)$techniqueRow['technique_id'], 'note_'))
                    {
                        $combatNotes[] = $techniqueRow['technique_name'];
                    }
                    else
                    {
                        $realTechniques[] = $techniqueRow['technique_name'];
                    }
                }
                $row['techniqueNames'] = $techniques;
                $row['realTechniqueNames'] = count($realTechniques) > 0 ? $realTechniques : null;
            }

            $row['techniqueRiposte'] = $round['techniqueRiposte'];
            $row['techniqueParry'] = $round['techniqueParry'];
            $row['techniqueThrust'] = $round['techniqueThrust'];

            $sql = "SELECT maneuver_id, maneuver_name FROM duel_round_maneuver where duel_id = $duelId AND round = {$round['round']}";
            $maneuverRows = $this->getObjectListFromDB($sql);

            if (count($maneuverRows) == 0)
            {
                $row['maneuverNames'] = null;
                $row['realManeuverNames'] = null;
            }
            else
            {
                $maneuvers = [];
                $realManeuvers = [];
                foreach ($maneuverRows as $maneuverRow)
                {
                    $maneuvers[] = $maneuverRow['maneuver_name'];
                    if (str_starts_with((string)$maneuverRow['maneuver_id'], 'note_'))
                    {
                        $combatNotes[] = $maneuverRow['maneuver_name'];
                    }
                    else
                    {
                        $realManeuvers[] = $maneuverRow['maneuver_name'];
                    }
                }
                $row['maneuverNames'] = $maneuvers;
                $row['realManeuverNames'] = count($realManeuvers) > 0 ? $realManeuvers : null;
            }

            $row['combatNotes'] = count($combatNotes) > 0 ? $combatNotes : null;

            $row['maneuverRiposte'] = $round['maneuverRiposte'];
            $row['maneuverParry'] = $round['maneuverParry'];
            $row['maneuverThrust'] = $round['maneuverThrust'];

            $sql = "SELECT combat_card_id FROM duel_round_combat_card where duel_id = $duelId AND round = {$round['round']}";
            $combatCardIds = $this->getCollectionFromDB($sql);

            if (count($combatCardIds) == 0)
                $row['combatCards'] = null;
            else 
            {
                $combatCards = [];
                foreach ($combatCardIds as $combatCardId)
                {
                    $combatCard = $this->getCardObjectFromDb($combatCardId['combat_card_id']);
                    $combatCards[] = $combatCard->getPropertyArray($this);
                }
                $row['combatCards'] = $combatCards;
            }
            $row['combatRiposte'] = $round['combatRiposte'];
            $row['combatParry'] = $round['combatParry'];
            $row['combatThrust'] = $round['combatThrust'];

            $row['gambled'] = $round['gambled'];

            $row['endingChallengerThreat'] = $round['endingChallengerThreat'];
            $row['endingDefenderThreat'] = $round['endingDefenderThreat'];
            $row['challengerThreatIsLethal'] = $round['challengerThreatIsLethal'];
            $row['defenderThreatIsLethal'] = $round['defenderThreatIsLethal'];
            $row['wounds'] = $round['wounds'];

            $rounds[] = $row;
        }

        return $rounds;
    }

    public function getPlayerChosenScheme($playerId)
    {
        $sql = "SELECT selected_scheme_id FROM player WHERE player_id = $playerId";
        $selectedSchemeId = $this->getUniqueValueFromDB($sql);
        return $this->getCardObjectFromDb($selectedSchemeId);
    }

    function getPlayerReknown($player_id) {
        return $this->getUniqueValueFromDB("SELECT player_score FROM player WHERE player_id='$player_id'");
    }

    //Find the player with lowest count of characters in play.  Ties are ignored.
    function getPlayerControllingFewestCharacters()
    {
        $players = $this->loadPlayersBasicInfos();

        //Build the city so we can get the character count for each player.
        $this->theah->buildCity();

        $lowestCount = 999;
        $lowestPlayerId = null;
        foreach ($players as $playerId => $player) {
            $count = $this->theah->getCharacterCountByPlayerId($playerId, $includeBrutes = true);
            if ($count == $lowestCount) {
                $lowestPlayerId = null;
            }
            else if ($count < $lowestCount) {
                $lowestCount = $count;
                $lowestPlayerId = $playerId;
            }
        }

        return [$lowestPlayerId, $lowestCount];
    }

    // WHY: BGA `$globals` keys are opaque JSON map names — not SQL literals. Do not
    // addslashes() the location into the key. Apostrophe locations (Ole's Inn,
    // Governor's Garden) were stored/looked up under `Ole\'s …`; get missed, returned
    // null, and Theah::buildCityLocation assigned null to typed int $Renown → TypeError
    // on getAllDatas. Sibling getters already coalesced (Controller/CanBeClaimed);
    // Renown did not. Read plain key first, fall back to legacy slashed key; write
    // plain and delete the legacy key so in-flight tables converge.
    function getRenownForLocation($location): int {
        return (int) $this->readLocationGlobal(
            $this->getRenownLocationName($location),
            $this->getRenownLocationName(addslashes($location)),
            0
        );
    }

    function setReknownForLocation($location, $reknown) {
        $this->writeLocationGlobal(
            $this->getRenownLocationName($location),
            $this->getRenownLocationName(addslashes($location)),
            $reknown
        );
    }

    function getRenownLocationName($location) {
        return "Reknown_" . $location;
    }

    function getControllerForLocation($location) {
        return $this->readLocationGlobal(
            $this->getControllerLocationName($location),
            $this->getControllerLocationName(addslashes($location)),
            0
        ) ?? 0;
    }

    function setControllerForLocation($location, $playerId) {
        $this->writeLocationGlobal(
            $this->getControllerLocationName($location),
            $this->getControllerLocationName(addslashes($location)),
            $playerId
        );
    }

    function getControllerLocationName($location) {
        return "Control_" . $location;
    }

    function getCanBeClaimedForLocation(string $location): bool {
        return (bool) $this->readLocationGlobal(
            $this->getCanBeClaimedLocationName($location),
            $this->getCanBeClaimedLocationName(addslashes($location)),
            true
        );
    }

    function setCanBeClaimedForLocation(string $location, bool $canBeClaimed): void {
        $this->writeLocationGlobal(
            $this->getCanBeClaimedLocationName($location),
            $this->getCanBeClaimedLocationName(addslashes($location)),
            $canBeClaimed
        );
    }

    function getCanBeClaimedLocationName(string $location): string {
        return "CanBeClaimed_" . $location;
    }

    function getCanBecomeUncontrolledForLocation(string $location): bool {
        return (bool) $this->readLocationGlobal(
            $this->getCanBecomeUncontrolledLocationName($location),
            $this->getCanBecomeUncontrolledLocationName(addslashes($location)),
            true
        );
    }

    function setCanBecomeUncontrolledForLocation(string $location, bool $canBecomeUncontrolled): void {
        $this->writeLocationGlobal(
            $this->getCanBecomeUncontrolledLocationName($location),
            $this->getCanBecomeUncontrolledLocationName(addslashes($location)),
            $canBecomeUncontrolled
        );
    }

    function getCanBecomeUncontrolledLocationName(string $location): string {
        return "CanBecomeUncontrolled_" . $location;
    }

    private function readLocationGlobal(string $plainKey, string $legacyKey, mixed $default): mixed
    {
        if ($this->globals->has($plainKey)) {
            return $this->globals->get($plainKey);
        }
        if ($legacyKey !== $plainKey && $this->globals->has($legacyKey)) {
            return $this->globals->get($legacyKey);
        }
        return $default;
    }

    private function writeLocationGlobal(string $plainKey, string $legacyKey, mixed $value): void
    {
        $this->globals->set($plainKey, $value);
        if ($legacyKey !== $plainKey && $this->globals->has($legacyKey)) {
            $this->globals->delete($legacyKey);
        }
    }

    function incrementPlayerReknown($player_id, $inc) {
        $count = $this->getPlayerReknown($player_id);
        if ($inc != 0) {
            $count += $inc;
            $this->setPlayerReknown($player_id, $count);
        }
        return $count;
    }

    public function getCardClassName(string $cardClass): string
    {
        //Pull the first two characters of the card id to get the set
        $set = substr($cardClass, 0, 2);

        $set = match ($set) {
            '01' => "_7s5s",
            '02' => "tac",
            '03' => "faf",
            '04' => "bas",
            '05' => "cad",
            default => "_7s5s",
        };

        return "\Bga\Games\SeventhSeaCityOfFiveSails\cards\\$set\_$cardClass";
    }

    public function instantiateCard(string $cardClass, ?int $id = null) : Card 
    {
        $className = $this->getCardClassName($cardClass);
        $card = new $className();
        if ($id) 
        {
            $card->setId($id);
        }

        return $card;
    }

    public function handContainsCard(int $playerId)
    {
        $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        foreach ($hand as $handCard) {
            $card = $this->getCardObjectFromDb($handCard['id']);
            if ($card instanceof Attachment) {
                return true;
            }
        }
        return false;
    }

    public function handWealthCount(int $playerId)
    {
        $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        $wealth = 0;
        foreach ($hand as $handCard) {
            $card = $this->getCardObjectFromDb($handCard['id']);
            //Does card have the wealth trait?  Count as 2 if it does.
            if ($card->hasTrait("Wealth"))
                $wealth += 2;
            else
                $wealth += 1;
        }

        return $wealth;
    }

    public function handHasAttachments(int $playerId)
    {
        $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        foreach ($hand as $handCard) {
            $card = $this->getCardObjectFromDb($handCard['id']);
            if ($card instanceof Attachment) {
                return true;
            }
        }
        return false;
    }

    public function characterHasAttachmentOfType(Character $character, $type, bool $newAttachmentIsOffHand = false)
    {
        $count = 0;
        $offHandCount = 0;
        foreach ($character->Attachments as $attachmentId) 
        {
            $attachment = $this->theah->getAttachmentById($attachmentId);
            if ($attachment && $attachment->hasTrait($type) && !$attachment->OffHand)
            {
                $count++;
            }

            if ($attachment && $attachment->OffHand)
                $offHandCount++;
        }
        
        if ($newAttachmentIsOffHand) 
        {
            return $offHandCount > 0;
        }
        else
        {
            return $count > 0;
        }
    }

    function setNewPlayerOrder(int $firstPlayerId)
    {
        $playerNumber = 1;
        $turnOrders = [];
        $this->DbQuery("UPDATE player SET turn_order = $playerNumber WHERE player_id = $firstPlayerId");
        $turnOrders[$firstPlayerId] = $playerNumber;
        $nextPlayerId = $this->getPlayerAfter($firstPlayerId);
        while ($firstPlayerId != $nextPlayerId) {
            $playerNumber++;
            $this->DbQuery("UPDATE player SET turn_order = $playerNumber WHERE player_id = $nextPlayerId");
            $turnOrders[$nextPlayerId] = $playerNumber;
            $nextPlayerId = $this->getPlayerAfter($nextPlayerId);
        }
        return $turnOrders;
    }

    function setPlayerReknown($playerId, $reknown) 
    {
        $this->bga->playerScore->set($playerId, $reknown);
        // $this->DbQuery("UPDATE player SET player_score='$reknown' WHERE player_id=$playerId");
    }

    function isInReactionState(int $state) : bool
    {
        $array = [
            States::HIGH_DRAMA_PLAYER_TURN_REACTIONS,
        ];
        return in_array($state, $array);
    }

    function pressureLocation(int $attemptingPlayerId, ?Character $performer, string $location, string $pressureType): Array
    {
        //Get an array of players to keep track of their influence at the location 
        $playerInfluences = $this->getCollectionFromDB("SELECT player_id FROM player ORDER by turn_order");
        foreach ($playerInfluences as $playerId => $player) {
            $player["influence"] = 0;
            $playerInfluences[$playerId] = $player;
        }

        $pressureStats = $this->theah->getPressureStats($performer, $location, $pressureType);

        //Get the total influence of the characters at the location
        $charactersAtLocation = $this->theah->getCharactersAtLocation($location);

        //If Claude reaction has been activated, and claim is at Claude's location,
        //then we only want to count the performer and en garde characters
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::CLAUDE_PRESSURE_TYPE))
        {
            $claude = $this->theah->getCardById($this->globals->get(Game::CLAUD_ID));
            if ($claude->Location == $location)
            {
                $charactersAtLocation = array_filter($charactersAtLocation, fn($character) => $character->Id == $performer?->Id || ! $character->Engaged);
            }
        }

        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::REPUTATION_MERITEE_PRESSURE_TYPE))
        {
            $charactersAtLocation = array_filter($charactersAtLocation, fn($character) => ! $character->hasTrait("Mercenary"));
        }

        // WHY: Measure of a Man — characters without Attire do not contribute (Claude / Meritee filter slot).
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::MEASURE_OF_A_MAN_PRESSURE_TYPE))
        {
            $charactersAtLocation = array_filter(
                $charactersAtLocation,
                function ($character) {
                    foreach ($character->Attachments as $attachmentId)
                    {
                        $attachment = $this->theah->getAttachmentById($attachmentId);
                        if ($attachment !== null && $attachment->hasTrait("Attire"))
                        {
                            return true;
                        }
                    }
                    return false;
                }
            );
        }

        foreach ($pressureStats as $pressureStat) 
        {
            foreach ($charactersAtLocation as $character) 
            {
                if (!$character->isControlled()) continue;
                $playerId = $character->ControllerId;

                if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::PULL_THE_STRAND_PRESSURE_TYPE))
                {
                    if ($character->Id == $this->globals->get(Game::CHOSEN_TARGET))
                    {
                        $playerId = $performer->ControllerId;
                    }
                }

                switch ($pressureStat) 
                {
                    case Game::STAT_COMBAT:
                        $playerInfluences[$playerId]['influence'] += $character->getCombatPressureValue($this->theah, $location);
                        break;
                    case Game::STAT_FINESSE:
                        $playerInfluences[$playerId]['influence'] += $character->getFinessePressureValue($this->theah, $location);
                        break;
                    case Game::STAT_INFLUENCE:
                        $playerInfluences[$playerId]['influence'] += $character->getInfluencePressureValue($this->theah, $location);
                        break;
                    case Game::STAT_RESOLVE:
                        $playerInfluences[$playerId]['influence'] += $character->getResolvePressureValue($this->theah, $location);
                        break;
                }
            }

            //If Constanzo is in play, he gets 1 influence for each pressure type
            if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::CONSTANZO_PRESSURE_TYPE))
            {
                $constanzo = $this->theah->getCardById($this->globals->get(Game::CONSTANZO_ID));
                $playerInfluences[$constanzo->ControllerId]['influence'] += 1;
            }

            //If Pack Tactics is in play, add the Influence pressure bonus
            if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::PACK_TACTICS_PRESSURE_TYPE) && $pressureStat == Game::STAT_INFLUENCE)
            {
                $playerInfluences[$attemptingPlayerId]['influence'] += $this->globals->get(Game::PRESSURE_BONUS, 0);
            }

            if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::SOLOMONIA_PRESSURE_TYPE) && $pressureStat == Game::STAT_INFLUENCE)
            {
                $solomonia = $this->theah->getCardById($this->globals->get(Game::SOLOMONIA_ID));
                $playerInfluences[$solomonia->ControllerId]['influence'] += 1;
            }

        }

        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::CASTILLIAN_CAPER_PRESSURE_TYPE))
        {
            // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies
            // itself. Caper queues pressureLocation with TRANSITION_SOURCE_ID = scheme card
            // (same owner Action_02035 passes to hasTrait for performer eligibility).
            $queryCard = null;
            $sourceId = (int) $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
            if ($sourceId > 0)
            {
                $queryCard = $this->theah->getCardById($sourceId);
            }

            $scoundrelBonus = 0;
            foreach ($charactersAtLocation as $character) {
                if (! $character->isControlled()) {
                    continue;
                }
                if ($character->ControllerId != $attemptingPlayerId) {
                    continue;
                }
                if ($character->hasTrait("Scoundrel", $queryCard)) {
                    $scoundrelBonus++;
                }
            }
            $playerInfluences[$attemptingPlayerId]['influence'] += $scoundrelBonus;
        }

        //If Trial of Faith is in play, each player gets +1 to their influence total for each wound on each character at the location
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::TRIAL_OF_FAITH_PRESSURE_TYPE))
        {
            foreach ($charactersAtLocation as $character)
            {
                $playerInfluences[$character->ControllerId]['influence'] += $character->Wounds;
            }
        }

        //If Loyal Reaction was used, add +1 to that player's total for the pressure
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::LOYAL_PRESSURE_TYPE))
        {
            $loyalPlayerId = $this->globals->get(Game::LOYAL_PLAYER_ID, 0);
            if ($loyalPlayerId && isset($playerInfluences[$loyalPlayerId]))
            {
                $playerInfluences[$loyalPlayerId]['influence'] += 1;
            }
        }

        //If Meeting of the Minds Reaction was used, add +1 per Academic at the location
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::MEETING_OF_THE_MINDS_PRESSURE_TYPE))
        {
            $meetingPlayerId = $this->globals->get(Game::MEETING_OF_THE_MINDS_PLAYER_ID, 0);
            if ($meetingPlayerId && isset($playerInfluences[$meetingPlayerId]))
            {
                // WHY: Count from a fresh location query — Claude / Reputation Meritée filter $charactersAtLocation for who contributes stats, but the printed bonus is for Academics *there*.
                $academicBonus = 0;
                foreach ($this->theah->getCharactersAtLocation($location) as $character)
                {
                    if ($character->ControllerId == $meetingPlayerId && $character->hasTrait("Academic"))
                    {
                        $academicBonus++;
                    }
                }
                $playerInfluences[$meetingPlayerId]['influence'] += $academicBonus;
            }
        }

        //If Vantage Point Reaction was used, subtract 1 per application from each chosen opponent's total
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::VANTAGE_POINT_PRESSURE_TYPE))
        {
            $penalties = $this->globals->get(Game::VANTAGE_POINT_PENALTIES, []);
            if (is_array($penalties) && count($penalties) > 0)
            {
                foreach ($penalties as $vantagePlayerId => $penaltyCount)
                {
                    if (isset($playerInfluences[$vantagePlayerId]))
                    {
                        $playerInfluences[$vantagePlayerId]['influence'] -= (int) $penaltyCount;
                    }
                }
            }
            else
            {
                $vantagePointPlayerId = $this->globals->get(Game::VANTAGE_POINT_PLAYER_ID, 0);
                if ($vantagePointPlayerId && isset($playerInfluences[$vantagePointPlayerId]))
                {
                    $playerInfluences[$vantagePointPlayerId]['influence'] -= 1;
                }
            }
        }

        // WHY: Valeri Covert — +2 to any pressure type at Valeri's uncontrolled location.
        // Outside the per-stat loop (Loyal shape). Do not reuse PRESSURE_BONUS.
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::VALERI_PRESSURE_TYPE))
        {
            $dabney = $this->theah->getCardById($this->globals->get(Game::VALERI_ID));
            if ($dabney !== null && isset($playerInfluences[$dabney->ControllerId]))
            {
                $playerInfluences[$dabney->ControllerId]['influence'] += 2;
            }
        }

        // WHY: Orel — +1 to any pressure type at Orel's location (not Covert).
        // Outside the per-stat loop (Loyal / Valeri shape). Separate from win-ties bit.
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::OREL_PRESSURE_TYPE))
        {
            $orel = $this->theah->getCardById($this->globals->get(Game::OREL_ID));
            if ($orel !== null && isset($playerInfluences[$orel->ControllerId]))
            {
                $playerInfluences[$orel->ControllerId]['influence'] += 1;
            }
        }

        // WHY: Wardog Covert Reaction — +1 per application to chosen player's total (Loyal shape; any pressure type).
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::WARDOG_PRESSURE_TYPE))
        {
            $bonuses = $this->globals->get(Game::WARDOG_BONUSES, []);
            if (is_array($bonuses) && count($bonuses) > 0)
            {
                foreach ($bonuses as $wardogPlayerId => $bonusCount)
                {
                    if (isset($playerInfluences[$wardogPlayerId]))
                    {
                        $playerInfluences[$wardogPlayerId]['influence'] += (int) $bonusCount;
                    }
                }
            }
            else
            {
                $wardogPlayerId = $this->globals->get(Game::WARDOG_PLAYER_ID, 0);
                if ($wardogPlayerId && isset($playerInfluences[$wardogPlayerId]))
                {
                    $playerInfluences[$wardogPlayerId]['influence'] += 1;
                }
            }
        }

        // WHY: Steward Reaction — +1 at his location (Loyal / Wardog shape; any pressure type).
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::STEWARD_PRESSURE_TYPE))
        {
            $stewardPlayerId = $this->globals->get(Game::STEWARD_PLAYER_ID, 0);
            if ($stewardPlayerId && isset($playerInfluences[$stewardPlayerId]))
            {
                $playerInfluences[$stewardPlayerId]['influence'] += 1;
            }
        }

        //Get the player with the most influence
        $maxInfluence = 0;
        $maxPlayerId = 0;
        $totals = "";
        foreach ($playerInfluences as $playerId => $player) 
        {
            $totals .= "{$this->getPlayerNameById($playerId)}:({$player['influence']}) ";
            if ($player['influence'] > $maxInfluence) {
                $maxInfluence = $player['influence'];
                $maxPlayerId = $playerId;
            }
        }

        //Find the difference between the max influence and the next highest influence of the other players
        if (count($playerInfluences) == 1)
        {
            $difference = $maxInfluence;
        }
        else
        {
            $nextHighestInfluence = 0;
            foreach ($playerInfluences as $playerId => $player)
            {
                if ($playerId == $maxPlayerId) continue;
                if ($player['influence'] > $nextHighestInfluence)
                {
                    $nextHighestInfluence = $player['influence'];
                }
            }
            $difference = $maxInfluence - $nextHighestInfluence;
        }

        //Check for ties
        $ties = array_filter($playerInfluences, fn($player) => $player['influence'] == $maxInfluence);
        if (count($ties) > 1)
            $difference = 0;

        // WHY: Overcoat Covert — Influence pressures at her uncontrolled location cannot succeed.
        // Flag is only set when STAT_INFLUENCE is among pressureTypes (her Resolve Action is fine).
        // Still compute totals/difference so the log shows what would have happened.
        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::OVERCOAT_PRESSURE_TYPE))
        {
            return [false, $totals, $difference, $pressureStats];
        }

        if ($this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::TABARD_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::REPUTATION_MERITEE_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::CONTEMPT_AND_HATRED_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::KASPARS_OCCUPATION_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::USSURAN_INTRIGUE_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::SOLINE_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::OREL_WIN_TIES_PRESSURE_TYPE)
            || $this->isGlobalFlagSet(Game::PRESSURE_TYPE, Game::MOLOTOV_WIN_TIES_PRESSURE_TYPE)
        )
        {
            //Ties win
            if ($attemptingPlayerId == $maxPlayerId || array_key_exists($attemptingPlayerId, $ties))
                return [true, $totals, $difference, $pressureStats];

            return [false, $totals, $difference, $pressureStats];
        }
        else
        {
            //Ties do not win
            if (count($ties) > 1 || $attemptingPlayerId != $maxPlayerId) 
                return [false, $totals, $difference, $pressureStats];

            return [true, $totals, $difference, $pressureStats];
        }
    }

    function revealFirstCardTypeFromCityDeck(int $playerId, string $type, int $sourceId = 0, bool $isEffect = false, bool $discardInsteadOfSink = false): ?Card
    {
        $count = $this->cards->countCardInLocation(Game::LOCATION_CITY_DECK);
        $cards = $this->getCardsOnTopOfCityDeck($count);
        $revealed = [];
        $names = [];
        $found = false;
        $cardFound = null;
        foreach ($cards as $cardInfo)
        {
            $card = $this->getCardObjectFromDb($cardInfo['id']);
            if ($type == "Attachment")
            {
                if ($card instanceof Attachment)
                {
                    $revealed[] = $cardInfo['id'];
                    $found = true;
                    $cardFound = $card;
                    $names[] = $card->getInjectCode();
                    break;
                }
            }
            else
            {
                if ($card->hasTrait($type))
                {
                    $revealed[] = $cardInfo['id'];
                    $found = true;
                    $cardFound = $card;
                    $names[] = $card->getInjectCode();
                    break;
                }
            }

            $revealed[] = $cardInfo['id'];
            $names[] = $card->getInjectCode();
            unset($card);                
        }

        // Per rules team, if no mercenary is found, shuffle the discard pile into the deck and try again.
        if ( ! $found)
        {
            $this->shuffleCityDiscardIntoCityDeck();

            //Stick cards already revealed in the top of the deck
            $revealed = array_reverse($revealed);
            foreach ($revealed as $cardId)
            {
                $this->cards->insertCardOnExtremePosition($cardId, Game::LOCATION_CITY_DECK, true);
            }

            $revealed = [];
            $names = [];
            $count = $this->cards->countCardInLocation(Game::LOCATION_CITY_DECK);
            $cards = $this->getCardsOnTopOfCityDeck($count);
            foreach ($cards as $cardInfo)
            {
                $card = $this->getCardObjectFromDb($cardInfo['id']);
                if ($type == "Attachment")
                {
                    if ($card instanceof Attachment)
                    {
                        $revealed[] = $cardInfo['id'];
                        $found = true;
                        $cardFound = $card;
                        $names[] = $card->getInjectCode();
                        break;
                    }
                }
                else
                {
                    if ($card->hasTrait($type))
                    {
                        $revealed[] = $cardInfo['id'];
                        $found = true;
                        $cardFound = $card;
                        $names[] = $card->getInjectCode();
                        break;
                    }
                }

                $revealed[] = $cardInfo['id'];
                $names[] = $card->getInjectCode();
                unset($card);
            }
        }

        $names = implode(", ", $names);
        $this->notifyAllPlayers("message", clienttranslate('A total of ${count} City Cards were revealed: ${names}'), [
            'count' => count($revealed),
            'names' => $names,
        ]);

        $this->globals->set(Game::REVEALED_CARDS, json_encode($revealed));

        //Take the found card out of the revealed cards
        $revealed = array_filter($revealed, fn($cardId) => $cardId != $cardFound->Id);

        if ($discardInsteadOfSink)
        {
            //Send the revealed cards to the discard pile
            foreach ($revealed as $cardId)
            {
                $event = EventFactory::createCardAddedToCityDiscardPileEvent($playerId, $cardId, Game::LOCATION_CITY_DECK, $sourceId, $isEffect);
                $this->theah->queueEvent($event);
            }
        }
        else
        {
            //Place the remaining cards at the bottom of the deck in a random order
            shuffle($revealed);
            foreach ($revealed as $cardId)
            {
                $this->cards->insertCardOnExtremePosition($cardId, Game::LOCATION_CITY_DECK, false);
            }
        }

        return $cardFound;
    }

    public function setGlobalFlag(string $variable, int $flag)
    {
        $global = $this->globals->get($variable);
        $this->globals->set($variable, $global | $flag);
    }

    public function isGlobalFlagSet(string $variable, int $flag)
    {
        $global = $this->globals->get($variable);
        
        //Return true if the flag is set
        return ($global & $flag) == $flag;
    }

    public function createRiskAttachment(Game $game, string $className, int $originalCardId, string $location, int $ownerId, int $controllerId, int $targetId, string $abilityId = "")
    {
        //Place original card in special hiding location
        $owner = $game->theah->getCardById($originalCardId);
        $game->moveCard($owner->Id, Game::LOCATION_PERMANENTLY_HIDDEN, 0, $owner);

        $moveEvent = EventFactory::createCardRemovedFromPlayerDiscardPileEvent($owner->ControllerId, $owner->Id);
        $game->theah->queueEvent($moveEvent);

        $card = $game->createCardInLocation($className, $location, $ownerId, $controllerId);
        $game->theah->addCardToWorld($card);

        if ($card instanceof IRiskAttachment)
        {
            $card->setOriginalCardId($owner->Id);
        }
        $game->updateCardObjectInDb($card);

        // getRequiredAttachTargetId() not required for Risk Attachments
        $event = EventFactory::createAttachmentEquippedEvent($controllerId, $targetId, $card->Id, 0, 0, $asAction = false, '', false, $originalCardId, $abilityId);
        $game->theah->queueEvent($event);
    }

    public function hasEquipRestrictions(Character $character, Attachment $attachment) : array
    {
        // WHY: Host-side "cannot equip attachments" (Orel / Volk) — catch paths that check
        // hasEquipRestrictions without also calling canAttachTo. Wording matches
        // FrameworkActionsTrait / Character::eventCheckCore.
        if (! $character->canReceiveAttachments())
        {
            return [true, sprintf($this->translate("%s cannot equip attachments."), $character->Name)];
        }

        // WHY: Weapon/Armor/Attire/OffHand duplicates are no longer blocked here —
        // Reaction_AttachmentTypeLimit lets the player choose which to discard after equip.
        // OffHands still do not count against Weapon/Armor/Attire limits (handled in that reaction).
        return [false, ""];
    }

    public function characterIsInDiscardOrLocker(Character $character) : bool
    {
        return strpos($character->Location, "Discard-") !== false || strpos($character->Location, "Locker-") !== false;
    }

    /**
     * Last Known Information for a duel participant that is no longer in play.
     *
     * WHY prefer most-recent actor_serialized for this id (not "previous round's actor"):
     * the prior round's actor is often the *survivor*, and a post-destroy leftover wound
     * on a recreated corpse can also overwrite that row with printed Modified* (no
     * attachments). ChallengeIssued snapshot is the pre-duel fallback (Stiletto etc.).
     */
    public function getLastKnownDuelCharacter(int $characterId): ?Character
    {
        $duelId = $this->globals->get(Game::DUEL_ID, null);
        if ($duelId !== null && $duelId !== '')
        {
            $sql = "SELECT actor_serialized FROM duel_round WHERE duel_id = {$duelId} AND actor_id = {$characterId} ORDER BY round DESC LIMIT 1";
            $result = $this->getObjectFromDB($sql);
            if ($result !== null && ! empty($result['actor_serialized']))
            {
                $character = $this->safeUnserialize($result['actor_serialized']);
                if ($character instanceof Character && $character->Id == $characterId)
                {
                    return $character;
                }
            }
        }

        return $this->getChallengeLastKnownCharacter($characterId);
    }

    /**
     * WHY: Lethal ChallengeIssued reactions (e.g. Stiletto) destroy a participant before
     * GenerateThreat / refuse RH / round-1 getDuelRoundOpponent. Snapshot was taken at
     * EventChallengeIssued while both were still in play.
     */
    public function getChallengeLastKnownCharacter(int $characterId): ?Character
    {
        foreach ([Game::CHALLENGE_LAST_KNOWN_CHALLENGER, Game::CHALLENGE_LAST_KNOWN_DEFENDER] as $key)
        {
            $serialized = $this->globals->get($key, null);
            if ($serialized === null || $serialized === '')
            {
                continue;
            }
            $character = $this->safeUnserialize($serialized);
            if ($character instanceof Character && $character->Id == $characterId)
            {
                return $character;
            }
        }
        return null;
    }

    public function clearChallengeLastKnownParticipants(): void
    {
        $this->globals->delete(Game::CHALLENGE_LAST_KNOWN_CHALLENGER);
        $this->globals->delete(Game::CHALLENGE_LAST_KNOWN_DEFENDER);
    }

    /**
     * Strip Challenger/Defender conditions and client chips for a challenge that is
     * ending or whose participant was destroyed during the challenge step.
     *
     * WHY: Stiletto (and similar) can destroy the challenger while !IN_DUEL. Destroy
     * recreates the corpse without conditions and removes its DOM, but the survivor
     * (e.g. Mourad after intervene) keeps DUEL_DEFENDER + challenge-stat chips.
     * EventDuelEnd / challengeCancelled are not always on that path (fizzle skips
     * duelEnd; destroy does not cancel the challenge). Clear both ids here.
     * Does not set CHALLENGE_CANCELLED — short-duel ruling for dead challenger stays.
     */
    public function clearChallengeParticipantMarkers(?int $challengerId, ?int $defenderId): void
    {
        if ($challengerId)
        {
            $challenger = $this->theah->getCardById($challengerId);
            if ($challenger !== null)
            {
                $challenger->removeCondition(Game::DUEL_CHALLENGER);
                $this->updateCardObjectInDb($challenger);
            }
        }

        if ($defenderId)
        {
            $defender = $this->theah->getCardById($defenderId);
            if ($defender !== null)
            {
                $defender->removeCondition(Game::DUEL_DEFENDER);
                $this->updateCardObjectInDb($defender);
            }
        }

        $this->notifyAllPlayers("challengeMarkersCleared", '', [
            "challengerId" => $challengerId ?? 0,
            "defenderId" => $defenderId ?? 0,
        ]);
    }

    /**
     * Re-open once-per-duel Techniques on a character and their equipped attachments.
     *
     * WHY: Challenge Techniques set Used at ActivateTechnique. EventDuelEnd is the
     * normal clear, but fizzle / cancel skip it, and an attachment can miss the
     * EventDuelEnd walk if it was only reachable via DB fallback when Used was set.
     * Call this from duel/challenge exit paths so Sabre +1 Thrust (and siblings) are
     * available again on the next challenge the same Day.
     */
    public function clearResetOnDuelEndTechniquesForCharacter(?int $characterId): void
    {
        if (! $characterId)
        {
            return;
        }

        $this->theah->buildCity();

        $character = $this->theah->getCharacterById($characterId);
        if ($character === null)
        {
            $fromDb = $this->getCardObjectFromDb($characterId);
            $character = $fromDb instanceof Character ? $fromDb : null;
            if ($character !== null)
            {
                $this->theah->addCardToWorld($character);
            }
        }

        if ($character === null)
        {
            return;
        }

        $this->clearResetOnDuelEndTechniquesOnCard($character);

        foreach ($character->Attachments as $attachmentId)
        {
            $attachment = $this->theah->getCardById((int) $attachmentId);
            if ($attachment === null)
            {
                $attachment = $this->getCardObjectFromDb((int) $attachmentId);
                if ($attachment !== null)
                {
                    $this->theah->addCardToWorld($attachment);
                }
            }

            if ($attachment !== null)
            {
                $this->clearResetOnDuelEndTechniquesOnCard($attachment);
            }
        }
    }

    private function clearResetOnDuelEndTechniquesOnCard(Card $card): void
    {
        if (! ($card instanceof IHasTechniques))
        {
            return;
        }

        foreach ($card->getTechniques() as $technique)
        {
            if ($technique->ResetOnDuelEnd && $technique->Used)
            {
                $technique->setUsed($this->theah, false);
            }
        }
    }

    public function getNextEventBatchId(): int
    {
        $batchId = $this->globals->get(Game::EVENT_BATCH_ID, 0) + 1;
        $this->globals->set(Game::EVENT_BATCH_ID, $batchId);
        return $batchId;
    }
    
    private function queryStandardTables() 
    {
        // Query the standard global table.
        $this->DbQuery("SELECT global_id, global_value FROM global WHERE 1 ORDER BY global_id FOR UPDATE");
        // Query the standard player table.
        $this->DbQuery("SELECT player_id id, player_score score FROM player WHERE 1 ORDER BY player_id FOR UPDATE");
        // Query the playermultiactive  table. DO NOT USE THIS is you don't use $this->bIndependantMultiactiveTable=true
        // $this->DbQuery("SELECT ma_player_id player_id, ma_is_multiactive player_is_multiactive FROM playermultiactive ORDER BY player_id FOR UPDATE");
  
        // TODO should the stats table be queried as well?
    }

    // WHY: Wealth-trait cards may overpay a cost by 1 (e.g. a single Wealth card
    // covers a 1-cost). Plain cards must still total exactly to the cost.
    public function isValidWealthPayment(int $totalWealth, int $cost, bool $hasWealthCard): bool
    {
        if ($totalWealth == $cost) return true;
        if ($hasWealthCard && $totalWealth == $cost + 1) return true;
        return false;
    }

    public function getExtraActionPerformerId(): ?int
    {
        $id = (int) $this->globals->get(Game::EXTRA_ACTION_PERFORMER, 0);

        return $id > 0 ? $id : null;
    }

    public function mustPerformExtraAction(): bool
    {
        return $this->getExtraActionPerformerId() !== null;
    }

    public function assertIsExtraActionPerformer(int $characterId): void
    {
        $lockedId = $this->getExtraActionPerformerId();
        if ($lockedId !== null && $lockedId !== $characterId)
        {
            throw new UserException($this->translate("You must perform this action with the same character."));
        }
    }

    /**
     * @param int[] $performerIds
     * @return int[]
     */
    public function filterPerformerIdsForExtraAction(array $performerIds): array
    {
        $lockedId = $this->getExtraActionPerformerId();
        if ($lockedId === null)
        {
            return $performerIds;
        }

        return in_array($lockedId, $performerIds, true) ? [$lockedId] : [];
    }

    /**
     * Per city location: each player's Influence contribution as it would count
     * toward a claim pressure. Uses getInfluencePressureValue (not raw
     * ModifiedInfluence) so "during pressures" bonuses (Claude +1, Aníbal +2, …)
     * match what pressureLocation sums for STAT_INFLUENCE.
     *
     * Also applies standing location auras that pressureLocation only sees via
     * PRESSURE_TYPE flags mid-pressure (Solomonia Forum-adjacent +1, Constanzo
     * +1 when a Thug is at the location). Does not apply reaction-chosen
     * mid-pressure modifiers (Loyal, Pack Tactics, …).
     *
     * Ordered by turn_order on the server; the client puts the viewing player first
     * (notify->all cannot be per-viewer).
     *
     * @return array<string, list<array{playerId:int, playerColor:string, influence:int}>>
     */
    public function getLocationInfluenceTotalsData(): array
    {
        $this->theah->buildCity();

        $players = $this->getCollectionFromDb("SELECT player_id FROM player ORDER BY turn_order");
        $result = [];

        // WHY: Solomonia's +1 is a standing Forum-adjacency aura, but pressureLocation
        // only applies it when SOLOMONIA_PRESSURE_TYPE is set during EventPressureOccuring.
        // Standing labels must recompute that condition from the board.
        $solomoniaControllerId = null;
        foreach ($this->theah->getCharactersAtLocation(Game::LOCATION_CITY_FORUM) as $character) {
            if ($character instanceof _02044 && $character->isControlled() && ! $character->abilitiesAreBlanked()) {
                $solomoniaControllerId = (int) $character->ControllerId;
                break;
            }
        }
        $solomoniaAdjacent = $solomoniaControllerId !== null
            ? $this->theah->getAdjacentCityLocations(Game::LOCATION_CITY_FORUM, $includeHome = false)
            : [];

        // WHY: Same gap as Solomonia — CONSTANZO_PRESSURE_TYPE only during pressure.
        // Text: during pressures, if you control a Thug at that location, +1 (per type;
        // Influence-only label = +1 once).
        $constanzoControllerIds = [];
        foreach ($players as $playerId => $_) {
            $leader = $this->theah->getLeaderByPlayerId((int) $playerId);
            if ($leader instanceof _01006 && $leader->isControlled() && ! $leader->abilitiesAreBlanked()) {
                $constanzoControllerIds[] = (int) $playerId;
            }
        }

        foreach ($this->theah->getCityLocations() as $location) {
            $influenceByPlayer = [];
            foreach ($players as $playerId => $_) {
                $influenceByPlayer[(int) $playerId] = 0;
            }

            foreach ($this->theah->getCharactersAtLocation($location->Name) as $character) {
                if (! $character->isControlled()) {
                    continue;
                }
                $controllerId = (int) $character->ControllerId;
                if (array_key_exists($controllerId, $influenceByPlayer)) {
                    // WHY: Same hook pressureLocation uses for STAT_INFLUENCE — includes
                    // standing "during pressures" Influence bonuses that would count on claim.
                    $influenceByPlayer[$controllerId] += $character->getInfluencePressureValue(
                        $this->theah,
                        $location->Name
                    );
                }
            }

            if (
                $solomoniaControllerId !== null
                && in_array($location->Name, $solomoniaAdjacent, true)
                && array_key_exists($solomoniaControllerId, $influenceByPlayer)
            ) {
                $influenceByPlayer[$solomoniaControllerId] += 1;
            }

            foreach ($constanzoControllerIds as $constanzoPlayerId) {
                if (! array_key_exists($constanzoPlayerId, $influenceByPlayer)) {
                    continue;
                }
                $hasThug = false;
                foreach ($this->theah->getCharactersAtLocation($location->Name) as $character) {
                    if ((int) $character->ControllerId === $constanzoPlayerId && $character->hasTrait("Thug")) {
                        $hasThug = true;
                        break;
                    }
                }
                if ($hasThug) {
                    $influenceByPlayer[$constanzoPlayerId] += 1;
                }
            }

            // WHY: Valeri Covert +2 only applies mid-pressure via VALERI_PRESSURE_TYPE.
            // Standing Influence labels must recompute: Valeri at this location + uncontrolled.
            foreach ($this->theah->getCharactersAtLocation($location->Name) as $character) {
                if (! ($character instanceof _05DabneyUS01) || ! $character->isControlled() || $character->abilitiesAreBlanked()) {
                    continue;
                }
                if ($location->isControlled()) {
                    continue;
                }
                $controllerId = (int) $character->ControllerId;
                if (array_key_exists($controllerId, $influenceByPlayer)) {
                    $influenceByPlayer[$controllerId] += 2;
                }
            }

            // WHY: Orel +1 mid-pressure via OREL_PRESSURE_TYPE — standing chips recompute
            // without uncontrolled gate (not Covert). Win-ties is mid-pressure only.
            foreach ($this->theah->getCharactersAtLocation($location->Name) as $character) {
                if (! ($character instanceof _05Orel) || ! $character->isControlled() || $character->abilitiesAreBlanked()) {
                    continue;
                }
                $controllerId = (int) $character->ControllerId;
                if (array_key_exists($controllerId, $influenceByPlayer)) {
                    $influenceByPlayer[$controllerId] += 1;
                }
            }

            $totals = [];
            foreach ($influenceByPlayer as $playerId => $influence) {
                $totals[] = [
                    'playerId' => $playerId,
                    'playerColor' => $this->getPlayerColorById($playerId),
                    'influence' => $influence,
                ];
            }
            $result[$location->Name] = $totals;
        }

        return $result;
    }

    public function notifyLocationInfluenceTotals(): void
    {
        // WHY: Call sites should prefer Theah::runEvents dirty-flag coalesce.
        // Direct calls (setup / rare one-offs) still send a single map.
        $this->notify->all("locationInfluenceTotalsUpdated", '', [
            'locationInfluenceTotals' => $this->getLocationInfluenceTotalsData(),
        ]);
    }

    /**
     * Events that change who is at a city location, a character's Influence,
     * Engaged state (pressure hooks), controller, or whether the location is
     * controlled — so the Influence label should refresh (Valeri Covert +2
     * gates on uncontrolled; Aldo / Dandy rewrite Influence from Renown).
     */
    public function eventAffectsLocationInfluenceTotals($event): bool
    {
        return $event instanceof EventCardMoved
            || $event instanceof EventCardEngaged
            || $event instanceof EventCardEngarded
            || $event instanceof EventCardMustered
            || $event instanceof EventCharacterMustered
            || $event instanceof EventCharacterRecruited
            || $event instanceof EventCityCardAddedToLocation
            || $event instanceof EventApproachCharacterPlayed
            || $event instanceof EventCardDiscardedFromPlay
            || $event instanceof EventCardRemovedFromPlay
            || $event instanceof EventCharacterDestroyed
            || $event instanceof EventCharacterInfluenceModified
            || $event instanceof EventAttachmentEquipped
            || $event instanceof EventAttachmentUnequipped
            || $event instanceof EventAttachmentMoved
            || $event instanceof EventCardSentToLocker
            || $event instanceof EventLocationClaimed
            || $event instanceof EventLocationBecomesUncontrolled;
    }
}