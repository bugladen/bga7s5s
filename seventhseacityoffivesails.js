/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * seventhseacityoffivesails.js
 *
 * SeventhSeaCityOfFiveSails user interface script
 * 
 */

define([
   "dojo",
   "dojo/_base/declare", 
   "dojo/dom-class",
   "ebg/core/gamegui",
   "ebg/counter",
   "ebg/stock",
   getLibUrl('bga-animations', '1.x'),
   getLibUrl('bga-cards', '1.x'),
   g_gamethemeurl + 'modules/js/vendor/tippy-loader.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.7s5s.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.tac.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.faf.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.bas.js',
   g_gamethemeurl + 'modules/js/OnEnteringState.cad.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.7s5s.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.tac.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.faf.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.bas.js',
   g_gamethemeurl + 'modules/js/OnUpdateActionButtons.cad.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.7s5s.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.tac.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.faf.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.bas.js',
   g_gamethemeurl + 'modules/js/OnLeavingState.cad.js',
   g_gamethemeurl + 'modules/js/Setup.js',
   g_gamethemeurl + 'modules/js/Holiday.js',
   g_gamethemeurl + 'modules/js/Utilities.js',
   g_gamethemeurl + 'modules/js/Notifications.js',
   g_gamethemeurl + 'modules/js/EventHandlers.js',
   g_gamethemeurl + 'modules/js/PlayerActions.js',
   g_gamethemeurl + 'modules/js/Templates.js',
],
function (dojo, declare, domClass, gamegui, counter, stock, BgaAnimations, bgaCards, tippyLoaderPromise)
{
    // Define isDebug and debug globally so all modules can access them
    window.isDebug = window.location.host == 'studio.boardgamearena.com' || window.location.hash.indexOf('debug') > -1;

    // Store bga-cards classes globally
    // The library exports CardManager as 'Manager' and HandStock directly
    window.CardManager = bgaCards.Manager;
    window.HandStock = bgaCards.HandStock;
    window.LineStock = bgaCards.LineStock;

    window.debug = window.isDebug ? console.info.bind(window.console) : function () {};
    
    // Tippy.js loader returns a Promise that loads Popper.js then Tippy.js sequentially
    // This ensures no race conditions between the two libraries
    // The Promise resolves once both are loaded; initTippy() in Utilities.js handles the timing

    // Store BgaAnimations globally to avoid ReferenceError when used in mixed-in classes
    window.BgaAnimations = BgaAnimations;
    return declare(
    "bgagame.seventhseacityoffivesails", 
    [
        ebg.core.gamegui, 
        seventhseacityoffivesails.onenteringstate,
        seventhseacityoffivesails.onenteringstate_7s5s,
        seventhseacityoffivesails.onenteringstate_tac,
        seventhseacityoffivesails.onenteringstate_faf,
        seventhseacityoffivesails.onenteringstate_bas,
        seventhseacityoffivesails.onenteringstate_cad,
        seventhseacityoffivesails.onleavingstate,
        seventhseacityoffivesails.onleavingstate_7s5s,
        seventhseacityoffivesails.onleavingstate_tac,
        seventhseacityoffivesails.onleavingstate_faf,
        seventhseacityoffivesails.onleavingstate_bas,
        seventhseacityoffivesails.onleavingstate_cad,
        seventhseacityoffivesails.onupdateactionbuttons,
        seventhseacityoffivesails.onupdateactionbuttons_7s5s,
        seventhseacityoffivesails.onupdateactionbuttons_tac,
        seventhseacityoffivesails.onupdateactionbuttons_faf,
        seventhseacityoffivesails.onupdateactionbuttons_bas,
        seventhseacityoffivesails.onupdateactionbuttons_cad,
        seventhseacityoffivesails.setup,
        seventhseacityoffivesails.holiday,
        seventhseacityoffivesails.utilities,
        seventhseacityoffivesails.notifications,
        seventhseacityoffivesails.eventhandlers,
        seventhseacityoffivesails.actions,
        seventhseacityoffivesails.templates,
    ],
    {
        constructor: function(){

            debug('seventhseacityoffivesails constructor');

            this.wholeCardWidth = 72;
            this.wholeCardHeight = 98;
            this.cardImageWidth = 495;
            this.cardImageHeight = 675;
        
            this.LOCATION_CITY_DECK = 'City Deck';
            this.LOCATION_CITY_DOCKS = 'City Docks';
            this.LOCATION_CITY_FORUM = 'City Forum';
            this.LOCATION_CITY_BAZAAR = 'The Grand Bazaar';
            this.LOCATION_CITY_OLES_INN = "Ole's Inn";
            this.LOCATION_CITY_GOVERNORS_GARDEN = "Governor's Garden";
            this.LOCATION_PLAYER_HOME = 'Player Home';
            this.LOCATION_PLAYER_DISCARD = 'Player Discard';
            this.LOCATION_PLAYER_LOCKER = 'Player Locker';

            this.MAX_CARDS_SELECTABLE = 999;

            //Recruit types
            this.NORMAL_RECRUIT_TYPE = 0;
            this.KASPAR_RECRUIT_TYPE = 1;
            this.CIRILO_RECRUIT_TYPE = 2;
            this.SILVER_TONGUE_RECRUIT_TYPE = 3;
            this.KASPAR_V2_RECRUIT_TYPE = 4;
            this.BLOODPACT_RECRUIT_TYPE = 5;

            //Equip types
            this.NORMAL_EQUIP_TYPE = 0;
            this.SMUGGLED_ITEM_EQUIP_TYPE = 1;
            this.LETS_HAGGLE_EQUIP_TYPE = 2;

            //Challenge types
            this.NORMAL_CHALLENGE_TYPE = 0;
            this.TRISKELION_CHALLENGE_TYPE = 1;
            this.EPEE_SANGLANTE_CHALLENGE_TYPE = 2;
            this.CAVALIER_HAT_CHALLENGE_TYPE = 3;
            this.DEFENDING_HONOR_CHALLENGE_TYPE = 4;
            this.LEGENDARY_REPUTATION_CHALLENGE_TYPE = 5;
            this.DANIELA_DEITRICH_CHALLENGE_TYPE = 6;
            this.MOVE_ALONG_CHALLENGE_TYPE = 7;
            this.SERVO_SCARPA_CHALLENGE_TYPE = 8;
            this.VERONICAS_GUILLE_CHALLENGE_TYPE = 9;
            this.VALERI_MIKHAILOV_CHALLENGE_TYPE = 10;
            this.IRON_AND_VELVET_CHALLENGE_TYPE = 11;
            this.ANDRIANA_DONDOLOS_CHALLENGE_TYPE = 12;
            this.WILHELM_DUNST_CHALLENGE_TYPE = 13;
            this.UNSANCTIONED_DUEL_CHALLENGE_TYPE = 17;
            this.AJA_CHALLENGE_TYPE = 18;
            this.DON_CONSTANZO_CHALLENGE_TYPE = 19;
            this.SANJAY_CHALLENGE_TYPE = 22;
            this.WHEN_LEAST_EXPECTED_CHALLENGE_TYPE = 23;
            this.DANILO_CHALLENGE_TYPE = 25;
            this.RATTLE_THE_RIGGING_CHALLENGE_TYPE = 26;
            this.RAVEN_CHALLENGE_TYPE = 27;
            this.NO_MORE_WORDS_CHALLENGE_TYPE = 28;
            this.STAND_YOUR_GROUND_CHALLENGE_TYPE = 29;
            this.CELERITY_CHALLENGE_TYPE = 30;
            this.HONORABLE_CHALLENGE_TYPE = 31;
            this.VALERI_CHALLENGE_TYPE = 32;
            this.COURAGEOUS_CHALLENGE_TYPE = 33;
            this.ARROGANT_CHALLENGE_TYPE = 34;
            this.RAGE_CHALLENGE_TYPE = 35;
            this.KEELHAUL_PIRATE_CHALLENGE_TYPE = 36;
            this.KEELHAUL_CHALLENGE_TYPE = 37;
            this.BOGEYMAN_CHALLENGE_TYPE = 38;

            this.CARD_TOOLTIP_DELAY = 1000;
            this.STOCK_CARD_TOOLTIP_DELAY = 500;

            //User preferences
            this.USER_PREFERENCES_CARD_HOVER_TYPE = 100;
            this.USER_PREFERENCES_AUTO_ACKNOWLEDGE_CARD_REVEALS = 110;
            this.USER_PREFERENCES_DISABLE_HOLIDAY_AMBIANCE = 120;
            this.USER_PREFERENCES_DUEL_DISPLAY_STYLE = 130;
            this.USER_PREFERENCES_CARD_DISPLAY_STYLE = 140;

            //Card conditions
            this.ADVERSARY_OF_YEVGENI = 'Adversary of Yevgeni';
            this.CRYSTAL_EYE_TARGET = 'Crystal Eye Target';
            this.CATS_EMBARGO_TARGET = "Cat's Embargo Target";
            this.MARYAM_BENU_PLEROMA_ABILITY_USED = 'Maryam Benu Pleroma Ability Used';
            this.CARMELLA_ABILITY_USED = 'Carmella Ability Used';
            this.SILVER_SPINE_ABILITY_USED = 'Silver Spine Ability Used';
            this.INDOMITABLE_WILL_CONDITION = 'Indomitable Will Condition';
            this.CONTEMPT_AND_HATRED_CONDITION = 'Influence Reduced by Contempt and Hatred';
            this.GIACINTO_INFLUENCE_REDUCTION_CONDITION = 'Influence Reduced by Giacinto';
            this.SEADOG_INFLUENCE_REDUCTION_CONDITION = 'Influence Reduced by Mikael Smitski';
            this.AURORA_INFLUENCE_REDUCTION_CONDITION = 'Influence Reduced by Aurora';
            this.MONSIGNOR_INFLUENCE_CAP_CONDITION = 'Influence Capped by Monsignor Bascalle';
            this.SOLINE_EL_GATO_CONDITION = 'Finesse Modified by Soline el Gato';
            this.TOMOE_SANGO_CONDITION = 'Finesse Modified by Tomoe Sango';
            this.EPEE_SANGLANTE_CONDITION = 'Influence Modified by Épée Sanglante';
            this.FORGED_FOR_BATTLE_CONDITION = 'Finesse Modified by Forged for Battle';
            this.ADRIFT_IN_THE_WIND_CONDITION = 'Finesse Modified by Adrift in the Wind';
            this.BLOODBOND_CREW_CAP_CONDITION = 'Crew Cap Modified by Il Taglio che Lega';
            this.HARPOON_CONDITION = 'Harpooned (-1 Finesse; cannot swap or move)';
            this.LODESTONE_CONDITION = 'Lodestone (opponents cannot move Home)';
            this.SHACKLES_CONDITION = 'Shackled (cannot move)';
            this.FATES_SILENCE_CONDITION = "Fate's Silence (text box blank)";
            this.CHALLENGER = 'Challenger';
            this.DEFENDER = 'Defender';

            //Global array containing cached properties of all the cards this page has had access to
            this.cardProperties = {};
            this.logCardCache = {};

            //City location selection
            this.numberOfCityLocationsSelectable = 0;
            this.numberOfCardsSelectable = 0;
            this.selectedCityLocations = [];
            this.selectedCards = [];
            this.clientStateArgs = {};

            //Connect handlers for the city locations
            this.connects = [];

            this.deckPickerGroup = 0;
            this.inDuel = false;
            this.duelRound = 0;
            this._duelPanelCollapsed = false;

            this.log_span_num = 0;
        },

        format_string_recursive_with_injection: function (log, args) 
        {
            if (args) {
                // WHY also scan arrays: multi-card log notifies pass cards[] (gamble
                // reveal, Otto/Gustavo reveals). Old code skipped Array.isArray so
                // logCardCache never got those objects and text tooltips fell back.
                const cacheCard = (item) => {
                    if (item && typeof item === 'object' && !Array.isArray(item) && item.id && item.type && !this.logCardCache[item.id]) {
                        this.logCardCache[item.id] = item;
                    }
                };
                for (const key in args) {
                    const val = args[key];
                    if (Array.isArray(val)) {
                        for (const item of val) {
                            cacheCard(item);
                        }
                    } else {
                        cacheCard(val);
                    }
                }
            }
            var result = this.format_string_recursive_original(log, args);
            return this.logInject(result);
        },

        logInject: function (log_entry) {
            // Current format: [card_id:card_type:card_name(image_path)]
            const typed_regex = /\[(\d+?):([^:\[\]]+?):([^\[\]]+?)\(([^()]+?)\)\]/g;
            const typed_matches = log_entry.matchAll(typed_regex);
            for (let card of typed_matches) 
            {
                const cardId = card[1];
                const cardType = card[2];
                const cardName = card[3];
                const cardImage = card[4];
                const cardSpan = this.getHTMLForLog(cardId, cardName, cardImage, 'card', cardType);
                log_entry = log_entry.replace(card[0], cardSpan);
            }

            // Legacy format: [card_id:card_name(image_path)]
            const id_regex = /\[([^:\[\]]+?):([^\[\]]+?)\(([^()]+?)\)\]/g;
            const id_matches = log_entry.matchAll(id_regex);
            for (let card of id_matches) 
            {
                const cardId = card[1];
                const cardName = card[2];
                const cardImage = card[3];
                const cardSpan = this.getHTMLForLog(cardId, cardName, cardImage, 'card');
                log_entry = log_entry.replace(card[0], cardSpan);
            }

            // Legacy format: [card_name(image_path)]
            const old_regex = /\[([^\[\]]+?)\(([^()]+?)\)\]/g;
            const old_matches = log_entry.matchAll(old_regex);
            for (let card of old_matches) 
            {
                const cardName = card[1];
                const cardImage = card[2];
                const cardSpan = this.getHTMLForLog(null, cardName, cardImage, 'card');
                log_entry = log_entry.replace(card[0], cardSpan);
            }
            return log_entry;
        },

        getHTMLForLog: function (cardId, cardName, cardImage, type, cardType) 
        {
            switch(type) 
            {
                case 'card':
                    this.log_span_num++;
                    const item_type = '_7sfs-card_tt';
                    let dataAttrs = `image="${cardImage}"`;
                    if (cardId) {
                        dataAttrs += ` data-card-id="${cardId}"`;
                        const cardData = this.cardProperties[cardId];
                        if (cardData && !this.logCardCache[cardId]) {
                            this.logCardCache[cardId] = Object.assign({}, cardData);
                        }
                    }
                    if (cardType) {
                        dataAttrs += ` data-card-type="${cardType}"`;
                    }
                    return `<span id="${this.log_span_num}_${item_type}" ${dataAttrs} class="${item_type} _7sfs-log_tooltip"><strong>${_(cardName)}</strong></span>`;
            }
        },        

        addTooltipsToLog: function() 
        {
            const item_elements = dojo.query('._7sfs-log_tooltip:not(.tt_processed)');
            Array.from(item_elements).forEach(ele => {
                const ele_id = ele.id;
                ele.classList.add('tt_processed');
                if (ele.classList.contains('_7sfs-card_tt')) 
                {
                    const cardImage = ele.getAttribute('image');
                    const cardId = ele.getAttribute('data-card-id');
                    const cardType = ele.getAttribute('data-card-type');

                    if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
                        const card = cardId 
                            ? (this.cardProperties[cardId] ?? this.logCardCache[cardId]) 
                            : null;
                        const type = card?.type ?? cardType;
                        if (type) {
                            if (card) {
                                if (type === 'Character') { this.createTextTooltipForCharacter(card, ele_id); return; }
                                if (type === 'Scheme') { this.createTextTooltipForScheme(card, ele_id); return; }
                                if (type === 'Attachment') { this.createTextTooltipForAttachment(card, ele_id); return; }
                                if (type === 'Risk') { this.createTextTooltipForRisk(card, ele_id); return; }
                            } else {
                                const cardName = ele.querySelector('strong')?.textContent ?? '';
                                const html = `<div class='_7sfs-basic-tooltip'>${cardName} (${type})</div>`;
                                this.addTippyTooltip(ele_id, html, this.CARD_TOOLTIP_DELAY);
                                return;
                            }
                        }
                    }

                    this.addTippyTooltip( ele_id, `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(cardImage) + cardImage}" />`, this.CARD_TOOLTIP_DELAY);
                }
            });
        },
    });      
});
