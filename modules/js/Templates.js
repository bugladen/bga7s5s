/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

 define(['dojo', 'dojo/_base/declare'], (dojo, declare) => {

    // Global template for BGA format_block (expects template name lookup)
    window.jstpl_deck_picker = `
            <div id="deck-picker" class="_7sfs-deck-picker-container">
            <div class="_7sfs-deck-picker-modal">

                <div class="_7sfs-deck-picker-tab-content _7sfs-deck-picker-active" id="startingTab">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-banner-image">
                    <div class="_7sfs-deck-picker-banner-badge _7sfs-deck-picker-banner-tac"></div>
                    <div class="_7sfs-deck-picker-banner-badge _7sfs-deck-picker-banner-faf"></div>
                    <div class="_7sfs-deck-picker-banner-badge _7sfs-deck-picker-banner-bas"></div>
                </div>
                <div class="_7sfs-deck-picker-tab-text">\${banner_description}</div>
                </div>

                <!-- WHY: Core tab DOM order matches alpha leader buttons (Constanzo→Yevgeni) so +1..+5 highlight stays aligned. -->
                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Vodacce" id="SDVodacce">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-vodacce"></div>
                <div class="_7sfs-deck-picker-tab-text">\${vodacce_description_core}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Eisen" id="SDEisen">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-eisen"></div>
                <div class="_7sfs-deck-picker-tab-text">\${eisen_description_core}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Montaigne" id="SDMontaigne">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-montaigne"></div>
                <div class="_7sfs-deck-picker-tab-text">\${montaigne_description_core}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Castille" id="SDCastille">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-castille"></div>
                <div class="_7sfs-deck-picker-tab-text">\${castille_description_core}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Ussura" id="SDUssura">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-ussura"></div>
                <div class="_7sfs-deck-picker-tab-text">\${ussura_description_core}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Montaigne" id="SDBalancedAngeline">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _faf-montaigne"></div>
                <div class="_7sfs-deck-picker-tab-text">\${angeline_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Vodacce" id="SDBalancedCesca">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _faf-vodacce"></div>
                <div class="_7sfs-deck-picker-tab-text">\${cesca_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Vodacce" id="SDBalancedConstanzo">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-vodacce"></div>
                <div class="_7sfs-deck-picker-tab-text">\${constanzo_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Eisen" id="SDBalancedDaniella">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _faf-eisen"></div>
                <div class="_7sfs-deck-picker-tab-text">\${daniella_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Ussura" id="SDBalancedEkaterina">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _faf-ussura"></div>
                <div class="_7sfs-deck-picker-tab-text">\${ekaterina_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Eisen" id="SDBalancedKaspar">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-eisen"></div>
                <div class="_7sfs-deck-picker-tab-text">\${kaspar_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Montaigne" id="SDBalancedOdette">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-montaigne"></div>
                <div class="_7sfs-deck-picker-tab-text">\${odette_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Castille" id="SDBalancedSanjay">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _faf-castille"></div>
                <div class="_7sfs-deck-picker-tab-text">\${sanjay_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Castille" id="SDBalancedSoline">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-castille"></div>
                <div class="_7sfs-deck-picker-tab-text">\${soline_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" data-deck-name="Ussura" id="SDBalancedYevgeni">
                <div class="_7sfs-deck-picker-tab-image _7sfs-deck-picker-faction-image _7sfs-ussura"></div>
                <div class="_7sfs-deck-picker-tab-text">\${yevgeni_description_balanced}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-content" id="Custom">
                <div style="flex: 1 1 auto; min-height: 0; display: flex;"><textarea id="customJson" placeholder="Paste your deck JSON here." class="_7sfs-deck-picker-custom-textarea"></textarea></div>
                <div class="_7sfs-deck-picker-tab-text">\${custom_description}</div>
                </div>

                <div class="_7sfs-deck-picker-tab-buttons">
                <button class="deck-picker-group-button _7sfs-deck-picker-group-core _7sfs-deck-picker-tab-selected" onclick="gameui.deckPickerGroupShowTab(1)">Core Set Pre-Built Decks</button>
                <button class="deck-picker-group-button _7sfs-deck-picker-group-balanced" onclick="gameui.deckPickerGroupShowTab(2)">Balanced Decks for Each Leader</button>
                </div>

                <!-- WHY: Alpha by leader name (same as Balanced). Tab content above reordered to match so +N indices stay correct. -->
                <div id="deck-picker-faction-buttons" class="_7sfs-deck-picker-button-stack _7sfs-deck-picker-group-core">
                <div class="_7sfs-deck-picker-tab-buttons">
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 1)">Constanzo</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 2)">Kaspar</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 3)">Odette</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 4)">Soline</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 5)">Yevgeni</button>
                </div>
                </div>

                <!-- WHY: Separate from faction buttons — Balanced has 10 leaders in two rows of 5. Hidden until group 2. Group class tints to match Balanced group tab. -->
                <div id="deck-picker-balanced-buttons" class="_7sfs-deck-picker-button-stack _7sfs-deck-picker-group-balanced" style="display: none;">
                <div class="_7sfs-deck-picker-tab-buttons">
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 1)">Angeline</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 2)">Cesca</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 3)">Constanzo</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 4)">Daniella</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 5)">Ekaterina</button>
                </div>
                <div class="_7sfs-deck-picker-tab-buttons">
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 6)">Kaspar</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 7)">Odette</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 8)">Sanjay</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 9)">Soline</button>
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(gameui.deckPickerGroup + 10)">Yevgeni</button>
                </div>
                </div>

                <div class="_7sfs-deck-picker-tab-buttons">
                <button class="deck-picker-button" onclick="gameui.deckPickerShowTab(16)">Custom Deck Code</button>
                <button id="btnDeckSelect" class="deck-picker-button" disabled onclick="gameui.deckPickerDeckSelected()">\${select_description}</button>
                </div>
            </div>
            </div>
        `;

        window.jstpl_player_board = `
        <div>
            <div id="\${id}-score-renown" class="_7sfs-score-renown">\${renown}</div>
            <div id="\${id}-score-crewcap" class="_7sfs-crew-cap _7sfs-score-crew-cap">\${crewcap}</div>
            <div id="\${id}-score-panache" class="_7sfs-panache _7sfs-score-panache">\${panache}</div>
            <div id="\${id}-score-hand-count" class="_7sfs-hand-count">\${handCount}</div>
            <div id="\${id}-score-turn-order" class="_7sfs-score-turn-order">\${turnOrder}</div>
            <div id="\${id}-score-seal-first-player" class="_7sfs-first-player-hidden"></div>
            <div id="\${id}-score-seal"></div>
        </div>
        `;
        
        window.jstpl_home = `
        <div id="\${id}" class="_7sfs-home-container _7sfs-home-\${faction}">
            <div class="_7sfs-home-panel">
                <div id="\${id}-crewcap" class="_7sfs-crew-cap _7sfs-home-crew-cap">\${crewcap}</div>
                <div id="\${id}-deck-count" class="_7sfs-home-deck-count">\${deckcount}</div>
                <div id="\${id}-discard" data-player-id="\${id}" class="_7sfs-home-discard"></div>
                <div id="\${id}-panache" class="_7sfs-panache _7sfs-home-panache">\${panache}</div>
                <div id="\${id}-locker" data-player-id="\${id}" class="_7sfs-home-locker"></div>
                <div></div>
                <div class="_7sfs-seal-home _7sfs-seal-\${faction}-home"></div>
                <div>
                <div class="_7sfs-home-player-color" style="--player-color:#\${player_color}"></div>
                <div id="\${id}-scheme-anchor"></div>
                <div id="\${id}-first-player"></div>
                </div>
            </div>
            <div id="\${id}-home-anchor" class="_7sfs-home-endcap"></div>
        </div>
        `;
        
        window.jstpl_character = `
        <div id="\${id}" style="--attachment-count:\${attachmentCount}">
            <div id="\${id}_image" class="_7sfs-card _7sfs-home-\${faction}" style="--card_image:url('\${image}'); --in-play-x-image-offset:\${inPlayXImageOffset}px">
                <div id="\${id}_resolve_value" class="_7sfs-card-resolve">\${resolve}</div>
                <div id="\${id}_wealth_cost" class="_7sfs-card-wealth-cost _7sfs-city-character-wealth-cost">\${cost}</div>
                <div class="_7sfs-card-stat-box _7sfs-card-combat-box">
                    <div id="\${id}_combat_value" class="_7sfs-card-combat-value">\${combat}</div>
                    <div class="_7sfs-card-combat-image"></div>
                </div>
                <div class="_7sfs-card-stat-box _7sfs-card-finesse-box">
                    <div id="\${id}_finesse_value" class="_7sfs-card-finesse-value">\${finesse}</div>
                    <div class="_7sfs-card-finesse-image"></div>
                </div>
                <div class="_7sfs-card-stat-box _7sfs-card-influence">
                    <div id="\${id}_influence_value" class="_7sfs-card-influence-value">\${influence}</div>
                    <div class="_7sfs-card-influence-image"></div>
                </div>
                <div id="\${id}-player-color" style="--player-color:#\${player_color}" class="_7sfs-character-player-color"></div>
            </div>
        </div>
        `;
        
        window.jstpl_card_attachment = `
        <div id="\${id}" style="--attachment-index:\${attachmentIndex}">
            <div id="\${id}_image" class="_7sfs-card _7sfs-home-\${faction}" style="--card_image:url('\${image}'); --in-play-x-image-offset:\${inPlayXImageOffset}px">
                <div id="\${id}_resolve" class="_7sfs-card-resolve">\${resolve}</div>
                <div id="\${id}_wealth_cost" class="_7sfs-card-wealth-cost _7sfs-city-attachment-wealth-cost">\${cost}</div>
                <div id="\${id}_combat_box" class="_7sfs-card-stat-box _7sfs-card-combat-box">
                    <div class="_7sfs-card-combat-value _7sfs-attachment-combat-value">\${combat}</div>
                    <div class="_7sfs-card-combat-image"></div>
                </div>
                <div id="\${id}_finesse_box" class="_7sfs-card-stat-box _7sfs-card-finesse-box">
                    <div class="_7sfs-card-finesse-value _7sfs-attachment-finesse-value">\${finesse}</div>
                    <div class="_7sfs-card-finesse-image"></div>
                </div>
                <div id="\${id}_influence_box" class="_7sfs-card-stat-box _7sfs-card-influence">
                    <div class="_7sfs-card-influence-value _7sfs-attachment-influence-value">\${influence}</div>
                    <div class="_7sfs-card-influence-image"></div>
                </div>
            </div>
        </div>
        `;
        
        window.jstpl_status_bar_wealth_cost_chip = `
        <span class="_7sfs-card-wealth-cost _7sfs-status-bar-wealth-cost">\${cost}</span>
        `;

        window.jstpl_status_bar_threat_chip = `
        <span class="_7sfs-wound-chip _7sfs-status-bar-wound-chip">\${threat}</span>
        `;

        window.jstpl_hand_wealth_cost_chip = `
        <div id="\${id}_wealth_cost" class="_7sfs-card-wealth-cost _7sfs-hand-wealth-cost">\${cost}</div>
        `;
        
        window.jstpl_card_hidden = `
        <div id="\${id}">
            <div id="\${id}_image" class="_7sfs-card _7sfs-card-back" style="--card_image:url('\${image}')">
                <div id="\${id}-player-color" style="--player-color:#\${player_color}" class="_7sfs-character-player-color"></div>
            </div>
        </div>
        `;

        window.jstpl_card_hidden_attachment = `
        <div id="\${id}" style="--attachment-index:\${attachmentIndex}">
            <div id="\${id}_image" class="_7sfs-card _7sfs-card-back" style="--card_image:url('\${image}')">
                <div id="\${id}-player-color" style="--player-color:#\${player_color}" class="_7sfs-character-player-color"></div>
            </div>
        </div>
        `;
        
        window.jstpl_card_event = `
        <div id="\${id}">
            <div id="\${id}_image" class="_7sfs-card" style="--card_image:url('\${image}'); --in-play-x-image-offset:\${inPlayXImageOffset}px">
            </div>
        </div>
        `;
        
        window.jstpl_card_scheme = `
        <div id="\${id}">
            <div id="\${id}_image" class="_7sfs-scheme" style="--card_image:url('\${image}')"></div>
            <div class="_7sfs-card-stat-box _7sfs-scheme-initiative-box">
                <div class="_7sfs-scheme-initiative-value">\${initiative}</div>
                <div class="_7sfs-scheme-initiative-image"></div>
            </div>
            <div class="_7sfs-card-stat-box _7sfs-scheme-panache-box">
                <div class="_7sfs-scheme-panache-value">\${panache}</div>
                <div class="_7sfs-scheme-panache-image"></div>
            </div>
            <div id="\${id}-player-color" style="--player-color:#\${player_color}" class="_7sfs-scheme-player-color"></div>
        </div>
        `;
        
        window.jstpl_reknown_chip = `
        <div id="\${id}" class="_7sfs-renown-chip _7sfs-card-renown-chip">\${amount}</div>
        `;
        
        window.jstpl_generic_chip = `
        <div id="\${id}" class="\${class}"></div>
        `;
        
        window.jstpl_discard_card = `
        <img class="_7sfs-discard-pile-card" src="\${image}" />
        </div>
        `;
        
        window.jstpl_location_control_chip = `
        <div id="\${id}-location-control-chip" style="--player-color:#\${player_color}" class="_7sfs-location-control-chip _7sfs-location-controller-player-color"></div>
        `;
        
        window.jstpl_forum_parley_gone_wrong_intervene_list = `
        <div id="forum-parley-intervene-list" class="_7sfs-forum-intervene-list"></div>
        `;

        window.jstpl_motion_to_delay_label = `
        <div id="motion-to-delay-label" class="_7sfs-forum-intervene-list"></div>
        `;

        window.jstpl_location_influence_list = `
        <div id="location-influence-list-\${id}" class="_7sfs-location-influence-list"></div>
        `;

        window.jstpl_sirens_scream_used_list = `
        <div id="sirens-scream-used-list" class="_7sfs-card-player-list"></div>
        `;

        window.jstpl_crabs_in_a_bucket_used_list = `
        <div id="crabs-in-a-bucket-used-list" class="_7sfs-card-player-list"></div>
        `;

        window.jstpl_early_morning_arrangements_used_list = `
        <div id="early-morning-arrangements-used-list" class="_7sfs-card-player-list"></div>
        `;

        window.jstpl_location_action_used_list = `
        <div id="location-action-used-list-\${actionId}" class="_7sfs-card-player-list _7sfs-location-action-used-list"></div>
        `;

        window.jstpl_cats_embargo_card_name = `
        <div id="cats-embargo-card-name" class="_7sfs-card-player-list"></div>
        `;
        
        window.jstpl_number_order_chip = `
        <div id="\${id}-number_order_chip" class="_7sfs-number-order-chip">\${id}</div>
        `;
        
        window.jstpl_duel_table = `
        <div id="duel_wrapper">
        <div id="duel_scroll_top"><div id="duel_scroll_top_inner"></div></div>
        <!-- WHY: CITY_CHRISTMAS chase sits ON TOP of the duel ledger (not inside the stats row)
             so sprites don't fight Georgia copy. Mountains + chase shell only — Holiday.js
             animates after displayDuelTable places this DOM. After #duel_scroll_top so the
             strip sits flush on the table, not above the sync scrollbar. -->
        <div id="duel-christmas-scenery" aria-hidden="true">
            <div id="duel-christmas-mountains"></div>
            <div id="duel-christmas-chase">
                <div id="duel-christmas-rudolph" class="_7sfs-christmas-flee"></div>
                <div id="duel-christmas-hermey" class="_7sfs-christmas-flee"></div>
                <div id="duel-christmas-yukon" class="_7sfs-christmas-flee"></div>
                <div id="duel-christmas-bumble"></div>
            </div>
        </div>
        <div id="duel">
        <table id="duel_table" class="duel _7sfs-duel-collapsed">
        <tr><td id="duel_stats" colspan="11"><div class="_7sfs-duel-stats-row"><span class="_7sfs-duel-stats-left">Duel Stat: <span id="duel_stat_value"><div class="_7sfs-card-\${challengeStatClass}-image"></div></span></span><span id="duel_participants" class="_7sfs-duel-participants">\${participantsText}</span></div></td></tr>
        <tr id="duel_header_row">
            <th>Round</th>
            <th>Actor</th>
            <th>Starting Threat Pool</th>
            <th colspan="2">Combat Card</th>
            <th colspan="2">Maneuver</th>
            <th colspan="2">Technique</th>
            <th>Ending Threat Pool</th>
            <th>Wounds</th>
        </tr>
        </table>
        </div>
        <div id="duel_expand_prompt" class="_7sfs-duel-expand-prompt" style="display:none;"></div>
        </div>
        `;
        
        window.jstpl_duel_round = `
        <tr>
            <td><div class="_7sfs-duel-round-indicator">\${round}</div></td>
            <td><div class="_7sfs-duel-round-actor" id="duel_round_\${round}_actor"></div></td><td>
            <table class="_7sfs-threat-table">
                <tr id="duel_round_\${round}_starting_challenger_threat_row">
                    <td><div id="duel_round_\${round}_challenger_name">\${challengerName}</div></td>
                    <td><div id="duel_round_\${round}_starting_challenger_threat" class="_7sfs-threat-chip">\${startingChallengerThreat}</div></td>
                </tr>
                <tr id="duel_round_\${round}_starting_defender_threat_row">
                    <td><div id="duel_round_\${round}_defender_name">\${defenderName}</div></td>
                    <td><div id="duel_round_\${round}_starting_defender_threat" class="_7sfs-threat-chip">\${startingDefenderThreat}</div></td>
                </tr>
            </table>
            </td>
            <td id="duel_round_\${round}_combat">Not Chosen</td>
            <td id="duel_round_\${round}_combat_stats">
                <table class="_7sfs-ability-table">
                    <tr><td><div class="_7sfs-combat-chip _7sfs-riposte-chip"><span id="duel_round_\${round}_combat_riposte" class="_7sfs-chip-value">\${combatRiposte}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-parry-chip"><span id="duel_round_\${round}_combat_parry" class="_7sfs-chip-value">\${combatParry}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-thrust-chip"><span id="duel_round_\${round}_combat_thrust" class="_7sfs-chip-value">\${combatThrust}</span></div></td></tr>
                </table>
            </td>
            <td id="duel_round_\${round}_maneuver">\${maneuver}</td>
            <td id="duel_round_\${round}_maneuver_stats">
                <table class="_7sfs-ability-table">
                    <tr><td><div class="_7sfs-combat-chip _7sfs-riposte-chip"><span id="duel_round_\${round}_maneuver_riposte" class="_7sfs-chip-value">\${maneuverRiposte}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-parry-chip"><span id="duel_round_\${round}_maneuver_parry" class="_7sfs-chip-value">\${maneuverParry}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-thrust-chip"><span id="duel_round_\${round}_maneuver_thrust" class="_7sfs-chip-value">\${maneuverThrust}</span></div></td></tr>
                </table>
            </td>
            <td id="duel_round_\${round}_technique">\${technique}</td>
            <td id="duel_round_\${round}_technique_stats">
                <table class="_7sfs-ability-table">
                    <tr><td><div class="_7sfs-combat-chip _7sfs-riposte-chip"><span id="duel_round_\${round}_technique_riposte" class="_7sfs-chip-value">\${techniqueRiposte}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-parry-chip"><span id="duel_round_\${round}_technique_parry" class="_7sfs-chip-value">\${techniqueParry}</span></div></td></tr>
                    <tr><td><div class="_7sfs-combat-chip _7sfs-thrust-chip"><span id="duel_round_\${round}_technique_thrust" class="_7sfs-chip-value">\${techniqueThrust}</span></div></td></tr>
                </table>
            </td>
            <td>
            <table class="_7sfs-threat-table" id="duel_round_\${round}_ending_threat_table">
                <tr id="duel_round_\${round}_ending_challenger_threat_row">
                    <td>\${challengerName}</td>
                    <td><div id="duel_round_\${round}_ending_challenger_threat" class="_7sfs-threat-chip">\${endingChallengerThreat}</div></td>
                </tr>
                <tr id="duel_round_\${round}_ending_defender_threat_row">
                    <td>\${defenderName}</td>
                    <td><div id="duel_round_\${round}_ending_defender_threat" class="_7sfs-threat-chip">\${endingDefenderThreat}</div></td>
                </tr>
            </table>
            </td>
            <td><div id="duel_round_\${round}_wounds" class="_7sfs-duel-wound-chip">\${wounds}</div></td>
        </tr>
        `;
        
        window.jstpl_row_combat_card = `
        <div id="duel_round_\${round}_combat_card_\${id}" class="_7sfs-duel-row-combat-card" style="--card_image:url('\${image}')">
        </div>
        `;

        window.jstpl_duel_line_board = `
        <div id="duel_wrapper" class="_7sfs-dl-overlay">
            <div id="duel_line_panel" class="_7sfs-dl-panel">
                <div id="duel-christmas-scenery" aria-hidden="true">
                    <div id="duel-christmas-mountains"></div>
                    <div id="duel-christmas-chase">
                        <div id="duel-christmas-rudolph" class="_7sfs-christmas-flee"></div>
                        <div id="duel-christmas-hermey" class="_7sfs-christmas-flee"></div>
                        <div id="duel-christmas-yukon" class="_7sfs-christmas-flee"></div>
                        <div id="duel-christmas-bumble"></div>
                    </div>
                </div>
                <div class="_7sfs-dl-header">
                    <div class="_7sfs-dl-header-left">
                        <span class="_7sfs-dl-stat-label">\${duelStatLabel}</span>
                        <span id="duel_stat_value"><div class="_7sfs-card-\${challengeStatClass}-image"></div></span>
                    </div>
                    <div class="_7sfs-dl-title-block">
                        <div id="duel_participants" class="_7sfs-dl-title">\${participantsText}</div>
                    </div>
                    <div class="_7sfs-dl-header-right">
                        <span id="dl_current_round" class="_7sfs-dl-round-pill" style="display:none;"></span>
                        <button type="button" id="dl_toggle_btn" class="_7sfs-dl-toggle" aria-expanded="true" title="\${hideTooltip}">
                            <span class="_7sfs-dl-toggle-icon">&#9652;</span>
                        </button>
                    </div>
                </div>
                <div class="_7sfs-dl-body">
                    <div class="_7sfs-dl-lanes">
                        <div id="dl_lane_challenger" class="_7sfs-dl-lane _7sfs-dl-lane-challenger">
                            <div class="_7sfs-dl-anchor">
                                <div class="_7sfs-dl-role-badge _7sfs-dl-role-challenger">\${challengerRole}</div>
                                <div id="dl_actor_challenger" class="_7sfs-dl-actor-slot _7sfs-duel-round-actor"></div>
                                <div id="dl_name_challenger" class="_7sfs-dl-actor-name">\${challengerName}</div>
                                <div class="_7sfs-dl-threat-row">
                                    <span class="_7sfs-dl-threat-label">\${threatLabel}</span>
                                    <span id="dl_threat_challenger" class="_7sfs-threat-chip _7sfs-dl-threat-live">\${challengerThreat}</span>
                                </div>
                            </div>
                            <div id="dl_track_challenger" class="_7sfs-dl-track">
                                <div class="_7sfs-dl-track-empty">\${awaitingText}</div>
                            </div>
                        </div>
                        <div id="dl_lane_defender" class="_7sfs-dl-lane _7sfs-dl-lane-defender">
                            <div class="_7sfs-dl-anchor">
                                <div class="_7sfs-dl-role-badge _7sfs-dl-role-defender">\${defenderRole}</div>
                                <div id="dl_actor_defender" class="_7sfs-dl-actor-slot _7sfs-duel-round-actor"></div>
                                <div id="dl_name_defender" class="_7sfs-dl-actor-name">\${defenderName}</div>
                                <div class="_7sfs-dl-threat-row">
                                    <span class="_7sfs-dl-threat-label">\${threatLabel}</span>
                                    <span id="dl_threat_defender" class="_7sfs-threat-chip _7sfs-dl-threat-live">\${defenderThreat}</span>
                                </div>
                            </div>
                            <div id="dl_track_defender" class="_7sfs-dl-track">
                                <div class="_7sfs-dl-track-empty">\${awaitingText}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        `;

        window.jstpl_duel_line_round = `
        <div id="dl_round_\${round}" class="_7sfs-dl-round">
            <div class="_7sfs-dl-round-header">
                <span class="_7sfs-dl-round-badge">\${roundLabel}</span>
                <div class="_7sfs-dl-round-header-right">
                    <span class="_7sfs-dl-wounds-label">\${woundsLabel}</span>
                    <div id="duel_round_\${round}_wounds" class="_7sfs-duel-wound-chip _7sfs-dl-wound-chip">\${wounds}</div>
                </div>
            </div>
            <div class="_7sfs-dl-round-body">
                <div class="_7sfs-dl-card-col">
                    <div id="duel_round_\${round}_combat" class="_7sfs-dl-combat-cards">\${notChosenText}</div>
                    <div id="duel_round_\${round}_combat_stats" class="_7sfs-dl-combat-rpt">
                        <div class="_7sfs-combat-chip _7sfs-riposte-chip _7sfs-dl-chip"><span id="duel_round_\${round}_combat_riposte" class="_7sfs-chip-value">\${combatRiposte}</span></div>
                        <div class="_7sfs-combat-chip _7sfs-parry-chip _7sfs-dl-chip"><span id="duel_round_\${round}_combat_parry" class="_7sfs-chip-value">\${combatParry}</span></div>
                        <div class="_7sfs-combat-chip _7sfs-thrust-chip _7sfs-dl-chip"><span id="duel_round_\${round}_combat_thrust" class="_7sfs-chip-value">\${combatThrust}</span></div>
                    </div>
                </div>
                <div class="_7sfs-dl-details-col">
                    <div id="dl_round_\${round}_notes_section" class="_7sfs-dl-section _7sfs-dl-notes-section" style="\${notesDisplay}">
                        <div class="_7sfs-dl-section-head">
                            <span class="_7sfs-dl-section-label">\${notesLabel}</span>
                        </div>
                        <div id="dl_round_\${round}_notes" class="_7sfs-dl-notes-list">\${notesMarkup}</div>
                    </div>
                    <div id="dl_round_\${round}_maneuver_section" class="_7sfs-dl-section">
                        <div class="_7sfs-dl-section-head">
                            <span class="_7sfs-dl-section-label">\${maneuverLabel}</span>
                            <div id="duel_round_\${round}_maneuver_stats" class="_7sfs-dl-mini-rpt">
                                <div class="_7sfs-combat-chip _7sfs-riposte-chip _7sfs-dl-mini-chip" title="\${riposteTitle}"><span id="duel_round_\${round}_maneuver_riposte" class="_7sfs-chip-value">\${maneuverRiposte}</span></div>
                                <div class="_7sfs-combat-chip _7sfs-parry-chip _7sfs-dl-mini-chip" title="\${parryTitle}"><span id="duel_round_\${round}_maneuver_parry" class="_7sfs-chip-value">\${maneuverParry}</span></div>
                                <div class="_7sfs-combat-chip _7sfs-thrust-chip _7sfs-dl-mini-chip" title="\${thrustTitle}"><span id="duel_round_\${round}_maneuver_thrust" class="_7sfs-chip-value">\${maneuverThrust}</span></div>
                            </div>
                        </div>
                        <div id="duel_round_\${round}_maneuver" class="_7sfs-dl-ability-list">\${maneuver}</div>
                    </div>
                    <div id="dl_round_\${round}_technique_section" class="_7sfs-dl-section">
                        <div class="_7sfs-dl-section-head">
                            <span class="_7sfs-dl-section-label">\${techniqueLabel}</span>
                            <div id="duel_round_\${round}_technique_stats" class="_7sfs-dl-mini-rpt">
                                <div class="_7sfs-combat-chip _7sfs-riposte-chip _7sfs-dl-mini-chip" title="\${riposteTitle}"><span id="duel_round_\${round}_technique_riposte" class="_7sfs-chip-value">\${techniqueRiposte}</span></div>
                                <div class="_7sfs-combat-chip _7sfs-parry-chip _7sfs-dl-mini-chip" title="\${parryTitle}"><span id="duel_round_\${round}_technique_parry" class="_7sfs-chip-value">\${techniqueParry}</span></div>
                                <div class="_7sfs-combat-chip _7sfs-thrust-chip _7sfs-dl-mini-chip" title="\${thrustTitle}"><span id="duel_round_\${round}_technique_thrust" class="_7sfs-chip-value">\${techniqueThrust}</span></div>
                            </div>
                        </div>
                        <div id="duel_round_\${round}_technique" class="_7sfs-dl-ability-list">\${technique}</div>
                    </div>
                </div>
            </div>
            <div class="_7sfs-dl-round-footer">
                <div class="_7sfs-dl-footer-row">
                    <span class="_7sfs-dl-footer-label">\${startThreatLabel}</span>
                    <span class="_7sfs-dl-footer-side">
                        <span class="_7sfs-dl-footer-role _7sfs-dl-role-challenger">\${challengerLabel}</span>
                        <span id="duel_round_\${round}_starting_challenger_threat" class="_7sfs-threat-chip _7sfs-dl-threat-sm">\${startingChallengerThreat}</span>
                    </span>
                    <span class="_7sfs-dl-footer-side">
                        <span class="_7sfs-dl-footer-role _7sfs-dl-role-defender">\${defenderLabel}</span>
                        <span id="duel_round_\${round}_starting_defender_threat" class="_7sfs-threat-chip _7sfs-dl-threat-sm">\${startingDefenderThreat}</span>
                    </span>
                </div>
                <div class="_7sfs-dl-footer-row">
                    <span class="_7sfs-dl-footer-label">\${endThreatLabel}</span>
                    <span class="_7sfs-dl-footer-side">
                        <span class="_7sfs-dl-footer-role _7sfs-dl-role-challenger">\${challengerLabel}</span>
                        <span id="duel_round_\${round}_ending_challenger_threat" class="_7sfs-threat-chip _7sfs-dl-threat-sm">\${endingChallengerThreat}</span>
                    </span>
                    <span class="_7sfs-dl-footer-side">
                        <span class="_7sfs-dl-footer-role _7sfs-dl-role-defender">\${defenderLabel}</span>
                        <span id="duel_round_\${round}_ending_defender_threat" class="_7sfs-threat-chip _7sfs-dl-threat-sm">\${endingDefenderThreat}</span>
                    </span>
                </div>
            </div>
        </div>
        `;
       
        
        return declare('seventhseacityoffivesails.templates', null, {

            mainBoardhtml: `
                <div id="choose_container" class="whiteblock _7sfs-hand hidden">
                    <div class="_7sfs-hand-label"><span id="choose_container_name"></span></div>
                    <div id="chooseList" class="hidden">
                    </div>
                </div>

                <!-- Faction hand placeholder - contains the hand when not floating -->
                <div id="factionHand-placeholder" class="whiteblock _7sfs-hand _7sfs-hand-placeholder hidden">
                    <div class="_7sfs-hand-label">
                        <span>Your Faction Hand</span>
                        <span id="faction_hand_info"></span>
                    </div>
                    <!-- The hand wrapper - floats when scrolled -->
                    <div id="factionHand-wrapper" class="_7sfs-floating-hand-wrapper">
                        <div id="factionHand-container" class="_7sfs-floating-hand-container">
                            <div id="factionHand" class="_7sfs-floating-hand-cards">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Begin City -->
                <div id="city-wrapper">
                <div id="city">
                    <!-- WHY: Concentric circles (tan disc + grey inset core) — a single
                         stroked circle read as a square core once CSS border-radius
                         clipped the host. Rim is 270° so the city-facing quadrant
                         has no black stroke; rotate per corner so the gap faces in.
                         Core gradient ids are per-tower — duplicate #ids across SVGs
                         resolve to the first in-document and break objectBoundingBox. -->
                    <div id="city-ul-tower">
                        <svg width="33" height="33" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <!-- WHY: Warm matte stops (not cool chrome greys) + noise grain —
                                     specular lit ellipse read metallic; stone should match city chrome. -->
                                <radialGradient id="city-ul-tower-core-grad" cx="64%" cy="66%" r="80%" fx="64%" fy="66%">
                                    <stop offset="0%" stop-color="#c4b6a4"/>
                                    <stop offset="45%" stop-color="#8f8272"/>
                                    <stop offset="100%" stop-color="#3f3830"/>
                                </radialGradient>
                                <filter id="city-ul-tower-stone" x="0%" y="0%" width="100%" height="100%">
                                    <feTurbulence type="fractalNoise" baseFrequency="1.35" numOctaves="2" seed="2" result="n"/>
                                    <feColorMatrix in="n" type="matrix" values="0 0 0 0 0.42  0 0 0 0 0.38  0 0 0 0 0.32  0 0 0 0.28 0" result="g"/>
                                    <feBlend in="SourceGraphic" in2="g" mode="soft-light"/>
                                </filter>
                            </defs>
                            <circle cx="15" cy="15" r="15" class="_7sfs-city-tower-disc" />
                            <circle cx="15" cy="15" r="10" class="_7sfs-city-tower-core" fill="url(#city-ul-tower-core-grad)" filter="url(#city-ul-tower-stone)" />
                            <circle cx="15" cy="15" r="9" class="_7sfs-city-tower-core-shade" />
                            <circle cx="15" cy="15" r="14.5" class="_7sfs-city-tower-rim" />
                        </svg>
                    </div>
                    <div id="city-discard"></div>
                    <div id="city-locker"></div>
                    <div id="day-indicator"></div>
                    <div id="city-day-phase-row">
                        <div id="city-day-phase"></div>
                    </div>
                    <!-- WHY: Sibling of #city (not inside day-phase-row) so absolute left
                         can ride from the phase chip across to #city-ur-tower.
                         Chase.left tracks the horseman; villagers stay just ahead of
                         him (JS offsets). Per-sprite scaleX on turnaround. -->
                    <div id="city-halloween-chase">
                        <div id="city-halloween-villager-1" class="_7sfs-halloween-villager"></div>
                        <div id="city-halloween-villager-2" class="_7sfs-halloween-villager"></div>
                        <div id="city-halloween-horseman"></div>
                    </div>
                    <!-- WHY: CITY_CHRISTMAS outdoor C9-style strands along the four city
                         walls (between corner towers). Empty shells — Holiday.js seeds
                         wire + bulbs after layout so spacing matches city size. -->
                    <div id="city-christmas-lights" aria-hidden="true">
                        <div id="city-christmas-lights-top" class="_7sfs-christmas-lights-strand _7sfs-christmas-lights-top"></div>
                        <div id="city-christmas-lights-right" class="_7sfs-christmas-lights-strand _7sfs-christmas-lights-right"></div>
                        <div id="city-christmas-lights-bottom" class="_7sfs-christmas-lights-strand _7sfs-christmas-lights-bottom"></div>
                        <div id="city-christmas-lights-left" class="_7sfs-christmas-lights-strand _7sfs-christmas-lights-left"></div>
                    </div>
                    <!-- WHY: Santa flyby shell — Holiday.js animates left/top. Sprite is
                         a child so scaleX facing doesn't mirror the speech balloon. -->
                    <div id="city-christmas-sleigh" aria-hidden="true">
                        <div id="city-christmas-sleigh-sprite"></div>
                        <div id="city-christmas-sleigh-balloon"></div>
                    </div>
                    <!-- WHY: Tiny crowd defaults at the UR Christmas tree, runs to
                         Santa's sled on land, walks back on takeoff. Outer shell
                         owns left (center via translateX(-50%)); inner face layer
                         owns scaleX so looking left/right doesn't fight centering. -->
                    <div id="city-christmas-villagers" aria-hidden="true">
                        <div id="city-christmas-villagers-face">
                            <div id="city-christmas-villager-1" class="_7sfs-christmas-villager"></div>
                            <div id="city-christmas-villager-2" class="_7sfs-christmas-villager"></div>
                            <div id="city-christmas-villager-3" class="_7sfs-christmas-villager"></div>
                            <div id="city-christmas-villager-4" class="_7sfs-christmas-villager"></div>
                        </div>
                    </div>
                    <!-- WHY: CITY_CHRISTMAS snow on Stone grey wall chrome. Paint is
                         pure CSS on this layer; gap drifts are separate (::before on
                         locations). Stack: snow 0 < lights 1 < tabs 2 < towers 3. -->
                    <div id="city-christmas-snow" aria-hidden="true"></div>

                    <div id="city-ur-tower">
                        <svg width="33" height="33" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <radialGradient id="city-ur-tower-core-grad" cx="64%" cy="66%" r="80%" fx="64%" fy="66%">
                                    <stop offset="0%" stop-color="#c4b6a4"/>
                                    <stop offset="45%" stop-color="#8f8272"/>
                                    <stop offset="100%" stop-color="#3f3830"/>
                                </radialGradient>
                                <filter id="city-ur-tower-stone" x="0%" y="0%" width="100%" height="100%">
                                    <feTurbulence type="fractalNoise" baseFrequency="1.35" numOctaves="2" seed="5" result="n"/>
                                    <feColorMatrix in="n" type="matrix" values="0 0 0 0 0.42  0 0 0 0 0.38  0 0 0 0 0.32  0 0 0 0.28 0" result="g"/>
                                    <feBlend in="SourceGraphic" in2="g" mode="soft-light"/>
                                </filter>
                            </defs>
                            <circle cx="15" cy="15" r="15" class="_7sfs-city-tower-disc" />
                            <circle cx="15" cy="15" r="10" class="_7sfs-city-tower-core" fill="url(#city-ur-tower-core-grad)" filter="url(#city-ur-tower-stone)" />
                            <circle cx="15" cy="15" r="9" class="_7sfs-city-tower-core-shade" />
                            <circle cx="15" cy="15" r="14.5" class="_7sfs-city-tower-rim" transform="rotate(90 15 15)" />
                        </svg>
                    </div>
                    <div id="city-oles-inn" class="_7sfs-city-location">
                        <div id="oles-inn-frontcap" class="_7sfs-city-endcap"></div>
                        <div class="_7sfs-city-location-contents">
                            <div id="oles-inn-my-cards" class="_7sfs-city-my-cards">
                                <div id="oles-inn-my-cards-endcap" class="_7sfs-city-my-cards-endcap"></div>
                            </div>
                            <div id="oles-inn-image" class="_7sfs-city-image" style="--city-image:url(https://dtdb.co/images/7s5s/en/01004.jpg)">
                                <div id="oles-inn-reknown" class="_7sfs-renown-chip _7sfs-city-renown-chip"></div>
                            </div>
                            <div id="oles-inn-other-cards" class="_7sfs-city-other-cards">
                                <div id="oles-inn-endcap" class="_7sfs-city-endcap"></div>
                            </div>
                        </div>
                    </div>
                    <div></div>
                    <div id="city-docks" class="_7sfs-city-location">
                        <div id="dock-frontcap" class="_7sfs-city-endcap"></div>
                        <div class="_7sfs-city-location-contents">
                            <div id="dock-my-cards" class="_7sfs-city-my-cards">
                                <div id="dock-my-cards-endcap" class="_7sfs-city-my-cards-endcap"></div>
                            </div>
                            <div id="dock-image" class="_7sfs-city-image" style="--city-image:url(https://dtdb.co/images/7s5s/en/01003.jpg)">
                                <div id="dock-reknown" class="_7sfs-renown-chip _7sfs-city-renown-chip"></div>
                            </div>
                            <div id="dock-other-cards" class="_7sfs-city-other-cards">
                                <div id="dock-endcap" class="_7sfs-city-endcap"></div>
                            </div>
                        </div>
                    </div>
                    <div></div>
                    <div id="city-forum" class="_7sfs-city-location">
                        <div id="forum-frontcap" class="_7sfs-city-endcap"></div>
                        <div class="_7sfs-city-location-contents">
                            <div id="forum-my-cards" class="_7sfs-city-my-cards">
                                <div id="forum-my-cards-endcap" class="_7sfs-city-my-cards-endcap"></div>
                            </div>
                            <div id="forum-image" class="_7sfs-city-image" style="--city-image:url(https://dtdb.co/images/7s5s/en/01001.jpg)">
                                <div id="forum-reknown" class="_7sfs-renown-chip _7sfs-city-renown-chip"></div>
                            </div>
                            <div id="forum-other-cards" class="_7sfs-city-other-cards">
                                <div id="forum-endcap" class="_7sfs-city-endcap"></div>
                            </div>
                        </div>
                    </div>
                    <div></div>
                    <div id="city-bazaar" class="_7sfs-city-location">
                        <div id="bazaar-frontcap" class="_7sfs-city-endcap"></div>
                        <div class="_7sfs-city-location-contents">
                            <div id="bazaar-my-cards" class="_7sfs-city-my-cards">
                                <div id="bazaar-my-cards-endcap" class="_7sfs-city-my-cards-endcap"></div>
                            </div>
                            <div id="bazaar-image" class="_7sfs-city-image" style="--city-image:url(https://dtdb.co/images/7s5s/en/01002.jpg)">
                                <div id="bazaar-reknown" class="_7sfs-renown-chip _7sfs-city-renown-chip"></div>
                            </div>
                            <div id="bazaar-other-cards" class="_7sfs-city-other-cards">
                                <div id="bazaar-endcap" class="_7sfs-city-endcap"></div>
                            </div>
                        </div>
                    </div>
                    <div></div>
                    <div id="city-governors-garden" class="_7sfs-city-location">
                        <div id="garden-frontcap" class="_7sfs-city-endcap"></div>
                        <div class="_7sfs-city-location-contents">
                            <div id="garden-my-cards" class="_7sfs-city-my-cards">
                                <div id="garden-my-cards-endcap" class="_7sfs-city-my-cards-endcap"></div>
                            </div>
                            <div id="garden-image" class="_7sfs-city-image" style="--city-image:url(https://dtdb.co/images/7s5s/en/01005.jpg)">
                                <div id="garden-reknown" class="_7sfs-renown-chip _7sfs-city-renown-chip"></div>
                            </div>
                            <div id="garden-other-cards" class="_7sfs-city-other-cards">
                                <div id="garden-endcap" class="_7sfs-city-endcap"></div>
                            </div>
                        </div>
                    </div>
                    <!-- WHY: Sibling under #city (absolute) so width:100% spans
                         ll/lr tower centers (left/right:0 of the padding box). -->
                    <div id="city-flags" aria-hidden="true"></div>
                    <div id="city-ll-tower">
                        <svg width="33" height="33" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <radialGradient id="city-ll-tower-core-grad" cx="64%" cy="66%" r="80%" fx="64%" fy="66%">
                                    <stop offset="0%" stop-color="#c4b6a4"/>
                                    <stop offset="45%" stop-color="#8f8272"/>
                                    <stop offset="100%" stop-color="#3f3830"/>
                                </radialGradient>
                                <filter id="city-ll-tower-stone" x="0%" y="0%" width="100%" height="100%">
                                    <feTurbulence type="fractalNoise" baseFrequency="1.35" numOctaves="2" seed="8" result="n"/>
                                    <feColorMatrix in="n" type="matrix" values="0 0 0 0 0.42  0 0 0 0 0.38  0 0 0 0 0.32  0 0 0 0.28 0" result="g"/>
                                    <feBlend in="SourceGraphic" in2="g" mode="soft-light"/>
                                </filter>
                            </defs>
                            <circle cx="15" cy="15" r="15" class="_7sfs-city-tower-disc" />
                            <circle cx="15" cy="15" r="10" class="_7sfs-city-tower-core" fill="url(#city-ll-tower-core-grad)" filter="url(#city-ll-tower-stone)" />
                            <circle cx="15" cy="15" r="9" class="_7sfs-city-tower-core-shade" />
                            <circle cx="15" cy="15" r="14.5" class="_7sfs-city-tower-rim" transform="rotate(-90 15 15)" />
                        </svg>
                    </div>
                    <div id="city-lr-tower">
                        <svg width="33" height="33" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <radialGradient id="city-lr-tower-core-grad" cx="64%" cy="66%" r="80%" fx="64%" fy="66%">
                                    <stop offset="0%" stop-color="#c4b6a4"/>
                                    <stop offset="45%" stop-color="#8f8272"/>
                                    <stop offset="100%" stop-color="#3f3830"/>
                                </radialGradient>
                                <filter id="city-lr-tower-stone" x="0%" y="0%" width="100%" height="100%">
                                    <feTurbulence type="fractalNoise" baseFrequency="1.35" numOctaves="2" seed="11" result="n"/>
                                    <feColorMatrix in="n" type="matrix" values="0 0 0 0 0.42  0 0 0 0 0.38  0 0 0 0 0.32  0 0 0 0.28 0" result="g"/>
                                    <feBlend in="SourceGraphic" in2="g" mode="soft-light"/>
                                </filter>
                            </defs>
                            <circle cx="15" cy="15" r="15" class="_7sfs-city-tower-disc" />
                            <circle cx="15" cy="15" r="10" class="_7sfs-city-tower-core" fill="url(#city-lr-tower-core-grad)" filter="url(#city-lr-tower-stone)" />
                            <circle cx="15" cy="15" r="9" class="_7sfs-city-tower-core-shade" />
                            <circle cx="15" cy="15" r="14.5" class="_7sfs-city-tower-rim" transform="rotate(180 15 15)" />
                        </svg>
                    </div>
                </div>
                </div>
                <!-- End  City -->

                <div id="home_wrapper">
                    <div id="home_anchor"></div>
                </div>

                <div id="approachDeck-container" class="whiteblock _7sfs-hand">
                    <div class="_7sfs-hand-label">Your Approach Deck</div>
                    <div id="approachDeck">
                    </div>
                </div>

                <div id="hand_anchor"></div>
            `,

    })
});
