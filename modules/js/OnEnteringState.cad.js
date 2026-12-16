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
    return declare('seventhseacityoffivesails.onenteringstate_cad', null, {

    onEnteringState_cad: function( stateName, args )
    {
        const methods = {

            // WHY: PTv0.5.1 target-first (cost left of •) — pick opposing non-Leader at adjacent City.
            'highDramaPhase05DabneyUS01': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: City Action — pick opposing wounded at Il Ragno's location.
            'highDramaPhase05Bogeyman': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Covert Action — pick enemy Sorcerer/Academic/Zealot anywhere (not already here).
            'highDramaPhase05Monsignor': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Forsythe': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            // WHY: Destinations may include Player Home — use Home endcap like 03055, not city-only selectable.
            'highDramaPhase05Refuge': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        if (locationId == this.LOCATION_PLAYER_HOME) {
                            this.makeHomeEndcapMarkerSelectable();
                        } else {
                            const imageElement = this.getCityLocationElement(locationId);
                            this.makeCityLocationSelectable(imageElement);
                        }
                    });
                }
            },

            'highDramaPhase05Overcoat': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    if (this.clientStateArgs.locationIds.length > 0) {
                        this.numberOfCityLocationsSelectable = 1;
                        this.selectedCityLocations = [];
                        this.clientStateArgs.locationIds.forEach((locationId) => {
                            const imageElement = this.getCityLocationElement(locationId);
                            this.makeCityLocationSelectable(imageElement);
                        });
                    }
                }
            },

            'planningPhaseResolveSchemes_05William': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'planningPhaseResolveSchemes_05William_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });

                    if (args.args.args.characterId) {
                        this.highlightCharacterChosen(args.args.args.characterId);
                        this.clientStateArgs.characterId = args.args.args.characterId;
                    }
                }
            },

            'planningPhaseResolveSchemes_05William_3': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);

                    if (args.args.args.characterId) {
                        this.highlightCharacterChosen(args.args.args.characterId);
                        this.clientStateArgs.characterId = args.args.args.characterId;
                    }
                }
            },

            // WHY: Prototype CAD — plain strings, no _() (hide from translators).
            // Schemes from Home + opponent lockers arrive as args.cards (not local discard/locker).
            'planningPhaseResolveWhenRevealed_05Hacked': () => {
                if (this.isCurrentPlayerActive()) {
                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    $('choose_container_name').innerHTML = 'Opponent schemes in play or The Locker:';
                    (args.args.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    this.chooseList.setSelectionMode(1);
                }
            },

            'planningPhaseResolveSchemes_05Hacked': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'planningPhaseResolveSchemes_05Bloodbond': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'planningPhaseResolveSchemes_05Bloodpact': () => {
                if (this.isCurrentPlayerActive()) {
                    const locations = this.getListofAvailableCityLocationImages();
                    this.numberOfCityLocationsSelectable = 2;
                    locations.forEach((location) => {
                        this.makeCityLocationSelectable(location);
                    });
                }
            },

            // WHY: Prototype CAD — plain strings, no _() (hide from translators).
            'highDramaPhase05Bloodpact': () => {
                if (this.isCurrentPlayerActive()) {
                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    this.chooseList.removeAll();

                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }

                    this.clientStateArgs.mercenaryIds = (args.args.args.mercenaryIds || []).map(Number);
                    (args.args.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });

                    $('choose_container_name').innerHTML = 'Revealed City Deck Cards';
                    this.chooseList.setSelectionMode(1);
                }
            },

            'highDramaPhase05Bloodpact_2': () => {
                if (this.isCurrentPlayerActive()) {
                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    if (args.args.args.character) {
                        this.addCardToDeck(this.chooseList, args.args.args.character);
                    }
                    $('choose_container_name').innerHTML = 'Chosen Mercenary';
                    this.chooseList.setSelectionMode(0);

                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'highDramaPhase05Bloodpact_3': () => {
                if (this.isCurrentPlayerActive()) {
                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    if (args.args.args.character) {
                        this.addCardToDeck(this.chooseList, args.args.args.character);
                    }
                    $('choose_container_name').innerHTML = 'Chosen Mercenary';
                    this.chooseList.setSelectionMode(0);
                }
            },

            // WHY: Prototype CAD — plain strings, no _() (hide from translators).
            // "Up to three" Thugs — multi-select, Pass always legal (unlike Hung Attire).
            'planningPhaseResolveSchemes_05Bloodbond_2': () => {
                if (this.isCurrentPlayerActive()) {
                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    $('choose_container_name').innerHTML = 'Your Discard Pile';

                    const player = this.gamedatas.players[this.getActivePlayerId()];
                    const ids = (args.args.args.ids || []).map(Number);
                    player.discard.forEach((card) => {
                        if (ids.includes(Number(card.id))) {
                            this.addCardToDeck(this.chooseList, card);
                        }
                    });
                    this.chooseList.setSelectionMode(2);
                }
            },

            'planningPhaseResolveSchemes_05Hung': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            // WHY: Prototype CAD — plain strings, no _() (hide from translators).
            'planningPhaseResolveSchemes_05Hung_2': () => {
                if (this.isCurrentPlayerActive()) {
                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    $('choose_container_name').innerHTML = 'Your Discard Pile';

                    const player = this.gamedatas.players[this.getActivePlayerId()];
                    player.discard.forEach((card) => {
                        if (card.traits && card.traits.includes('Attire')) {
                            this.addCardToDeck(this.chooseList, card);
                        }
                    });
                    this.chooseList.setSelectionMode(1);

                    if (this.chooseList.count() > 0)
                        dojo.addClass('actPass', 'disabled');
                }
            },

            'planningPhaseResolveSchemes_05Rum': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'planningPhaseResolveSchemes_05Rum_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    const chosen = args.args.args.chosenLocation;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                    if (chosen) {
                        const chosenElement = this.getCityLocationElement(chosen);
                        if (chosenElement) {
                            this.markCityLocationAsChosen(chosenElement);
                        }
                    }
                }
            },

            'planningPhaseResolveSchemes_05William_4': () => {
                if (this.isCurrentPlayerActive()) {
                    // WHY: Prototype CAD — plain strings, no _() (hide from translators).
                    // Equip-from-play idiom: highlight city Artifact + performer; hand pays.
                    const statusBarTitle = (args.descriptionmyturn || '').replace('#{cost}', '${cost}');
                    this.bga.statusBar.setTitle(statusBarTitle, {
                        cost: this.format_block('jstpl_status_bar_wealth_cost_chip', {
                            cost: Math.max(0, args.args.args.cost - args.args.args.discount),
                        }),
                    });

                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    const attachmentId = args.args.args.chosenAttachmentId;
                    const attachment = this.cardProperties[attachmentId];
                    if (attachment) {
                        const image = $(`${attachment.divId}_image`);
                        dojo.addClass(image, '_7sfs-chosen');
                        this.clientStateArgs.chosenAttachmentId = attachmentId;

                        const costDiv = $(`${attachment.divId}_wealth_cost`);
                        if (costDiv) {
                            const cost = parseInt(costDiv.innerHTML);
                            let discountedCost = cost - args.args.args.discount;
                            discountedCost = discountedCost < 0 ? 0 : discountedCost;
                            if (discountedCost !== cost) {
                                costDiv.innerHTML = parseInt(discountedCost);
                                dojo.addClass(costDiv, '_7sfs-discounted-wealth-cost');
                            }
                        }
                    }

                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'highDramaPhase05William': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                }
            },

            'highDramaPhase05William_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    if (args.args.args.attachmentId) {
                        this.highlightCardsAsChosen([args.args.args.attachmentId]);
                        this.clientStateArgs.attachmentId = args.args.args.attachmentId;
                    }
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Prototype CAD - plain strings, no _() (hide from translators).
            'highDramaPhase05Corncob': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    (args.args.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    $('choose_container_name').innerHTML = 'Weapons in discard piles:';
                    this.chooseList.setSelectionMode(1);
                }
            },

            'highDramaPhase05Corncob_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    // WHY: Chosen Weapon is still in a discard pile — not on the board to highlight.
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Corncob_3': () => {
                if (this.isCurrentPlayerActive()) {
                    const statusBarTitle = (args.descriptionmyturn || '').replace('#{cost}', '${cost}');
                    this.bga.statusBar.setTitle(statusBarTitle, {
                        cost: this.format_block('jstpl_status_bar_wealth_cost_chip', {
                            cost: Math.max(0, args.args.args.cost - args.args.args.discount),
                        }),
                    });

                    this.highlightCharacterChosen(args.args.args.characterId);
                    this.clientStateArgs.characterId = args.args.args.characterId;

                    const cardId = args.args.args.cardId;
                    const card = this.factionHand.getCards().find(c => c.id === cardId);
                    const cardElement = card ? this.factionHand.getCardElement(card) : null;
                    if (cardElement) {
                        dojo.addClass(cardElement, '_7sfs-unselectable');

                        dojo.place( this.format_block( 'jstpl_hand_wealth_cost_chip', {
                            id: cardElement.id,
                            cost: args.args.args.cost,
                        }), cardElement, "first" );

                        const costDiv = $(`${cardElement.id}_wealth_cost`);
                        const cost = parseInt(costDiv.innerHTML);
                        let discountedCost = cost - args.args.args.discount;
                        discountedCost = discountedCost < 0 ? 0 : discountedCost;
                        if (discountedCost !== cost)
                        {
                            costDiv.innerHTML = parseInt(discountedCost);
                            dojo.addClass(costDiv, '_7sfs-discounted-wealth-cost');
                        }
                    }

                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            // WHY: Prototype CAD — plain strings, no _() (hide from translators).
            'highDramaPhase05Rum': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args._private.args.performerId);
                    this.clientStateArgs.performerId = args.args._private.args.performerId;

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    $('choose_container_name').innerHTML = 'Unique Attachments in Your Faction Deck';

                    (args.args._private.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    this.chooseList.setSelectionMode(1);
                }
            },

            'highDramaPhase05Rum_2': () => {
                if (this.isCurrentPlayerActive()) {
                    const statusBarTitle = (args.descriptionmyturn || '').replace('#{cost}', '${cost}');
                    this.bga.statusBar.setTitle(statusBarTitle, {
                        cost: this.format_block('jstpl_status_bar_wealth_cost_chip', {
                            cost: Math.max(0, args.args.args.cost - args.args.args.discount),
                        }),
                    });

                    this.highlightCharacterChosen(args.args.args.characterId);
                    this.clientStateArgs.characterId = args.args.args.characterId;

                    const cardId = args.args.args.cardId;
                    const card = this.factionHand.getCards().find(c => c.id === cardId);
                    const cardElement = card ? this.factionHand.getCardElement(card) : null;
                    if (cardElement) {
                        dojo.addClass(cardElement, '_7sfs-unselectable');

                        dojo.place( this.format_block( 'jstpl_hand_wealth_cost_chip', {
                            id: cardElement.id,
                            cost: args.args.args.cost,
                        }), cardElement, "first" );

                        const costDiv = $(`${cardElement.id}_wealth_cost`);
                        const cost = parseInt(costDiv.innerHTML);
                        let discountedCost = cost - args.args.args.discount;
                        discountedCost = discountedCost < 0 ? 0 : discountedCost;
                        if (discountedCost !== cost)
                        {
                            costDiv.innerHTML = parseInt(discountedCost);
                            dojo.addClass(costDiv, '_7sfs-discounted-wealth-cost');
                        }
                    }

                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'highDramaPhase05Vulture': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Prototype CAD - plain strings, no _() (hide from translators).
            'highDramaPhase05Retainer': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Retainer_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.diplomatId = args.args.args.diplomatId;

                    const diplomatCard = this.cardProperties[args.args.args.diplomatId];
                    if (diplomatCard) {
                        dojo.addClass($(`${diplomatCard.divId}_image`), '_7sfs-chosen');
                    }

                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'highDramaPhase05Sawbonesa': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Sawbonesa_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.sourceId = args.args.args.sourceId;

                    const sourceCard = this.cardProperties[args.args.args.sourceId];
                    if (sourceCard) {
                        dojo.addClass($(`${sourceCard.divId}_image`), '_7sfs-chosen');
                    }

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Sawbonesb': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    (args.args.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    $('choose_container_name').innerHTML = 'Character in your discard:';
                    this.chooseList.setSelectionMode(1);
                }
            },

            // WHY: Prototype CAD - plain strings, no _() (hide from translators).
            'highDramaPhase05Quack': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Quack_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    if (args.args.args.targetId) {
                        this.highlightCardsAsChosen([args.args.args.targetId]);
                        this.clientStateArgs.targetId = args.args.args.targetId;
                    }
                    $('faction_hand_info').innerHTML = '(1 card(s) to discard)';
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Prototype CAD - plain strings, no _() (hide from translators).
            'highDramaPhase05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    (args.args.args.cards || []).forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    $('choose_container_name').innerHTML = 'Bureaucracy / Discovery in your discard:';
                    this.chooseList.setSelectionMode(1);
                }
            },

            'highDramaPhase05Serenissima_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'duelChooseTechnique_05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Serenissima UI.
            'highDramaChallengeActionResolveTechnique_05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Adversary hand discard (Maya / 04017 / Serenissima shape).
            'duelChooseTechnique_05Pocketknife': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Pocketknife UI.
            'highDramaChallengeActionResolveTechnique_05Pocketknife': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Hand → top of faction deck (01115 / 03036 single-select shape).
            'duelResolveManeuver_05Montoya': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('single');
                }
            },

            // WHY: Attachment name buttons only — no board highlight (01142 / Teens_2 shape).
            'duelResolveManeuver_05Stash': () => {
            },

            // WHY: Owner engages opposing after adversary Decline / no Attachment (03035 ids shape).
            'duelResolveManeuver_05Stash_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Teens': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Covert equip RiskAttachment — same character-chooser trio as 04008 / 05Teens.
            'highDramaPhase05Shakedown': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: City Action Target opposing wounded non-Leader → Home (03020 character-chooser shape).
            'highDramaPhase05Gasp': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: No performer — Action text never says performer. Character then location (04028).
            'highDramaPhase05Cornered': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Cornered_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    (args.args.args.locationIds || []).forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });

                    if (args.args.args.characterId) {
                        const card = this.cardProperties[args.args.args.characterId];
                        const image = $(`${card.divId}_image`);
                        dojo.addClass(image, '_7sfs-chosen');
                        this.clientStateArgs.characterId = args.args.args.characterId;
                    }
                }
            },

            // WHY: Character → hand-owner reveals four → owning player sinks one.
            'highDramaPhase05RedTape': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Target's controller picks exactly four from their own factionHand (03041 shape).
            'highDramaPhase05RedTape_2': () => {
                if (this.isCurrentPlayerActive()) {
                    const needed = args.args.args.cardsToReveal || 4;
                    this.clientStateArgs.cardsToReveal = needed;
                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }
                    if (args.args.args.characterId) {
                        this.highlightCharacterChosen(args.args.args.characterId);
                        this.clientStateArgs.characterId = args.args.args.characterId;
                    }
                    $('faction_hand_info').innerHTML = `(${needed} card(s) to reveal)`;
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'highDramaPhase05RedTape_3': () => {
                dojo.removeClass('choose_container', 'hidden');
                dojo.removeClass('chooseList', 'hidden');

                const playerName = args.args.args.playerName || '';
                (args.args.args.cards || []).forEach((card) => {
                    this.addCardToDeck(this.chooseList, card);
                });

                // WHY: Prototype CAD — plain strings, no _() (hide from translators).
                $('choose_container_name').innerHTML = playerName
                    ? `${playerName}'s Revealed Cards`
                    : 'Revealed Cards';
                this.chooseList.setSelectionMode(1);

                if (this.isCurrentPlayerActive()) {
                    if (args.args.args.performerId) {
                        this.highlightCharacterChosen(args.args.args.performerId);
                        this.clientStateArgs.performerId = args.args.args.performerId;
                    }
                    if (args.args.args.characterId) {
                        this.highlightCharacterChosen(args.args.args.characterId);
                        this.clientStateArgs.characterId = args.args.args.characterId;
                    }
                }
            },

            'highDramaPhase05Teens_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.highlightCharacterChosen(args.args.args.characterId);
                    this.clientStateArgs.characterId = args.args.args.characterId;
                }
            },

            // The destroyed attachment is in a discard pile; pick which of your characters equips it.
            'highDramaPhase05Teens_3': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.clientStateArgs.ids = args.args.args.ids || [];
                    this.highlightCardsAsSelectable(this.clientStateArgs.ids);
                }
            },

            // Equip-from-hand pay (same shape as highDramaPhase04029_2).
            'highDramaPhase05Teens_4': () => {
                if (this.isCurrentPlayerActive()) {
                    const statusBarTitle = (args.descriptionmyturn || '').replace('#{cost}', '${cost}');
                    this.bga.statusBar.setTitle(statusBarTitle, {
                        cost: this.format_block('jstpl_status_bar_wealth_cost_chip', {
                            cost: Math.max(0, args.args.args.cost - args.args.args.discount),
                        }),
                    });

                    this.highlightCharacterChosen(args.args.args.characterId);
                    this.clientStateArgs.characterId = args.args.args.characterId;

                    const cardId = args.args.args.cardId;
                    const card = this.factionHand.getCards().find(c => c.id === cardId);
                    const cardElement = card ? this.factionHand.getCardElement(card) : null;
                    if (cardElement) {
                        dojo.addClass(cardElement, '_7sfs-unselectable');

                        dojo.place( this.format_block( 'jstpl_hand_wealth_cost_chip', {
                            id: cardElement.id,
                            cost: args.args.args.cost,
                        }), cardElement, "first" );

                        const costDiv = $(`${cardElement.id}_wealth_cost`);
                        const cost = parseInt(costDiv.innerHTML);
                        let discountedCost = cost - args.args.args.discount;
                        discountedCost = discountedCost < 0 ? 0 : discountedCost;
                        if (discountedCost !== cost)
                        {
                            costDiv.innerHTML = parseInt(discountedCost);
                            dojo.addClass(costDiv, '_7sfs-discounted-wealth-cost');
                        }
                    }

                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'duelChooseTechnique_05Cooper': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'duelChooseTechnique_05Cooper41': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;

                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            'highDramaPhase05Dandya': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('single');
                }
            },

            'highDramaPhase05Dandya_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'highDramaPhase05Dandyb': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    // WHY: 2 Wealth is one Wealth card, two plain cards, or a Wealth
                    // card plus one plain card. Single-select cannot express that.
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'highDramaPhase05Dandyv2a': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    this.factionHand.setSelectionMode('single');
                }
            },

            'highDramaPhase05Dandyv2a_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            'highDramaPhase05Dandyv2b': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    // WHY: 2 Wealth is one Wealth card, two plain cards, or a Wealth
                    // card plus one plain card. Single-select cannot express that.
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            'highDramaPhase05Dandyv2b_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCityLocationsSelectable = 1;
                    this.selectedCityLocations = [];
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.locationIds = args.args.args.locationIds || [];
                    this.clientStateArgs.locationIds.forEach((locationId) => {
                        const imageElement = this.getCityLocationElement(locationId);
                        this.makeCityLocationSelectable(imageElement);
                    });
                }
            },

            // WHY: Action a — pick Valet when multiple City sites; Engage not paid yet.
            'highDramaPhase05Dandy43a': () => {
                if (this.isCurrentPlayerActive()) {
                    this.numberOfCardsSelectable = 1;
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.ids = args.args.args.ids;
                    this.highlightCardsAsSelectable(args.args.args.ids);
                }
            },

            // WHY: Action c wealth pay — reuses highDramaPhase05Dandy43b state name / id.
            'highDramaPhase05Dandy43b': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    $('faction_hand_info').innerHTML = '(0 Wealth worth of cards selected)';
                    // WHY: 2 Wealth is one Wealth card, two plain cards, or a Wealth
                    // card plus one plain card. Single-select cannot express that.
                    this.factionHand.setSelectionMode('multiple');
                }
            },

            // WHY: Action c step 2 — button pick among Steward / Retainer (Snow White shape).
            'highDramaPhase05Dandy43b_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.highlightCharacterChosen(args.args.args.performerId);
                    this.clientStateArgs.performerId = args.args.args.performerId;
                    this.clientStateArgs.valetOptions = args.args.args.valetOptions || [];
                }
            },

            'setupTable_05Gary': () => {
                if (this.isCurrentPlayerActive()) {
                    dojo.removeClass('choose_container', 'hidden');
                    dojo.removeClass('chooseList', 'hidden');
                    $('choose_container_name').innerHTML = 'Attachments in Your Faction Deck';

                    // WHY: chooseList is a shared stock. A prior state can leave cards
                    // here if its leave handler never ran (reconnect, or a state that
                    // fills the list without clearing it). Leave-time removeAll is not
                    // enough; wipe before painting Rena's setup attachments.
                    this.chooseList.removeAll();
                    args.args._private.args.attachments.forEach((card) => {
                        this.addCardToDeck(this.chooseList, card);
                    });
                    this.chooseList.setSelectionMode(1);
                }
            },
            'setupTable_05Gary_2': () => {
                dojo.removeClass('choose_container', 'hidden');
                dojo.removeClass('chooseList', 'hidden');
                $('choose_container_name').innerHTML = 'Chosen Attachment';

                setTimeout(() => {
                    this.addCardToDeck(this.chooseList, args.args.args.card);
                    this.chooseList.setSelectionMode(0);
                }, 500);
            },

        };

        if (methods[stateName])
            methods[stateName]();
    },

})
});
