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
return declare('seventhseacityoffivesails.setup', null, {

    setup: function( gamedatas )
    {
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', this.mainBoardhtml);

        // WHY: Holiday mixin (Holiday.js) — seasonal classes before city tooltips / cards.
        this.setupHolidayClasses();

        // WHY: Pref 140 "Card Display Type" — Full Card mode applies to all in-play
        // ._7sfs-card elements (not ._7sfs-scheme) via a body class before cards mount.
        if (this.isFullCardDisplay()) {
            dojo.addClass(document.body, '_7sfs-full-card-display');
        }

        debug( "Starting game setup" );
        debug( "gamedatas", gamedatas );

        // WHY: createCharacterCard restores Challenger/Defender chips early; challenge-type
        // icon needs this before city/home cards are built. inDuel early so we skip
        // challenge-type chips on mid-duel refresh (duel table shows the type instead).
        if (gamedatas.challengeStat) {
            this.challengeStat = gamedatas.challengeStat;
        }
        if (gamedatas.inDuel) {
            this.inDuel = true;
        }

        // Initialize Tippy.js (processes any queued tooltips once tippy is loaded)
        this.initTippy();

        // Create the animation manager for card animations
        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });

        // Remove city sections that are not used
        const playerCount = Object.keys(gamedatas.players).length;
        if (playerCount < 4) {
            dojo.destroy('city-governors-garden');
        }
        if (playerCount < 3) {
            dojo.destroy('city-oles-inn');
        }

        // City Discard Pile
        dojo.style($('city-discard'), 'cursor', 'zoom-in');
        dojo.connect($('city-discard'), 'onclick', this, 'onCityDiscardClicked');

        // City Locker Pile
        dojo.style($('city-locker'), 'cursor', 'zoom-in');
        dojo.connect($('city-locker'), 'onclick', this, 'onCityLockerClicked');

        // Set up the city tooltips
        if (playerCount >= 3)
        {
            this.addTippyTooltip( 'oles-inn-image', `<div class='_7sfs-basic-tooltip'>${_("Ole's Inn.  If you control this, you can draw a card as an action.")}</div>` );
        }
        this.addTippyTooltip( 'dock-image', `<div class='_7sfs-basic-tooltip'>${_('The City Docks')}</div>` );
        this.addTippyTooltip( 'forum-image', `<div class='_7sfs-basic-tooltip'>${_('The City Forum')}</div>` );
        this.addTippyTooltip( 'bazaar-image', `<div class='_7sfs-basic-tooltip'>${_('The Grand Bazaar')}</div>` );
        if (playerCount >= 4)
        {
            this.addTippyTooltip( 'garden-image', `<div class='_7sfs-basic-tooltip'>${_("Governor's Garden.  If you control this, you can draw a card as an action.")}</div>` );
        }
    
        this.addTippyTooltip( 'city-discard', `<div class='_7sfs-basic-tooltip'>${_('City Discard Pile')}</div>` );
        this.addTippyTooltip( 'city-locker', `<div class='_7sfs-basic-tooltip'>${_('City Locker Pile')}</div>` );
        this.addTippyTooltip( 'day-indicator', `<div class='_7sfs-basic-tooltip'>${_('The Current Day')}</div>` );
        this.addTippyTooltip( 'city-day-phase', `<div class='_7sfs-basic-tooltip'>${_('The Current Phase of the Day')}</div>` );
        // WHY: After unused locations (Ole's / Garden) are destroyed so holiday
        // ambience only seeds sides that remain for this player count.
        this.setupHolidayFeatures();
        this.addTippyTooltipToClass('_7sfs-city-renown-chip', `<div class='_7sfs-basic-tooltip'>${_('Current Renown on this City Location')}</div>` );

        //Update the day
        if (gamedatas.day > 0) {
            $('day-indicator').innerHTML = gamedatas.day;
            dojo.style('day-indicator', 'display', 'block');
        }

        //Update the game phase indicator            
        if (gamedatas.turnPhase > 0) {
            switch (gamedatas.turnPhase) {
                case 1: $('city-day-phase').innerHTML = _('Dawn'); break;
                case 2: $('city-day-phase').innerHTML = _('Planning'); break;
                case 3: $('city-day-phase').innerHTML = _('High Drama'); break;
                case 4: $('city-day-phase').innerHTML = _('Plunder'); break;
                case 5: $('city-day-phase').innerHTML = _('Dusk'); break;
            }

            dojo.style('city-day-phase-row', 'display', 'flex');
        }

        // Setting up player home boards
        for( const playerId in gamedatas.players )
        {
            const player = gamedatas.players[playerId];

            dojo.style( `player_score_${playerId}`, 'display', 'none' );

            // Override the score with the renown
            this.getPlayerPanelElement(playerId).innerHTML = this.format_block( 'jstpl_player_board', {
                id: playerId,
                renown: player.score,
                crewcap: player.leader?.modifiedCrewCap ?? '',
                panache: player.leader?.modifiedPanache ?? '',
                handCount: player.handCount,
                faction: player.leader?.faction.toLowerCase() ?? '',
                turnOrder: player.turn_order ?? '',
            });
            this.addTippyTooltip( `${playerId}-score-renown`, `<div class='_7sfs-basic-tooltip'>${_('Current Renown')}</div>` );
            this.addTippyTooltip( `${playerId}-score-crewcap`, `<div class='_7sfs-basic-tooltip'>${_('Current Crew Cap')}</div>` );
            this.addTippyTooltip( `${playerId}-score-panache`, `<div class='_7sfs-basic-tooltip'>${_('Current Panache')}</div>` );
            this.addTippyTooltip( `${playerId}-score-hand-count`, `<div class='_7sfs-basic-tooltip'>${_('Number of cards in Faction Hand')}</div>` );

            if (Object.keys(gamedatas.players).length > 2) {
                this.addTippyTooltip( `${playerId}-score-turn-order`, `<div class='_7sfs-basic-tooltip'>${_('Player Turn Order')}</div>` );
            } else {
                dojo.style(`${playerId}-score-turn-order`, 'display', 'none');
            }

            // WHY: Gate on leader, not homeCards.length. Homes are created when a
            // leader is played (notif_playLeader); homeCards can be empty while
            // leaders are in the city (and schemes should still be home, but a
            // desync must not skip the board). Empty homeCards + firstPlayer set
            // used to crash dojo.addClass on a missing `${id}-first-player` node.
            if (player.leader) {
                // Home
                this.createHome(playerId, player.color, player.leader);

                //Fishing for what is currently called overall_player_board_${playerId}
                const element = this.bga.playerPanels.getElement(playerId).parentElement.parentElement.parentElement;
                element.classList.add(`_7sfs-home-${player.leader.faction.toLowerCase()}`);
                dojo.addClass( `${playerId}-score-seal`, `_7sfs-seal-score _7sfs-seal-${player.leader.faction.toLowerCase()}-score` );

                // Discard Pile
                dojo.style(`${playerId}-discard`, 'cursor', 'zoom-in');
                dojo.connect($(`${playerId}-discard`), 'onclick', this, 'onPlayerDiscardClicked');

                // Locker Pile
                dojo.style(`${playerId}-locker`, 'cursor', 'zoom-in');
                dojo.connect($(`${playerId}-locker`), 'onclick', this, 'onPlayerLockerClicked');

                $(`${playerId}-home-anchor`).setAttribute('data-location', this.LOCATION_PLAYER_HOME);                
            }

            const playerInfo = this.gamedatas.players[playerId];

            //Pull the home cards out of the gamedatas that are for this player.  homecards are an array that is indexed
            let homeCards = gamedatas.homeCards.filter((card) => card.controllerId === parseInt(playerId));

            //Display the scheme first
            const scheme = homeCards.find((card) => card.type === 'Scheme');
            if (scheme)
            {
                homeCards = homeCards.filter((card) => card.type !== 'Scheme');
                const divId = `${playerId}-${scheme.id}`;
                this.createSchemeCard(divId, scheme, playerId + '-scheme-anchor');
            }

            //Get all the attachments in home cards and and equip them to the controlling card
            homeCards = this.moveAttachmentsToCharacters(homeCards);
        
            //Display the leader next
            const leader = homeCards.find((card) => card.traits.includes('Leader'));
            if (leader)
            {
                homeCards = homeCards.filter((card) => ! card.traits.includes('Leader'));
                const divId = `${playerId}-${leader.id}`;
                // WHY: do not pass this.inDuel — that flag is only for duel-table actor
                // copies (placement 'first' into a cell). Board home cards must use
                // default 'before' the home-anchor or they nest inside the 5px endcap
                // and render outside the home container. Challenge-type chip skip
                // already gates on this.inDuel inside createCharacterCard.
                this.createCharacterCard(divId, playerInfo.color, leader, playerId + '-home-anchor');
            }

            //Display the rest of the cards
            homeCards.forEach((card, index) =>
            {
                const divId = this.createCardId(card, this.LOCATION_PLAYER_HOME);
                const location = this.getTargetElementForLocation(this.LOCATION_PLAYER_HOME, playerId);
                this.createCard(divId, card, location);
            });
    
        }

        // Display the first player marker if there is one
        if (gamedatas.firstPlayer) {
            // WHY: Home marker only exists after createHome (leader present). Score
            // seal marker is always in jstpl_player_board. Guard each independently
            // so a missing home board cannot abort the rest of setup.
            const homeFp = $(`${gamedatas.firstPlayer}-first-player`);
            if (homeFp) {
                dojo.addClass(homeFp, '_7sfs-first-player-home');
                this.addTippyTooltipToClass('_7sfs-first-player-home', `<div class='_7sfs-basic-tooltip'>${_('First Player')}</div>` );
            }

            const scoreFp = $(`${gamedatas.firstPlayer}-score-seal-first-player`);
            if (scoreFp) {
                dojo.removeClass(scoreFp, '_7sfs-first-player-hidden');
                dojo.addClass(scoreFp, '_7sfs-first-player-score');
                this.addTippyTooltipToClass('_7sfs-first-player-score', `<div class='_7sfs-basic-tooltip'>${_('First Player')}</div>` );
            }

            if (Object.keys(gamedatas.players).length > 2) {
                const turnOrder = $(`${gamedatas.firstPlayer}-score-turn-order`);
                if (turnOrder) {
                    dojo.style(turnOrder, 'display', 'none');
                }
            }
        }

        // Set up Ole's inn
        gamedatas.oleCards = this.moveAttachmentsToCharacters(gamedatas.oleCards);
        gamedatas.oleCards = this.orderCardsInLocation(gamedatas.oleCards);
        for( const index in gamedatas.oleCards )
        {
            const card = gamedatas.oleCards[index];
            const cardId = this.createCardId(card, this.LOCATION_CITY_OLES_INN);
            const target = this.getTargetElementForLocation(this.LOCATION_CITY_OLES_INN, card.controllerId);
            this.createCard(cardId, card, target);
        }
        if (gamedatas.locationReknown[this.LOCATION_CITY_OLES_INN] != null) {
            $('oles-inn-reknown').innerHTML = gamedatas.locationReknown[this.LOCATION_CITY_OLES_INN];
            $('oles-inn-image').setAttribute('data-location', this.LOCATION_CITY_OLES_INN);            
            this.displayLocationControlChip(this.LOCATION_CITY_OLES_INN);
        }
    
        // Set up The Docks
        gamedatas.dockCards = this.moveAttachmentsToCharacters(gamedatas.dockCards);
        gamedatas.dockCards = this.orderCardsInLocation(gamedatas.dockCards);
        for( const index in gamedatas.dockCards )
        {
            const card = gamedatas.dockCards[index];
            const cardId = this.createCardId(card, this.LOCATION_CITY_DOCKS);
            const target = this.getTargetElementForLocation(this.LOCATION_CITY_DOCKS, card.controllerId);
            this.createCard(cardId, card, target);
        }
        $('dock-reknown').innerHTML = gamedatas.locationReknown[this.LOCATION_CITY_DOCKS];
        $('dock-image').setAttribute('data-location', this.LOCATION_CITY_DOCKS);
        this.displayLocationControlChip(this.LOCATION_CITY_DOCKS);

        // Set up The Forum
        gamedatas.forumCards = this.moveAttachmentsToCharacters(gamedatas.forumCards);
        gamedatas.forumCards = this.orderCardsInLocation(gamedatas.forumCards);
        for( const index in gamedatas.forumCards )
        {
            const card = gamedatas.forumCards[index];
            const cardId = this.createCardId(card, this.LOCATION_CITY_FORUM);
            const target = this.getTargetElementForLocation(this.LOCATION_CITY_FORUM, card.controllerId);
            this.createCard(cardId, card, target);
        }
        $('forum-reknown').innerHTML = gamedatas.locationReknown[this.LOCATION_CITY_FORUM];
        $('forum-image').setAttribute('data-location', this.LOCATION_CITY_FORUM);
        this.displayLocationControlChip(this.LOCATION_CITY_FORUM);

        if (gamedatas.forumInterveneList && gamedatas.forumInterveneList.length > 0) {
            this.displayForumInterveneList(gamedatas.forumInterveneList);
        }

        if (gamedatas.motionToDelayLocation) {
            this.displayMotionToDelayLabel(gamedatas.motionToDelayLocation);
        }
            
        // Set up cards in the bazaar
        gamedatas.bazaarCards = this.moveAttachmentsToCharacters(gamedatas.bazaarCards);
        gamedatas.bazaarCards = this.orderCardsInLocation(gamedatas.bazaarCards);
        for( const index in gamedatas.bazaarCards )
        {
            const card = gamedatas.bazaarCards[index];
            const cardId = this.createCardId(card, this.LOCATION_CITY_BAZAAR);
            const target = this.getTargetElementForLocation(this.LOCATION_CITY_BAZAAR, card.controllerId);
            this.createCard(cardId, card, target);
        }
        $('bazaar-reknown').innerHTML = gamedatas.locationReknown[this.LOCATION_CITY_BAZAAR];
        $('bazaar-image').setAttribute('data-location', this.LOCATION_CITY_BAZAAR);
        this.displayLocationControlChip(this.LOCATION_CITY_BAZAAR);

        // Set up cards in the governors garden
        gamedatas.gardenCards = this.moveAttachmentsToCharacters(gamedatas.gardenCards);
        gamedatas.gardenCards = this.orderCardsInLocation(gamedatas.gardenCards);
        for( const index in gamedatas.gardenCards )
        {
            const card = gamedatas.gardenCards[index];
            const cardId = `garden-${card.id}`;
            const target = this.getTargetElementForLocation(this.LOCATION_CITY_GOVERNORS_GARDEN, card.controllerId);
            this.createCard(cardId, card, target);
        }
        if (gamedatas.locationReknown[this.LOCATION_CITY_GOVERNORS_GARDEN] != null) {
            $('garden-reknown').innerHTML = gamedatas.locationReknown[this.LOCATION_CITY_GOVERNORS_GARDEN];
            $('garden-image').setAttribute('data-location', this.LOCATION_CITY_GOVERNORS_GARDEN);
            this.displayLocationControlChip(this.LOCATION_CITY_GOVERNORS_GARDEN);
        }

        // WHY: After all city images have data-location so getCityLocationElement finds them.
        if (gamedatas.locationInfluenceTotals) {
            this.displayLocationInfluenceTotals(gamedatas.locationInfluenceTotals);
        }

        if (gamedatas.sirensScreamUsedList && gamedatas.sirensScreamUsedList.usedList.length > 0) {
            this.displaySirensScreamUsedList(gamedatas.sirensScreamUsedList.cardId, gamedatas.sirensScreamUsedList.usedList);
        }

        if (gamedatas.crabsInABucketUsedList && gamedatas.crabsInABucketUsedList.usedList.length > 0) {
            this.displayCrabsInABucketUsedList(gamedatas.crabsInABucketUsedList.cardId, gamedatas.crabsInABucketUsedList.usedList);
        }

        if (gamedatas.earlyMorningArrangementsUsedList && gamedatas.earlyMorningArrangementsUsedList.usedList.length > 0) {
            this.displayEarlyMorningArrangementsUsedList(gamedatas.earlyMorningArrangementsUsedList.cardId, gamedatas.earlyMorningArrangementsUsedList.usedList);
        }

        if (gamedatas.locationActionUsedLists) {
            gamedatas.locationActionUsedLists.forEach((entry) => {
                this.displayLocationActionUsedList(entry.actionId, entry.locationName, entry.usedList);
            });
        }

        if (gamedatas.catsEmbargoData) {
            this.displayCatsEmbargoCardName(gamedatas.catsEmbargoData.cardId, gamedatas.catsEmbargoData.embargoedCardName);
        }

        // Create Approach deck (1.5x scaled)
        const approachDeckCardWidth = Math.round(this.wholeCardWidth * 1.5);
        const approachDeckCardHeight = Math.round(this.wholeCardHeight * 1.5);
        this.approachDeck = new ebg.stock();
        this.approachDeck.create( this, $('approachDeck'), approachDeckCardWidth, approachDeckCardHeight ); 
        this.approachDeck.image_items_per_row = 0;
        this.approachDeck.resizeItems(approachDeckCardWidth, approachDeckCardHeight, approachDeckCardWidth, approachDeckCardHeight);
        this.approachDeck.onItemCreate = dojo.hitch( this, 'setupNewStockCard' ); 
        this.approachDeck.setSelectionAppearance( 'class' )
        dojo.connect( this.approachDeck, 'onChangeSelection', this, 'onApproachCardClicked' );
        // WHY: Sort schemes first before insert so DOM order matches the
        // ebg.stock weight / mobile flex CSS order (see setupNewStockCard).
        // Desktop absolute layout already sorted by weight; mobile flex uses DOM.
        gamedatas.approachDeck.sort((a, b) => {
            const weightA = (a.type === 'Scheme' || a.type === 'Attachment') ? 1 : 2;
            const weightB = (b.type === 'Scheme' || b.type === 'Attachment') ? 1 : 2;
            if (weightA !== weightB) return weightA - weightB;
            return a.id - b.id;
        });
        // For each card in the approach deck, create a stock item
        gamedatas.approachDeck.forEach((card) => {
            this.addCardToDeck(this.approachDeck, card);

            //Check for any special conditions where a token has to be displayed
            if (card.conditions.includes(this.CRYSTAL_EYE_TARGET)) {
                const div = this.approachDeck.getItemDivId(card.id);
                const id = `${card.id}_crystal_eye_target`;
                dojo.place( this.format_block( 'jstpl_generic_chip', {
                    id: id,
                    class: '_7sfs-crystal-eye-target-chip',
                }),  div, 'last');
                this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Chosen Target for Crystal Eye")}</div>` );
            }

        });
        this.approachDeck.setSelectionMode(0);
        dojo.addClass('approachDeck-container', '_7sfs-dimmed');

        // Create CardManager for faction hand cards. The same manager is reused
        // if we later swap the stock type on resize across the mobile breakpoint
        // (see swapFactionHandStockIfNeeded in Utilities.js) — card divs it tracks
        // get moved between stocks rather than recreated.
        this.factionHandManager = new CardManager(this, {
            getId: (card) => `factionhand-card-${card.id}`,
            animationManager: this.isFactionHandMobile() ? undefined : this.animationManager,
        });

        this.factionHand = this.createFactionHandStock();
        this.factionHandIsMobile = this.isFactionHandMobile();

        // Add initial cards
        gamedatas.factionHand.forEach((card) => {
            this.cardProperties[card.id] = card;
            this.factionHand.addCard(card);
            
            // Apply styling directly since setupDiv callback doesn't work
            this.applyFactionHandCardStyle(card);
            
            // Check for special conditions
            if (card.conditions.includes(this.CATS_EMBARGO_TARGET)) {
                const cardElement = this.factionHand.getCardElement(card);
                if (cardElement) {
                    const id = `${card.id}_cats_embargo_target`;
                    dojo.place(this.format_block('jstpl_generic_chip', {
                        id: id,
                        class: '_7sfs-cats-embargo-target-chip',
                    }), cardElement, 'last');
                    this.addTippyTooltip(id, `<div class='_7sfs-basic-tooltip'>${_("Target for Cat's Embargo")}</div>`);
                }
            }
        });

        this.factionHand.setSelectionMode('none');

        // Show faction hand elements if game is past planningPhaseDraw
        // The hand should remain hidden until after cards have been drawn on day 1
        // On day 2+, the hand should be visible during planningPhase
        const currentState = gamedatas.gamestate?.name || '';
        const currentDay = gamedatas.day || 0;
        
        // States where hand is always hidden
        const alwaysHiddenStates = ['pickDecks', 'buildTable', 'setupTable'];
        // States where hand is hidden only on day 1
        const hiddenOnDay1States = ['planningPhase', 'planningPhaseDraw'];
        
        const isAlwaysHidden = alwaysHiddenStates.some(state => currentState.startsWith(state));
        const isHiddenOnDay1 = hiddenOnDay1States.some(state => currentState.startsWith(state)) && currentDay <= 1;
        const isEarlyState = isAlwaysHidden || isHiddenOnDay1;
        // WHY: Constanzo (_01006) puts a Red Hand Thug in hand during setupTable —
        // if the client refreshes mid-setup, those cards must still be shown even
        // though setupTable is otherwise a hidden-hand state.
        const hasHandCards = gamedatas.factionHand && gamedatas.factionHand.length > 0;
        // WHY: Same as createHome — do not gate on homeCards.length. Empty home
        // (all characters in city / scheme desync) hid the hand after the
        // firstPlayer null fix unblocked setup for that table.
        const pastFactionChoose = Object.keys(gamedatas.players).some(
            (pid) => gamedatas.players[pid]?.leader
        );

        if (pastFactionChoose && (!isEarlyState || hasHandCards)) {
            dojo.removeClass('factionHand-placeholder', 'hidden');
        }

        // Setup floating hand behavior
        this.setupFloatingHand();

        this.chooseList = new ebg.stock();
        this.chooseList.create( this, $('chooseList'), Math.round(this.wholeCardWidth * 1.5), Math.round(this.wholeCardHeight * 1.5) ); 
        this.chooseList.image_items_per_row = 0;
        this.chooseList.resizeItems(Math.round(this.wholeCardWidth * 1.5), Math.round(this.wholeCardHeight * 1.5), Math.round(this.wholeCardWidth * 1.5), Math.round(this.wholeCardHeight * 1.5));
        this.chooseList.onItemCreate = dojo.hitch( this, 'setupNewStockCard' ); 
        this.chooseList.setSelectionAppearance( 'class' )
        dojo.connect( this.chooseList, 'onChangeSelection', this, 'onChooseCardClicked' );

        if (gamedatas.inDuel)
        {
            this.inDuel = true;
            this.duelRound = gamedatas.duelRound;

            const firstRound = gamedatas.duelRounds && gamedatas.duelRounds[0];
            this.displayDuelTable(
                gamedatas.challengeStat,
                gamedatas.duelChallengerName || firstRound?.challengerName,
                gamedatas.duelDefenderName || firstRound?.defenderName,
                {
                    challengerId: gamedatas.duelChallengerId || firstRound?.challengerId,
                    defenderId: gamedatas.duelDefenderId || firstRound?.defenderId,
                    challengerThreat: gamedatas.duelChallengerThreat ?? firstRound?.startingChallengerThreat ?? 0,
                    defenderThreat: gamedatas.duelDefenderThreat ?? firstRound?.startingDefenderThreat ?? 0,
                }
            );
            this.placeFactionHandForDuel();

            gamedatas.duelRounds.forEach((round) => {
                this.displayDuelRow(round);
            });
        }

        if (this.isSpectator)
        {
            dojo.addClass('approachDeck-container', 'hidden');
            dojo.addClass('factionHand-placeholder', 'hidden');
        }

        // Setup game notifications to handle (see "setupNotifications" method below)
        this.setupNotifications();

        // Override the format_string_recursive function to inject card image tooltips
        this.format_string_recursive_original = this.format_string_recursive;
        this.format_string_recursive = this.format_string_recursive_with_injection;

        dojo.connect(this.notifqueue, 'addToLog', () => {
            this.addTooltipsToLog();
        });

        this.bga.images.preloadImages([
            'cards/deckpicker/006.jpg', 
            'cards/deckpicker/035.jpg', 
            'cards/deckpicker/062.jpg', 
            'cards/deckpicker/089.jpg', 
            'cards/deckpicker/116.jpg',
            'cards/deckpicker/03001.jpg',
            'cards/deckpicker/03013.jpg',
            'cards/deckpicker/03025.jpg',
            'cards/deckpicker/03037.jpg',
            'cards/deckpicker/03049.jpg'
        ]);

        debug( "Ending game setup" );
    },
})
});