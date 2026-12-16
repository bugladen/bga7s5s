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
    return declare('seventhseacityoffivesails.onleavingstate_cad', null, {

    onLeavingState_cad: function( stateName )
    {
        const methods = {

            'highDramaPhase05DabneyUS01': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Bogeyman': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Monsignor': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Forsythe': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Refuge': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Overcoat': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    if (this.clientStateArgs.locationIds && this.clientStateArgs.locationIds.length > 0) {
                        this.resetCityLocations();
                        this.selectedCityLocations = [];
                        this.numberOfCityLocationsSelectable = 0;
                    }
                    this.clientStateArgs = {};
                }
            },

            'planningPhaseResolveWhenRevealed_05Hacked': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
            },

            'planningPhaseResolveSchemes_05Hacked': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'planningPhaseResolveSchemes_05Bloodbond': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'planningPhaseResolveSchemes_05Bloodpact': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'highDramaPhase05Bloodpact': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
                if (this.clientStateArgs.performerId) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                }
                this.clientStateArgs = {};
            },

            'highDramaPhase05Bloodpact_2': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
                if (this.clientStateArgs.performerId) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                }
                this.clientStateArgs = {};
            },

            'highDramaPhase05Bloodpact_3': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
                if (this.clientStateArgs.performerId) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                }
                this.clientStateArgs = {};
            },

            'planningPhaseResolveSchemes_05Bloodbond_2': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
            },

            'planningPhaseResolveSchemes_05Hung': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'planningPhaseResolveSchemes_05Hung_2': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
            },

            'planningPhaseResolveSchemes_05Rum': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'planningPhaseResolveSchemes_05Rum_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                }
            },

            'planningPhaseResolveSchemes_05William': () => {
                if (this.isCurrentPlayerActive()) {
                    if (this.clientStateArgs.ids && this.clientStateArgs.ids.length > 0) {
                        this.unhighlightCards(this.clientStateArgs.ids);
                    }
                    this.clientStateArgs = {};
                }
            },

            'planningPhaseResolveSchemes_05William_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    if (this.clientStateArgs.characterId) {
                        this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    }
                    this.clientStateArgs = {};
                }
            },

            'planningPhaseResolveSchemes_05William_3': () => {
                if (this.isCurrentPlayerActive()) {
                    if (this.clientStateArgs.ids && this.clientStateArgs.ids.length > 0) {
                        this.unhighlightCards(this.clientStateArgs.ids);
                    }
                    if (this.clientStateArgs.characterId) {
                        this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    }
                    this.clientStateArgs = {};
                }
            },

            'planningPhaseResolveSchemes_05William_4': () => {
                if (this.isCurrentPlayerActive()) {
                    if (this.clientStateArgs.performerId) {
                        this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    }
                    if (this.clientStateArgs.chosenAttachmentId) {
                        const card = this.cardProperties[this.clientStateArgs.chosenAttachmentId];
                        if (card) {
                            const image = $(`${card.divId}_image`);
                            dojo.removeClass(image, '_7sfs-chosen');
                            const costDiv = $(`${card.divId}_wealth_cost`);
                            if (costDiv) {
                                costDiv.innerHTML = card.wealthCost;
                                dojo.removeClass(costDiv, '_7sfs-discounted-wealth-cost');
                            }
                        }
                    }
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05William': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05William_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    if (this.clientStateArgs.attachmentId) {
                        this.unhighlightCards([this.clientStateArgs.attachmentId]);
                    }
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Corncob': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    dojo.addClass('choose_container', 'hidden');
                    dojo.addClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    this.chooseList.setSelectionMode(0);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Corncob_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Corncob_3': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.getCards().forEach((card) => {
                        const cardElement = this.factionHand.getCardElement(card);
                        if (cardElement && dojo.hasClass(cardElement, '_7sfs-unselectable')) {
                            dojo.removeClass(cardElement, '_7sfs-unselectable');
                            dojo.destroy(`${cardElement.id}_wealth_cost`);
                        }
                    });
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Rum': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    dojo.addClass('choose_container', 'hidden');
                    dojo.addClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    this.chooseList.setSelectionMode(0);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Rum_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.getCards().forEach((card) => {
                        const cardElement = this.factionHand.getCardElement(card);
                        if (cardElement && dojo.hasClass(cardElement, '_7sfs-unselectable')) {
                            dojo.removeClass(cardElement, '_7sfs-unselectable');
                            dojo.destroy(`${cardElement.id}_wealth_cost`);
                        }
                    });
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Vulture': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Retainer': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Retainer_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    if (this.clientStateArgs.diplomatId) {
                        const diplomatCard = this.cardProperties[this.clientStateArgs.diplomatId];
                        if (diplomatCard) {
                            dojo.removeClass($(`${diplomatCard.divId}_image`), '_7sfs-chosen');
                        }
                    }
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Sawbonesa': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Sawbonesa_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    if (this.clientStateArgs.sourceId) {
                        const sourceCard = this.cardProperties[this.clientStateArgs.sourceId];
                        if (sourceCard) {
                            dojo.removeClass($(`${sourceCard.divId}_image`), '_7sfs-chosen');
                        }
                    }
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Sawbonesb': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    dojo.addClass('choose_container', 'hidden');
                    dojo.addClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    this.chooseList.setSelectionMode(0);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Quack': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Quack_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    if (this.clientStateArgs.targetId) {
                        this.unhighlightCards([this.clientStateArgs.targetId]);
                    }
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    dojo.addClass('choose_container', 'hidden');
                    dojo.addClass('chooseList', 'hidden');
                    this.chooseList.removeAll();
                    this.chooseList.setSelectionMode(0);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Serenissima_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'duelChooseTechnique_05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                }
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Serenissima leaving.
            'highDramaChallengeActionResolveTechnique_05Serenissima': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                }
            },

            'duelChooseTechnique_05Pocketknife': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                }
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Pocketknife leaving.
            'highDramaChallengeActionResolveTechnique_05Pocketknife': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                }
            },

            'duelResolveManeuver_05Montoya': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                }
            },

            'duelResolveManeuver_05Stash': () => {
            },

            'duelResolveManeuver_05Stash_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Teens': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Shakedown': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Gasp': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Cornered': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Cornered_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.resetCityLocations();
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05RedTape': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05RedTape_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05RedTape_3': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Teens_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Teens_3': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Teens_4': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.getCards().forEach((card) => {
                        const cardElement = this.factionHand.getCardElement(card);
                        if (cardElement && dojo.hasClass(cardElement, '_7sfs-unselectable')) {
                            dojo.removeClass(cardElement, '_7sfs-unselectable');
                            dojo.destroy(`${cardElement.id}_wealth_cost`);
                        }
                    });
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.characterId);
                    this.clientStateArgs = {};
                }
            },

            'duelChooseTechnique_05Cooper': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'duelChooseTechnique_05Cooper41': () => {
                if (this.isCurrentPlayerActive())
                {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandya': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandya_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandyb': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandyv2a': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandyv2a_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandyv2b': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandyv2b_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.resetCityLocations();
                    this.selectedCityLocations = [];
                    this.numberOfCityLocationsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandy43a': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCards(this.clientStateArgs.ids);
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.numberOfCardsSelectable = 0;
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandy43b': () => {
                if (this.isCurrentPlayerActive()) {
                    this.factionHand.setSelectionMode('none');
                    $('faction_hand_info').innerHTML = '';
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'highDramaPhase05Dandy43b_2': () => {
                if (this.isCurrentPlayerActive()) {
                    this.unhighlightCharacterChosen(this.clientStateArgs.performerId);
                    this.clientStateArgs = {};
                }
            },

            'setupTable_05Gary': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
            },
            'setupTable_05Gary_2': () => {
                dojo.addClass('choose_container', 'hidden');
                dojo.addClass('chooseList', 'hidden');
                this.chooseList.removeAll();
            },

        };

        if (methods[stateName])
            methods[stateName]();
    },

})
});
