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
return declare('seventhseacityoffivesails.utilities', null, {

    // Tippy.js wrapper to replace BGA's addTooltipHtml
    // Stores all tippy instances for cleanup
    _tippyInstances: [],
    
    // Queue for tooltips requested before tippy.js is loaded
    _pendingTooltips: [],
    _pendingTooltipClasses: [],
    _tippyReady: false,

    /**
     * Initialize Tippy.js - call this once tippy is confirmed loaded
     * Processes any queued tooltip requests
     */
    initTippy: function() {
        if (this._tippyReady) return;
        
        // Check that Tippy is loaded (Popper is guaranteed by tippy-loader.js)
        if (typeof window.tippy !== 'function') {
            // Library not ready yet, retry after a short delay
            setTimeout(() => this.initTippy(), 50);
            return;
        }
        
        this._tippyReady = true;
        
        // Process pending individual tooltips
        this._pendingTooltips.forEach(({elementId, html, delay}) => {
            this._createTippyTooltip(elementId, html, delay);
        });
        this._pendingTooltips = [];
        
        // Process pending class tooltips
        this._pendingTooltipClasses.forEach(({cssClass, html, delay}) => {
            this._createTippyTooltipForClass(cssClass, html, delay);
        });
        this._pendingTooltipClasses = [];
    },

    /**
     * Shared Tippy/Popper options so large Hover Text tooltips stay on-screen.
     * WHY strategy fixed + explicit preventOverflow: default tether keeps a wide
     * tippy glued to edge cards, which clips past the viewport on mobile. Fixed
     * + viewport rootBoundary + tether:false lets Popper slide the box fully in.
     * WHY touch hold: default tippy touch:true shows on first tap and steals the
     * click from selectable in-play cards (tooltip on `${divId}_image`, same node
     * as onCardInPlayClicked). Hold = long-press for tooltip, short tap selects.
     */
    _getTippyBaseOptions: function(html, delay) {
        return {
            content: html,
            allowHTML: true,
            delay: [delay, 0],
            interactive: true,
            appendTo: document.body,
            maxWidth: 'none',
            theme: '7sfs',
            placement: 'auto',
            zIndex: 10000,
            // 1000ms is long enough to distinguish from a selection tap, short enough
            // that checking card text on mobile still feels intentional.
            // WHY quadrupled from 250: mobile players were accidentally opening hover
            // text while trying to select cards; longer hold reduces false triggers.
            touch: ['hold', 1000],
            popperOptions: {
                strategy: 'fixed',
                modifiers: [
                    {
                        name: 'preventOverflow',
                        options: {
                            padding: 8,
                            rootBoundary: 'viewport',
                            tether: false,
                            altAxis: true,
                        },
                    },
                    {
                        name: 'flip',
                        options: {
                            padding: 8,
                            rootBoundary: 'viewport',
                        },
                    },
                ],
            },
        };
    },

    /**
     * Internal method to actually create a tippy tooltip
     */
    _createTippyTooltip: function(elementId, html, delay) {
        const element = document.getElementById(elementId);
        if (!element) {
            // Element may have been removed from DOM, silently skip
            return null;
        }

        // Destroy existing tippy on this element if any
        if (element._tippy) {
            element._tippy.destroy();
        }

        const instance = window.tippy(element, this._getTippyBaseOptions(html, delay));

        this._tippyInstances.push(instance);
        return instance;
    },

    /**
     * Internal method to actually create tippy tooltips for a class
     */
    _createTippyTooltipForClass: function(cssClass, html, delay) {
        const elements = document.querySelectorAll('.' + cssClass);
        elements.forEach((element) => {
            // Destroy existing tippy on this element if any
            if (element._tippy) {
                element._tippy.destroy();
            }

            const instance = window.tippy(element, this._getTippyBaseOptions(html, delay));

            this._tippyInstances.push(instance);
        });
    },

    /**
     * Add a tooltip using Tippy.js (replaces this.addTooltipHtml)
     * @param {string} elementId - The ID of the element to attach the tooltip to
     * @param {string} html - The HTML content for the tooltip
     * @param {number} delay - Optional delay in ms before showing (default: 200)
     */
    addTippyTooltip: function(elementId, html, delay = 200) {
        // If tippy not ready, queue it
        if (!this._tippyReady) {
            this._pendingTooltips.push({elementId, html, delay});
            return null;
        }

        return this._createTippyTooltip(elementId, html, delay);
    },

    /**
     * Add a tooltip to all elements with a given class using Tippy.js (replaces this.addTooltipHtmlToClass)
     * @param {string} cssClass - The CSS class to target
     * @param {string} html - The HTML content for the tooltip
     * @param {number} delay - Optional delay in ms before showing (default: 200)
     */
    addTippyTooltipToClass: function(cssClass, html, delay = 200) {
        // If tippy not ready, queue it
        if (!this._tippyReady) {
            this._pendingTooltipClasses.push({cssClass, html, delay});
            return;
        }

        this._createTippyTooltipForClass(cssClass, html, delay);
    },

    /**
     * Destroy all tippy instances (useful for cleanup)
     */
    destroyAllTippyTooltips: function() {
        this._tippyInstances.forEach((instance) => {
            if (instance && !instance.state.isDestroyed) {
                instance.destroy();
            }
        });
        this._tippyInstances = [];
    },

    deckPickerShowTab: function(tabIndex) {
        const tabs = document.querySelectorAll('._7sfs-deck-picker-tab-content');
        tabs.forEach((tab, i) => {
            tab.classList.toggle('_7sfs-deck-picker-active', i === tabIndex);

            //If tableIndex matches get the deck name from the data-deck-name attribute
            if (tabIndex === i)
            {
                const deckName = tab.getAttribute('data-deck-name');
                this.selectedDeck = deckName;
                var btnDeckSelect = document.getElementById('btnDeckSelect');
                btnDeckSelect.disabled = false;
                btnDeckSelect.classList.add('_7sfs-deck-picker-confirm-ready');
                dojo.removeClass('actConfirmDeck', 'disabled');
            }
        });

        // WHY: Scope highlight to the visible deck row only. Faction + Balanced rows
        // both use .deck-picker-button, and Custom/Confirm share that class too —
        // a global querySelectorAll would mis-highlight once Balanced (10 buttons) exists.
        const factionRow = document.getElementById('deck-picker-faction-buttons');
        const balancedRow = document.getElementById('deck-picker-balanced-buttons');
        const activeRow = (balancedRow && balancedRow.style.display !== 'none') ? balancedRow : factionRow;
        if (activeRow) {
            activeRow.querySelectorAll('.deck-picker-button').forEach((btn, i) => {
                btn.classList.toggle('_7sfs-deck-picker-tab-selected', i === tabIndex - this.deckPickerGroup - 1);
            });
        }

        // If the tabIndex is 0, disable the deck select button
        if (tabIndex === 0)
        {
            var btnDeckSelect = document.getElementById('btnDeckSelect');
            btnDeckSelect.disabled = true;
            btnDeckSelect.classList.remove('_7sfs-deck-picker-confirm-ready');
            dojo.addClass('actConfirmDeck', 'disabled');
        }

        this.selectedDeck = tabIndex;
    },

    deckPickerGroupShowTab: function(groupIndex) {
        const factionRow = document.getElementById('deck-picker-faction-buttons');
        const balancedRow = document.getElementById('deck-picker-balanced-buttons');

        // WHY: Tabs are Core 1–5, Balanced 6–15, Custom 16. Group 1 uses faction stride;
        // group 2 (Balanced) offsets to 5 so +1..+10 → 6..15.
        if (groupIndex === 2) {
            this.deckPickerGroup = 5;
            if (factionRow) factionRow.style.display = 'none';
            if (balancedRow) balancedRow.style.display = 'flex'; // column wrapper; CSS sets flex-direction
        } else {
            this.deckPickerGroup = 5 * (groupIndex - 1);
            if (factionRow) factionRow.style.display = 'flex';
            if (balancedRow) balancedRow.style.display = 'none';
        }
        this.deckPickerShowTab(0);

        const buttons = document.querySelectorAll('.deck-picker-group-button');
        buttons.forEach((btn, i) => {
          btn.classList.toggle('_7sfs-deck-picker-tab-selected', i === groupIndex - 1);
        });
    },

    deckPickerDeckSelected: function() {
        const tabs = document.querySelectorAll('._7sfs-deck-picker-tab-content');
        tabs.forEach((tab, i) => {
            if (this.selectedDeck === i) {
                const id = tab.getAttribute('id');
                this.onStarterDeckSelected(id);
            }
        });
    },

    addCardToDeck: function( deck, card )
    {
        if (!this.cardProperties[card.id])
            this.cardProperties[card.id] = card;

        // Check if using bga-cards (HandStock/CardStock) or legacy ebg.stock
        if (typeof deck.addCard === 'function') {
            // bga-cards HandStock/CardStock
            deck.addCard(card);
            
            // Apply styling if this is the factionHand
            if (deck === this.factionHand) {
                this.applyFactionHandCardStyle(card);
            }
        } else {
            // Legacy ebg.stock
            const weight = card.type === "Scheme" || card.type === 'Attachment' ? 1 : 2;
            deck.addItemType(card.id, weight, this.getCardImageUrlRoot(card.image) + card.image, 0);
            deck.addToStockWithId(card.id, card.id);
        }
    },

    // Helper to remove card (for compatibility)
    removeCardFromDeck: function( deck, cardOrId )
    {
        const cardId = typeof cardOrId === 'object' ? cardOrId.id : cardOrId;
        
        if (typeof deck.removeCard === 'function') {
            // bga-cards
            const card = this.cardProperties[cardId];
            if (card) deck.removeCard(card);
        } else {
            // Legacy ebg.stock
            deck.removeFromStockById(cardId);
        }
    },

    // Apply styling to a faction hand card (since bga-cards setupDiv callback doesn't work)
    applyFactionHandCardStyle: function(card)
    {
        const cardElement = this.factionHand.getCardElement(card);
        if (!cardElement) {
            console.warn('Could not find card element for', card.id);
            return;
        }
        
        // Store reference
        this.cardProperties[card.id].divId = cardElement.id;
        
        // Apply dimensions (1.5x scale for floating hand)
        const scaledWidth = Math.round(this.wholeCardWidth * 1.5);
        const scaledHeight = Math.round(this.wholeCardHeight * 1.5);
        
        cardElement.style.width = `${scaledWidth}px`;
        cardElement.style.height = `${scaledHeight}px`;
        
        // Set CSS variables
        cardElement.style.setProperty('--bga-cards_card-width', `${scaledWidth}px`);
        cardElement.style.setProperty('--bga-cards_card-height', `${scaledHeight}px`);
        
        // Find and style the front face
        const frontDiv = cardElement.querySelector('.bga-cards_card-side.front');
        if (frontDiv) {
            frontDiv.style.backgroundImage = `url('${this.getCardImageUrlRoot(card.image) + card.image}')`;
            frontDiv.style.backgroundSize = 'cover';
            frontDiv.style.borderRadius = '4px';
            
            // Assign an ID to the front div if it doesn't have one (bga-cards doesn't set this)
            if (!frontDiv.id) {
                frontDiv.id = `${cardElement.id}_front`;
            }
            
            // Add tooltip (with class for mobile scaling)
            if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
                const cardData = this.cardProperties[card.id];
                if (cardData.type === 'Character') {
                    this.createTextTooltipForCharacter(cardData, frontDiv.id);
                } else if (cardData.type === 'Scheme') {
                    this.createTextTooltipForScheme(cardData, frontDiv.id);
                } else if (cardData.type === 'Attachment') {
                    this.createTextTooltipForAttachment(cardData, frontDiv.id);
                } else if (cardData.type === 'Risk') {
                    this.createTextTooltipForRisk(cardData, frontDiv.id);
                } else if (cardData.type === 'Event') {
                    this.createTextTooltipForEvent(cardData, frontDiv.id);
                } else {
                    this.addTippyTooltip(frontDiv.id, this.buildImageTooltipHtml(card), this.STOCK_CARD_TOOLTIP_DELAY);
                }
            } else {
                this.addTippyTooltip(frontDiv.id, this.buildImageTooltipHtml(card), this.STOCK_CARD_TOOLTIP_DELAY);
            }
        }
    },

    // Canonical breakpoint for "use mobile faction-hand layout". Mirrors the
    // mobile media query in seventhseacityoffivesails.css. Used by Setup.js
    // to pick HandStock vs LineStock at construction, by adjustHandCardOverlap
    // to skip fan calculations on mobile, and by swapFactionHandStockIfNeeded
    // to swap stock types when the window resizes across the breakpoint.
    isFactionHandMobile: function() {
        return window.innerWidth <= 768
            || (window.innerHeight <= 500 && window.innerWidth > window.innerHeight);
    },

    isDynamicDuelDisplay: function() {
        return this.getGameUserPreference(this.USER_PREFERENCES_DUEL_DISPLAY_STYLE) == 2;
    },

    isFullCardDisplay: function() {
        return this.getGameUserPreference(this.USER_PREFERENCES_CARD_DISPLAY_STYLE) == 2;
    },

    // Park the participant's faction hand next to the duel table.
    // WHY mobile "before": floating is disabled on mobile, so parking the hand
    // after the (often tall) duel table forces players to scroll past the whole
    // table to pick combat cards. Desktop keeps "after" so the floating-hand
    // scroll anchor stays below the duel block as historically intended.
    placeFactionHandForDuel: function() {
        if (!$('duel_wrapper') || !$('factionHand-placeholder')) return;
        if (this.isSpectator) return;

        const challengingPlayerId = this.gamedatas?.challengingPlayerId;
        const defendingPlayerId = this.gamedatas?.defendingPlayerId;
        if (this.player_id != challengingPlayerId && this.player_id != defendingPlayerId) return;

        if (this.isDynamicDuelDisplay()) {
            // WHY: In Dueling Line mode, #duel_wrapper is an absolute overlay inside
            // #city-wrapper. Keep the hand placeholder outside #city-wrapper above it.
            dojo.place('factionHand-placeholder', 'city-wrapper', 'before');
            if (this.checkFloatingHand) this.checkFloatingHand();
            return;
        }

        const position = this.isFactionHandMobile() ? 'before' : 'after';
        dojo.place('factionHand-placeholder', 'duel_wrapper', position);
        if (this.checkFloatingHand) this.checkFloatingHand();
    },

    // Build a HandStock (desktop) or LineStock (mobile) on #factionHand and
    // wire up the selection callback. Reuses this.factionHandManager so card
    // divs survive a swap.
    createFactionHandStock: function() {
        const sort = (a, b) => {
            // Schemes and Attachments first, then by id
            const weightA = (a.type === "Scheme" || a.type === 'Attachment') ? 1 : 2;
            const weightB = (b.type === "Scheme" || b.type === 'Attachment') ? 1 : 2;
            if (weightA !== weightB) return weightA - weightB;
            return a.id - b.id;
        };

        let stock;
        if (this.isFactionHandMobile()) {
            stock = new LineStock(this.factionHandManager, $('factionHand'), {
                center: false,
                sort,
            });
        } else {
            stock = new HandStock(this.factionHandManager, $('factionHand'), {
                cardOverlap: '40px',
                sort,
            });
        }

        stock.onSelectionChange = (selection, lastChange) => {
            this.onFactionCardClicked(null, lastChange ? lastChange.id : undefined);
        };
        return stock;
    },

    // Rebuild this.factionHand as the correct stock type when the window crosses
    // the mobile breakpoint at runtime. Without this, a desktop player who shrinks
    // the window past 768px would see the mobile CSS layout but still be backed
    // by a HandStock (and vice versa).
    //
    // Sibling approach: rather than clone-and-replace the #factionHand container
    // (which detaches every card div from the document, causing bga-cards' addCard
    // to fall through createCardElement and produce blank new divs), we PUT THE
    // FRESH CONTAINER IN AS A SIBLING and rename the old one. The card divs stay
    // in document throughout, so:
    //   - manager.getCardElement (which is document.getElementById) keeps returning
    //     them, letting addCard go down the moveFromOtherStock path
    //   - moveFromOtherStock then just appendChild's the existing div into the
    //     fresh container — preserving inline background-image, tippy tooltips,
    //     child chips, and the inner card-sides DOM untouched
    //   - origin.removeCard sees the moved div is no longer in the old container,
    //     so it does NOT destroy the div via manager.removeCard (it only calls
    //     cardRemoved, which updates the old stock's internal array)
    //
    // The earlier clone-and-replace approach hit a ghost-frame bug specifically in
    // the desktop→mobile direction. Going via createCardElement + repaint sometimes
    // raced with the animationManager and left exactly one card empty. The sibling
    // approach sidesteps that entirely because no card div is ever recreated.
    swapFactionHandStockIfNeeded: function() {
        const wantsMobile = this.isFactionHandMobile();
        if (wantsMobile === this.factionHandIsMobile) return;
        if (!this.factionHand || !this.factionHandManager) return;

        const cards = this.factionHand.getCards();
        const oldStock = this.factionHand;

        const oldEl = document.getElementById('factionHand');
        if (!oldEl) return;

        // Stand up the fresh container as a sibling and reassign the 'factionHand' id
        // to it. The old container keeps its DOM position (with card divs in it)
        // under a new id so addCard can still find the cards via document.getElementById.
        const freshEl = oldEl.cloneNode(false);
        freshEl.className = '_7sfs-floating-hand-cards';
        oldEl.id = '_7sfs-factionHand-pre-swap';
        freshEl.id = 'factionHand';
        oldEl.parentNode.insertBefore(freshEl, oldEl);
        oldEl.style.display = 'none';

        this.factionHand = this.createFactionHandStock();
        this.factionHandIsMobile = wantsMobile;

        // addCard finds each card div via getElementById, then moveFromOtherStock
        // appendChild's it into freshEl. Existing inline styles + child nodes
        // (cats-embargo chip) ride along. No re-application needed.
        cards.forEach((card) => this.factionHand.addCard(card));

        this.factionHand.setSelectionMode('none');

        // The old stock has been drained by moveFromOtherStock's removeCard calls
        // (which only ran cardRemoved on the origin, not manager.removeCard). Drop
        // the now-empty old container from the DOM and unregister the old stock
        // from the manager so its container-level click listener can be GC'd.
        if (oldEl.parentNode) oldEl.parentNode.removeChild(oldEl);
        if (typeof this.factionHandManager.removeStock === 'function') {
            this.factionHandManager.removeStock(oldStock);
        }

        // Crossing the mobile breakpoint mid-duel must also flip hand↔table order.
        if (this.inDuel) this.placeFactionHandForDuel();
    },

    // Tighten card overlap in the floating hand so the row stays within the viewport
    // when the player has too many cards to fit at the default 5px-gap spacing.
    // The bga-cards lib sets --card-overlap on the element but the lib's CSS isn't
    // loaded in this project, so we own the rule (see seventhseacityoffivesails.css
    // — the `margin-left: calc(-1 * var(--card-overlap, 0px))` on non-first cards).
    adjustHandCardOverlap: function() {
        const handEl = $('factionHand');
        if (!handEl) return;

        if (this.isFactionHandMobile()) return;

        const cardCount = handEl.querySelectorAll('.bga-cards_card').length;
        if (cardCount <= 1) {
            handEl.style.removeProperty('--card-overlap');
            return;
        }

        const cardWidth = Math.round(this.wholeCardWidth * 1.5);
        const gap = 5; // matches `gap: 5px` on the hand container
        // Target close to full viewport when overlap engages. The container has
        // max-width: 90vw, but cards use overflow: visible and the hand uses
        // justify-content: center — so the fan can extend past the container and
        // stay centered on screen. Leaving ~30px each side for hover scale and
        // any scrollbar.
        const availableWidth = window.innerWidth - 60;

        // With flex `gap` + `margin-left: -overlap` on every card after the first:
        //   total = cardWidth + (N - 1) * (cardWidth + gap - overlap)
        // Solve total ≤ available:
        //   overlap ≥ cardWidth + gap - (available - cardWidth) / (N - 1)
        const requiredOverlap = Math.ceil(cardWidth + gap - (availableWidth - cardWidth) / (cardCount - 1));

        // Default to no overlap (preserves current look); only engage when needed.
        // Cap so each card still shows ≥ 18px past its neighbor.
        const overlap = Math.max(0, Math.min(requiredOverlap, cardWidth + gap - 18));

        if (overlap > 0) {
            handEl.style.setProperty('--card-overlap', `${overlap}px`);
        } else {
            handEl.style.removeProperty('--card-overlap');
        }
    },

    // Setup floating hand behavior based on placeholder visibility
    setupFloatingHand: function() {
        const wrapper = $('factionHand-wrapper');
        const placeholder = $('factionHand-placeholder');

        if (!wrapper || !placeholder) return;

        // The stock-type swap must run on every resize, not just when starting
        // desktop — if the player starts mobile and resizes wider, we need to
        // swap from LineStock to HandStock too. Installed once at setup.
        window.addEventListener('resize', () => this.swapFactionHandStockIfNeeded(), { passive: true });

        const isMobile = () => this.isFactionHandMobile();

        // Recompute overlap whenever cards enter/leave the hand. This catches the
        // initial page-load case where bga-cards may not have finished placing cards
        // in #factionHand by the time setupFloatingHand runs, as well as any later
        // additions/removals we might miss from the notification handlers.
        // adjustHandCardOverlap itself skips on mobile, so this can run unconditionally.
        // The observer targets #factionHand by ID rather than holding a node reference,
        // because swapFactionHandStockIfNeeded clones the container to drop listeners.
        const installObserver = () => {
            const handEl = document.getElementById('factionHand');
            if (handEl && typeof MutationObserver !== 'undefined') {
                const observer = new MutationObserver(() => this.adjustHandCardOverlap());
                observer.observe(handEl, { childList: true, subtree: true });
                return observer;
            }
            return null;
        };
        let handObserver = installObserver();
        // After a stock swap the #factionHand node is replaced, so the observer on the
        // old node fires no more. Re-attach to the fresh node after each swap.
        const origSwap = this.swapFactionHandStockIfNeeded.bind(this);
        this.swapFactionHandStockIfNeeded = () => {
            const wasMobile = this.factionHandIsMobile;
            origSwap();
            if (wasMobile !== this.factionHandIsMobile) {
                if (handObserver) handObserver.disconnect();
                handObserver = installObserver();
            }
        };

        // Initial overlap fit (and again on next frame in case layout/cards weren't ready)
        this.adjustHandCardOverlap();
        requestAnimationFrame(() => this.adjustHandCardOverlap());
        
        // Track current floating state to avoid unnecessary DOM updates
        let isCurrentlyFloating = null;
        let rafPending = false;
        let cooldownUntil = 0;
        
        // Hysteresis threshold to prevent jitter at boundary (pixels)
        const HYSTERESIS = 50;
        // How far past the placeholder (in px) scrolling continues before the hand anchors
        const FLOAT_OFFSET = 1000;
        // Cooldown period after state change (ms)
        const COOLDOWN_MS = 300;
        
        // Core check function
        const doCheck = (forcedCheck) => {
            rafPending = false;

            // Mobile media query handles layout via !important; toggling our floating
            // classes here would be wasted work (and could leave stale state behind
            // when we cross back to desktop). Reset the tracking var so the next
            // desktop-side check re-evaluates from scratch.
            if (isMobile()) {
                isCurrentlyFloating = null;
                return;
            }

            // Skip checks during cooldown period (unless forced)
            if (!forcedCheck && Date.now() < cooldownUntil) {
                return;
            }

            const placeholderRect = placeholder.getBoundingClientRect();
            
            // Float when placeholder is visible or within FLOAT_OFFSET of the viewport top
            // Park in placeholder when scrolled well past it
            let shouldFloat;
            
            if (isCurrentlyFloating === null) {
                // Initial state - no hysteresis
                shouldFloat = placeholderRect.bottom > -FLOAT_OFFSET;
            } else if (isCurrentlyFloating) {
                // Currently floating - need to scroll further down to park (add hysteresis)
                shouldFloat = placeholderRect.bottom > -(FLOAT_OFFSET + HYSTERESIS);
            } else {
                // Currently parked - need to scroll further up to float (add hysteresis)
                shouldFloat = placeholderRect.bottom > -(FLOAT_OFFSET - HYSTERESIS);
            }
            
            // Only update DOM if state actually changed
            if (shouldFloat !== isCurrentlyFloating) {
                isCurrentlyFloating = shouldFloat;
                cooldownUntil = Date.now() + COOLDOWN_MS;
                
                if (shouldFloat) {
                    // Placeholder visible -> float at bottom
                    dojo.removeClass(wrapper, '_7sfs-hand-not-floating');
                    dojo.addClass(placeholder, '_7sfs-hand-floating');
                } else {
                    // Placeholder not visible -> park in placeholder
                    dojo.addClass(wrapper, '_7sfs-hand-not-floating');
                    dojo.removeClass(placeholder, '_7sfs-hand-floating');
                }
            }
        };
        
        // Throttled scroll handler using requestAnimationFrame
        const checkFloating = () => {
            if (!rafPending) {
                rafPending = true;
                requestAnimationFrame(() => doCheck(false));
            }
        };
        
        // Store the check function so it can be called externally
        // External calls bypass throttling and cooldown for immediate response
        this.checkFloatingHand = () => {
            isCurrentlyFloating = null; // Reset state for immediate recalculation
            cooldownUntil = 0; // Clear cooldown
            this.adjustHandCardOverlap();
            doCheck(true);
        };

        // Resize affects available width AND floating state; scroll only affects floating state.
        const onResize = () => {
            this.adjustHandCardOverlap();
            checkFloating();
        };
        window.addEventListener('scroll', checkFloating, { passive: true });
        window.addEventListener('resize', onResize, { passive: true });
        
        // Initial check
        doCheck(true);
    },

    createHome: function( playerId, playerColor, leader )
    {
        // Place the viewing player's home board closest to the city
        dojo.place( this.format_block( 'jstpl_home', {
            id: playerId,
            faction: leader.faction.toLowerCase(),
            crewcap: leader.modifiedCrewCap,
            deckcount: this.gamedatas.players[playerId]?.deckCount ?? '',
            panache: leader.modifiedPanache,
            player_color: playerColor,
        }),
        playerId == this.player_id ? 'home_wrapper' : 'home_anchor',
        playerId == this.player_id ? 'first' : 'before' );

        this.addTippyTooltip( `${playerId}-crewcap`, `<div class='_7sfs-basic-tooltip'>${_('Current Crew Capacity')}</div>` );
        this.addTippyTooltip( `${playerId}-deck-count`, `<div class='_7sfs-basic-tooltip'>${_('Cards remaining in Faction Deck')}</div>` );
        this.addTippyTooltip( `${playerId}-discard`, `<div class='_7sfs-basic-tooltip'>${_('Faction Deck Discard Pile')}</div>` );
        this.addTippyTooltip( `${playerId}-locker`, `<div class='_7sfs-basic-tooltip'>${_('Player Locker')}</div>` );
        this.addTippyTooltip( `${playerId}-panache`, `<div class='_7sfs-basic-tooltip'>${_('Current Panache')}</div>` );
    },

    updateFactionDeckCountDisplay: function( playerId, deckCount )
    {
        if (this.gamedatas.players[playerId]) {
            this.gamedatas.players[playerId].deckCount = deckCount;
        }
        const el = $(`${playerId}-deck-count`);
        if (el) {
            el.innerHTML = deckCount;
        }
    },

    getCardPropertiesByDivId: function( divId )
    {
        for ( const cardId in this.cardProperties )
        {
            if (this.cardProperties[cardId]?.divId === divId) {
                return this.cardProperties[cardId];
            }
        }

        return null;
    },

    getCardPropertiesByName: function( name )
    {
        for ( const cardId in this.cardProperties )
        {
            if (this.cardProperties[cardId]?.name === name) {
                return this.cardProperties[cardId];
            }
        }

        return null;
    },
    
    createCard: function( divId, card, targetDiv, inDuel = false )
    {
        if (card.faceDown)
        {
            const playerInfo = this.gamedatas.players[card.controllerId];
            this.createHiddenCard(divId, card, targetDiv, playerInfo.color);
        }
        else if (card.type === 'Character')
        {
            if (card.controllerId !== 0) {
                const playerInfo = this.gamedatas.players[card.controllerId];
                this.createCharacterCard(divId, playerInfo.color, card, targetDiv, inDuel);
                dojo.style( `${divId}_wealth_cost`, 'display', 'none' );
            }
            else {
                this.createCharacterCard(divId, '', card, targetDiv, inDuel);
                dojo.removeClass(`${divId}-player-color`, '_7sfs-character-player-color');
            }
        }
        else if (card.type === 'Event')
        {
            this.createEventCard(divId, card, targetDiv);
        }
        else if (card.type === 'Attachment') 
        {
            this.createAttachmentCard(divId, card, targetDiv, inDuel);
        }
        else if (card.type === 'Scheme') {
            this.createSchemeCard(divId, card, targetDiv);
        }
    },

    createTooltipForCard: function(card)
    {
        if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
            if (card.type === 'Character') {
                this.createTextTooltipForCharacter(card);
                return;
            }
            if (card.type === 'Scheme') {
                this.createTextTooltipForScheme(card);
                return;
            }
            if (card.type === 'Attachment') {
                this.createTextTooltipForAttachment(card);
                return;
            }
            if (card.type === 'Risk') {
                this.createTextTooltipForRisk(card);
                return;
            }
            if (card.type === 'Event') {
                this.createTextTooltipForEvent(card);
                return;
            }
        }

        if (!card.controllerId) {
            this.addTippyTooltip(`${card.divId}_image`, this.buildImageTooltipHtml(card), this.CARD_TOOLTIP_DELAY);
            return;
        }

        const conditions = card.conditions ?? [];
        const conditionsHtml = conditions.length
            ? `<div class="_7sfs-card-info-text" style="background-color:#a00; color:white">${_('Conditions:')} ${conditions.map(c => _(c)).join(', ')}</div>`
            : '';

        const traits = card.traits?.join(', ') ?? '';
        const abilityStyle = (available) => `background-color: gold; color: black;${available ? '' : ' text-decoration: line-through;'}`;
        const html = `
        <div style="position:relative;">
            ${this.buildCardTooltipImagesHtml(card)}
            <div class="_7sfs-card-info">
                <div class="_7sfs-card-info-text" style="background-color:white; color:black">Traits: ${traits}</div>
                ${conditionsHtml}
                ${card.actions?.map((action) => `<div class="_7sfs-card-info-text" style="${abilityStyle(action.available)}">${_('Action:')} ${_(action.shortName)}</div>`).join('') ?? ''}
                ${card.reactions?.map((reaction) => `<div class="_7sfs-card-info-text" style="${abilityStyle(reaction.available)}">${_('Reaction:')} ${_(reaction.shortName)}</div>`).join('') ?? ''}
                ${card.maneuvers?.map((maneuver) => `<div class="_7sfs-card-info-text" style="${abilityStyle(maneuver.available)}">${_('Maneuver:')} ${_(maneuver.shortName)}</div>`).join('') ?? ''}
                ${card.techniques?.map((technique) => `<div class="_7sfs-card-info-text" style="${abilityStyle(technique.available)}">${_('Technique:')} ${_(technique.shortName)}</div>`).join('') ?? ''}
            </div>
        </div>
        `;
        this.addTippyTooltip(`${card.divId}_image`, html, this.CARD_TOOLTIP_DELAY);
    },

    /**
     * Returns a tooltip table row showing the card's current conditions, or '' if none.
     * Used by all text-tooltip builders so conditions appear consistently.
     */
    conditionsRow: function(card, row) {
        const conditions = card.conditions ?? [];
        if (!conditions.length) return '';
        return row(_('Conditions'), conditions.map(c => _(c)).join('<br>'), true);
    },

    /**
     * One card face image, or both faces when isDoubleSided + flippedImage are set.
     * WHY IsDoubleSided flag (not just flippedImage truthy): empty FlippedImage is
     * normal for single-sided cards; opt-in keeps hover dual-face intentional.
     * @param {object} card
     * @param {{unwrap?: boolean}} [options] - unwrap:true returns sibling <img>s
     *   (no wrapper). WHY: Image+text hover's outer flex row lays siblings
     *   side-by-side; a nested wrapper was stacking faces when its width collapsed.
     */
    buildCardTooltipImagesHtml: function(card, options) {
        if (!card?.image) return '';
        const front = `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(card.image) + card.image}" />`;
        if (!card.isDoubleSided || !card.flippedImage) return front;
        const back = `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(card.flippedImage) + card.flippedImage}" />`;
        if (options && options.unwrap) return front + back;
        return `<div class="_7sfs-card-tooltip-images">${front}${back}</div>`;
    },

    /**
     * Returns an image-tooltip block (img + optional conditions overlay).
     * Used by every fallback that shows a card image instead of a text table.
     */
    buildImageTooltipHtml: function(card) {
        const conditions = card.conditions ?? [];
        const img = this.buildCardTooltipImagesHtml(card);
        if (!conditions.length) return img;
        const conditionsHtml = `<div class="_7sfs-card-info-text" style="background-color:#a00; color:white">${_('Conditions:')} ${conditions.map(c => _(c)).join(', ')}</div>`;
        return `<div style="position:relative;">${img}<div class="_7sfs-card-info">${conditionsHtml}</div></div>`;
    },

    /**
     * Places card art beside a text-tooltip body (image left, table right).
     * WHY: Text hover preference still shows the full stats/text table, but players
     * also want the card image. Side-by-side avoids running off the bottom of the
     * viewport (which happened when the image was stacked above the table).
     * Reuses ._7sfs-card-tooltip-img; CSS keeps the text column at the same width
     * it had when stacked. Does NOT use buildImageTooltipHtml — conditions already
     * appear in the text table.
     * Double-sided: both face <img>s are unwrapped siblings so the outer flex row
     * shows [A][B][text] side-by-side.
     */
    prependCardImageToTextTooltip: function(card, textHtml) {
        if (!card?.image) return textHtml;
        const img = this.buildCardTooltipImagesHtml(card, { unwrap: true });
        const dualClass = (card.isDoubleSided && card.flippedImage) ? ' _7sfs-text-tooltip-double-sided' : '';
        return `<div class="_7sfs-text-tooltip-with-image${dualClass}">${img}${textHtml}</div>`;
    },

    /**
     * Rebuilds the hover tooltip for a card at whatever element it currently lives in
     * (in-play character/attachment/etc, approach deck stock, or faction hand bga-cards).
     * Call this after mutating card.conditions so the tooltip reflects the new state.
     *
     * WHY: tooltips are attached to different element ids depending on placement
     * (`${divId}_image` for in-play, the stock div for approach deck, `${cardElement.id}_front`
     * for faction hand). One helper keeps notification handlers from having to know which.
     */
    refreshTooltipForCard: function(card) {
        if (!card) return;

        // In-play (createCharacterCard / createAttachmentCard / createSchemeCard / createEventCard / createCard)
        if (card.divId && document.getElementById(`${card.divId}_image`)) {
            this.createTooltipForCard(card);
            return;
        }

        // Faction hand (bga-cards CardManager)
        if (this.factionHand && typeof this.factionHand.getCardElement === 'function') {
            const cardElement = this.factionHand.getCardElement(card);
            if (cardElement) {
                const frontDiv = cardElement.querySelector('.bga-cards_card-side.front');
                if (frontDiv && frontDiv.id) {
                    this._applyTooltipToNode(card, frontDiv.id, this.STOCK_CARD_TOOLTIP_DELAY);
                    return;
                }
            }
        }

        // Approach deck (legacy ebg.stock)
        if (this.approachDeck && typeof this.approachDeck.getItemDivId === 'function') {
            try {
                const divId = this.approachDeck.getItemDivId(card.id);
                if (divId && document.getElementById(divId)) {
                    this._applyTooltipToNode(card, divId, this.STOCK_CARD_TOOLTIP_DELAY);
                    return;
                }
            } catch (e) { /* not in approach deck */ }
        }
    },

    _applyTooltipToNode: function(card, nodeId, delay) {
        if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
            if (card.type === 'Character') return this.createTextTooltipForCharacter(card, nodeId);
            if (card.type === 'Scheme') return this.createTextTooltipForScheme(card, nodeId);
            if (card.type === 'Attachment') return this.createTextTooltipForAttachment(card, nodeId);
            if (card.type === 'Risk') return this.createTextTooltipForRisk(card, nodeId);
            if (card.type === 'Event') return this.createTextTooltipForEvent(card, nodeId);
        }
        this.addTippyTooltip(nodeId, this.buildImageTooltipHtml(card), delay);
    },

    getSetDisplayName: function(expansionName) {
        const setNames = 
        {
             '_7s5s': _('Core'), 
             'tac': _('Tooth and Claw'),
             'faf': _('Fate and Fortune'),
             'bas': _('Blood and Salt'),
             'cad': _('Cloak and Dagger')
        };
        return setNames[expansionName] ?? expansionName ?? '';
    },

    createTextTooltipForCharacter: function(card, nodeId)
    {
        nodeId = nodeId ?? `${card.divId}_image`;
        const strikeIf = (used, text) => used ? `<s>${text}</s>` : text;
        const row = (label, value, vtop) => `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        const blank = '<tr><td colspan="2"><br></td></tr>';
        const traits = card.traits?.join(', ') ?? '';
        const combat = card.dashedCombat ? '-' : card.combat;
        const finesse = card.dashedFinesse ? '-' : card.finesse;
        const influence = card.dashedInfluence ? '-' : card.influence;

        // WHY: Title sits with Name — players look for "Name, Title" as one identity
        // block; burying Title under Cost/Set made it easy to miss.
        // WHY: Set + Card # are catalog references — park them last among card fields.
        let rows = [
            row(_('Name'), _(card.name)),
            row(_('Title'), _(card.title)),
            row(_('Type'), _(card.type)),
            // WHY: wealthCost is only serialized for IWealthCost cards (Faction/City characters);
            // Leaders omit it, so gate on presence rather than showing an empty Cost line.
            ...(card.wealthCost != null && card.wealthCost !== '' ? [row(_('Cost'), card.wealthCost)] : []),
        ];

        rows.push(
            blank,
            row(_('Resolve'), card.resolve),
            row(_('Combat'), combat),
            row(_('Finesse'), finesse),
            row(_('Influence'), influence),
            blank,
            row(_('Traits'), traits),
            row(_('Text'), _(card.text), true)
        );

        const conditionsRowHtml = this.conditionsRow(card, row);
        if (conditionsRowHtml) rows.push(conditionsRowHtml);

        rows.push(row(_('Set'), this.getSetDisplayName(card.expansionName)));
        if (card.cardNumber != '0') {
            rows.push(row(_('Card&nbsp;#'), card.cardNumber ?? ''));
        }

        if (card.controllerId && card.location !== 'Approach' && card.location !== 'hand') {
            const hasAbilities = card.actions?.length || card.reactions?.length || card.techniques?.length;
            if (hasAbilities) rows.push('<tr><td colspan="2"><hr></td></tr>');
            if (card.actions?.length) {
                rows.push(row(_('Available&nbsp;Actions'), card.actions.map(a => strikeIf(!a.available, _(a.shortName))).join('<br>'), true));
            }
            if (card.reactions?.length) {
                rows.push(row(_('Available&nbsp;Reactions'), card.reactions.map(r => strikeIf(!r.available, _(r.shortName))).join('<br>'), true));
            }
            if (card.techniques?.length) {
                rows.push(row(_('Available&nbsp;Techniques'), card.techniques.map(t => strikeIf(!t.available, _(t.shortName))).join('<br>'), true));
            }
        }

        const html = this.prependCardImageToTextTooltip(card, `<div class='_7sfs-basic-tooltip'><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`);
        this.addTippyTooltip(nodeId, html, this.CARD_TOOLTIP_DELAY);
    },

    createTextTooltipForScheme: function(card, nodeId)
    {
        nodeId = nodeId ?? `${card.divId}_image`;
        const strikeIf = (used, text) => used ? `<s>${text}</s>` : text;
        const row = (label, value, vtop) => `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        const traits = card.traits?.join(', ') ?? '';

        let rows = [
            row(_('Name'), _(card.name)),
            row(_('Type'), _(card.type)),
            row(_('Traits'), traits),
            row(_('Initiative'), card.initiative),
            row(_('Panache&nbsp;Modifier'), card.panacheModifier),
            row(_('Text'), _(card.text), true),
        ];

        const conditionsRowHtml = this.conditionsRow(card, row);
        if (conditionsRowHtml) rows.push(conditionsRowHtml);

        rows.push(
            row(_('Set'), this.getSetDisplayName(card.expansionName)),
            row(_('Card&nbsp;#'), card.cardNumber ?? '')
        );

        if (card.controllerId && card.location !== 'Approach') {
            const hasAbilities = card.actions?.length || card.reactions?.length || card.techniques?.length;
            if (hasAbilities) rows.push('<tr><td colspan="2"><hr></td></tr>');
            if (card.actions?.length) {
                rows.push(row(_('Available&nbsp;Actions'), card.actions.map(a => strikeIf(!a.available, _(a.shortName))).join('<br>'), true));
            }
            if (card.reactions?.length) {
                rows.push(row(_('Available&nbsp;Reactions'), card.reactions.map(r => strikeIf(!r.available, _(r.shortName))).join('<br>'), true));
            }
            if (card.techniques?.length) {
                rows.push(row(_('Available&nbsp;Techniques'), card.techniques.map(t => strikeIf(!t.available, _(t.shortName))).join('<br>'), true));
            }
        }

        const html = this.prependCardImageToTextTooltip(card, `<div class='_7sfs-basic-tooltip'><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`);
        this.addTippyTooltip(nodeId, html, this.CARD_TOOLTIP_DELAY);
    },

    createTextTooltipForAttachment: function(card, nodeId)
    {
        nodeId = nodeId ?? `${card.divId}_image`;
        const strikeIf = (used, text) => used ? `<s>${text}</s>` : text;
        const row = (label, value, vtop) => `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        // WHY: Full-width spacer like the abilities <hr> row — not a fake label/value pair.
        const blank = '<tr><td colspan="2"><br></td></tr>';
        const fmtMod = (v) => v > 0 ? `+${v}` : (v || '-');
        const traits = card.traits?.join(', ') ?? '';

        // WHY: Title sits with Name — same identity block as character tooltips.
        // WHY: Set + Card # last among card fields (catalog refs).
        let rows = [
            row(_('Name'), _(card.name)),
            ...(card.title ? [row(_('Title'), _(card.title))] : []),
            row(_('Type'), _(card.type)),
            row(_('Cost'), card.wealthCost ?? ''),
            blank,
            row(_('Resolve&nbsp;Modifier'), fmtMod(card.resolveModifier)),
            row(_('Combat&nbsp;Modifier'), fmtMod(card.combatModifier)),
            row(_('Finesse&nbsp;Modifier'), fmtMod(card.finesseModifier)),
            row(_('Influence&nbsp;Modifier'), fmtMod(card.influenceModifier)),
        ];

        // WHY: Riposte/Parry/Thrust live on FactionCardTrait only — city deck attachments
        // have no combat box, so showing "-" for them is noise.
        if (card.deckOrigin === 'Faction') {
            const riposte = card.dashedRiposte ? '-' : (card.riposte ?? '-');
            const parry = card.dashedParry ? '-' : (card.parry ?? '-');
            const thrust = card.dashedThrust ? '-' : (card.thrust ?? '-');
            rows.push(
                blank,
                row(_('Riposte'), riposte),
                row(_('Parry'), parry),
                row(_('Thrust'), thrust),
            );
        }

        rows.push(
            blank,
            row(_('Traits'), traits),
            row(_('Text'), _(card.text), true),
        );

        const conditionsRowHtml = this.conditionsRow(card, row);
        if (conditionsRowHtml) rows.push(conditionsRowHtml);

        rows.push(row(_('Set'), this.getSetDisplayName(card.expansionName)));
        if (card.cardNumber != '0') {
            rows.push(row(_('Card&nbsp;#'), card.cardNumber ?? ''));
        }

        if (card.controllerId && card.location !== 'hand') {
            const hasAbilities = card.actions?.length || card.reactions?.length || card.maneuvers?.length || card.techniques?.length;
            if (hasAbilities) rows.push('<tr><td colspan="2"><hr></td></tr>');
            if (card.actions?.length) {
                rows.push(row(_('Available&nbsp;Actions'), card.actions.map(a => strikeIf(!a.available, _(a.shortName))).join('<br>'), true));
            }
            if (card.reactions?.length) {
                rows.push(row(_('Available&nbsp;Reactions'), card.reactions.map(r => strikeIf(!r.available, _(r.shortName))).join('<br>'), true));
            }
            if (card.maneuvers?.length) {
                rows.push(row(_('Available&nbsp;Maneuvers'), card.maneuvers.map(m => strikeIf(!m.available, _(m.shortName))).join('<br>'), true));
            }
            if (card.techniques?.length) {
                rows.push(row(_('Available&nbsp;Techniques'), card.techniques.map(t => strikeIf(!t.available, _(t.shortName))).join('<br>'), true));
            }
        }

        const html = this.prependCardImageToTextTooltip(card, `<div class='_7sfs-basic-tooltip'><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`);
        this.addTippyTooltip(nodeId, html, this.CARD_TOOLTIP_DELAY);
    },

    createTextTooltipForEvent: function(card, nodeId)
    {
        nodeId = nodeId ?? `${card.divId}_image`;
        const strikeIf = (used, text) => used ? `<s>${text}</s>` : text;
        const row = (label, value, vtop) => `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        const traits = card.traits?.join(', ') ?? '';

        let rows = [
            row(_('Name'), _(card.name)),
            row(_('Type'), _(card.type)),
            row(_('Traits'), traits),
            row(_('Text'), _(card.text), true),
        ];

        const conditionsRowHtml = this.conditionsRow(card, row);
        if (conditionsRowHtml) rows.push(conditionsRowHtml);

        rows.push(row(_('Set'), this.getSetDisplayName(card.expansionName)));
        if (card.cardNumber != '0') {
            rows.push(row(_('Card&nbsp;#'), card.cardNumber ?? ''));
        }

        const hasAbilities = card.actions?.length || card.reactions?.length || card.maneuvers?.length || card.techniques?.length;
        if (hasAbilities) rows.push('<tr><td colspan="2"><hr></td></tr>');
        if (card.actions?.length) {
            rows.push(row(_('Available&nbsp;Actions'), card.actions.map(a => strikeIf(!a.available, _(a.shortName))).join('<br>'), true));
        }
        if (card.reactions?.length) {
            rows.push(row(_('Available&nbsp;Reactions'), card.reactions.map(r => strikeIf(!r.available, _(r.shortName))).join('<br>'), true));
        }
        if (card.maneuvers?.length) {
            rows.push(row(_('Available&nbsp;Maneuvers'), card.maneuvers.map(m => strikeIf(!m.available, _(m.shortName))).join('<br>'), true));
        }
        if (card.techniques?.length) {
            rows.push(row(_('Available&nbsp;Techniques'), card.techniques.map(t => strikeIf(!t.available, _(t.shortName))).join('<br>'), true));
        }

        const html = this.prependCardImageToTextTooltip(card, `<div class='_7sfs-basic-tooltip'><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`);
        this.addTippyTooltip(nodeId, html, this.CARD_TOOLTIP_DELAY);
    },

    createTextTooltipForRisk: function(card, nodeId)
    {
        nodeId = nodeId ?? `${card.divId}_image`;
        const row = (label, value, vtop) => `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        // WHY: Full-width spacer like the abilities <hr> row — not a fake label/value pair.
        const blank = '<tr><td colspan="2"><br></td></tr>';
        const traits = card.traits?.join(', ') ?? '';
        const riposte = card.dashedRiposte ? '-' : card.riposte;
        const parry = card.dashedParry ? '-' : card.parry;
        const thrust = card.dashedThrust ? '-' : card.thrust;

        let rows = [
            row(_('Name'), _(card.name)),
            row(_('Type'), _(card.type)),
            row(_('Cost'), card.wealthCost ?? ''),
            blank,
            row(_('Riposte'), riposte),
            row(_('Parry'), parry),
            row(_('Thrust'), thrust),
            blank,
            row(_('Traits'), traits),
            row(_('Text'), _(card.text), true),
        ];

        const conditionsRowHtml = this.conditionsRow(card, row);
        if (conditionsRowHtml) rows.push(conditionsRowHtml);

        rows.push(
            row(_('Set'), this.getSetDisplayName(card.expansionName)),
            row(_('Card&nbsp;#'), card.cardNumber ?? '')
        );

        const html = this.prependCardImageToTextTooltip(card, `<div class='_7sfs-basic-tooltip'><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`);
        this.addTippyTooltip(nodeId, html, this.CARD_TOOLTIP_DELAY);
    },

    findCardInDiscards: function(cardId) 
    {
        for (const playerId in this.gamedatas.players) {
            const player = this.gamedatas.players[playerId];
            if (player.discard) {
                const found = player.discard.find(c => c.id == cardId);
                if (found) return found;
            }
        }
        if (this.gamedatas.cityDiscard) {
            const found = this.gamedatas.cityDiscard.find(c => c.id == cardId);
            if (found) return found;
        }
        return null;
    },

    createCharacterCard: function( divId, color, character, targetDiv, inDuel = false )
    {
        //Set the divId of the card
        character.divId = divId;

        //Add to the card properties cache if not in duel - these are temporary copies of the character cards
        if (!inDuel)
            this.cardProperties[character.id] = character;

        const wealthCost = character.wealthCost ? character.wealthCost : '';
        const combat = character.dashedCombat ? '-' : character.modifiedCombat;
        const finesse = character.dashedFinesse ? '-' : character.modifiedFinesse;
        const influence = character.dashedInfluence ? '-' : character.modifiedInfluence;

        const placement = inDuel ? 'first' : 'before';

        dojo.place( this.format_block( 'jstpl_character', {
            id: divId,
            attachmentCount: character.attachedCards?.length ?? 0,
            faction: character.faction.toLowerCase(),
            image: this.getCardImageUrlRoot(character.image) + character.image,
            player_color: color,
            resolve: character.modifiedResolve,
            combat: combat,
            finesse: finesse,
            influence: influence,
            cost: wealthCost,
            inPlayXImageOffset: character.inPlayXImageOffset ?? 0,
        }), targetDiv, placement );

        if (character.combat != character.modifiedCombat) 
            dojo.addClass(`${divId}_combat_value`, '_7sfs-modified-stat-value');

        if (character.finesse != character.modifiedFinesse) 
            dojo.addClass(`${divId}_finesse_value`, '_7sfs-modified-stat-value');

        if (character.resolve != character.modifiedResolve || character.wounds > 0)
            dojo.addClass(`${divId}_resolve_value`, '_7sfs-modified-stat-value');

        if (character.influence != character.modifiedInfluence)
            dojo.addClass(`${divId}_influence_value`, '_7sfs-modified-stat-value');

        if (!character.wealthCost || character.controllerId) {
            dojo.style( `${divId}_wealth_cost`, 'display', 'none' );
        }

        this.createTooltipForCard(character);

        //Check for any special conditions where a token has to be displayed
        if (character.conditions.includes(this.ADVERSARY_OF_YEVGENI)) {
            //Get the first child of element divId
            const id = `${divId}_yevgeni_adversary`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-yevgeni-adversary-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Chosen Adversary of Yevgeni")}</div>` );
        }
        if (character.conditions.includes(this.MARYAM_BENU_PLEROMA_ABILITY_USED)) {
            //Get the first child of element divId
            const id = `${divId}_maryam_benu_pleroma_ability_used`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-maryam-benu-pleroma-ability-used-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Maryam Benu Pleroma Ability Used")}</div>` );
        }
        if (character.conditions.includes(this.CARMELLA_ABILITY_USED)) {
            const id = `${divId}_carmella_ability_used`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-carmella-ability-used-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Carmella's once-per-Day ability has been used")}</div>` );
        }
        if (character.conditions.includes(this.INDOMITABLE_WILL_CONDITION)) {
            //Get the first child of element divId
            const id = `${divId}_indomitable_will_condition`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-indomitable-will-condition-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("This character has Indomitable Will")}</div>` );
        }
        if (character.conditions.includes(this.CHALLENGER)) {
            id = `${divId}_challenger`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-challenger-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Duel Challenger")}</div>` );
            // WHY: Challenge-type icon is pre-duel only; duel table shows the stat once started.
            if (!this.inDuel) {
                this.placeChallengeStatChip(divId, this.challengeStat || this.gamedatas.challengeStat);
            }
        }
        if (character.conditions.includes(this.DEFENDER)) {
            id = `${divId}_defender`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-defender-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Duel Defender")}</div>` );
            if (!this.inDuel) {
                this.placeChallengeStatChip(divId, this.challengeStat || this.gamedatas.challengeStat);
            }
        }
        if (character.wounds > 0)
        {
            const woundChip = `${divId}_wounds`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: woundChip,
                class: '_7sfs-wound-chip',
            }),  `${divId}_image`, 'last');
            $(woundChip).innerHTML = character.wounds;
            this.addTippyTooltip( woundChip, `<div class='_7sfs-basic-tooltip'>${_("Wounds")}</div>` );
        }

        if (character.reknown > 0) {
            dojo.place( this.format_block( 'jstpl_reknown_chip', {
                id: `${divId}-reknown`,
                amount: character.reknown,
            }),  `${divId}_image`, 'last');
        }

        if (character.engaged) 
            dojo.addClass(`${divId}_image`, '_7sfs-engaged');

        //Display the attachments in front of the character, offset
        character.attachedCards?.forEach((attachment) => {
            let divId = this.createCardId(attachment, attachment.location);
            //If this is a duel character then the attachment will have a different divId 
            // so that it doesn't interfere with the actual attachment in play
            if (character.duelPrefix)
                divId = `${character.duelPrefix}_${attachment.id}`;
            if (attachment.faceDown) 
            {
                const playerInfo = this.gamedatas.players[attachment.controllerId];
                this.createHiddenAttachmentCard(divId, attachment, character.divId, playerInfo.color, inDuel);
            }
            else
            {
                this.createAttachmentCard(divId, attachment, character.divId, inDuel);
            }
        });

        dojo.connect($(divId), 'onclick', this, 'splayAttachments');
    },  

    splayAttachments: function( event )
    {
        const parent = event.target.parentElement;
        // WHY: A highlighted choose-target owns this click (onCardInPlayClicked).
        // That path opens the splay when the character is selected, so this toggle
        // must not also run or it would close the stack on the same click.
        if (!dojo.hasClass(event.target, '_7sfs-selectable') && dojo.hasClass(parent, '_7sfs-attachment-container'))
        {
            this.toggleAttachmentSplay(parent);
        }
    },

    toggleAttachmentSplay: function( container )
    {
        dojo.toggleClass(container, '_7sfs-attachment-container-splayed');
        container.querySelectorAll('._7sfs-attached-card').forEach((card) => {
            dojo.toggleClass(card, '_7sfs-attached-card-splayed');
        });
    },

    openAttachmentSplay: function( container )
    {
        if (!container || !dojo.hasClass(container, '_7sfs-attachment-container'))
            return;

        dojo.addClass(container, '_7sfs-attachment-container-splayed');
        container.querySelectorAll('._7sfs-attached-card').forEach((card) => {
            dojo.addClass(card, '_7sfs-attached-card-splayed');
        });
    },

    createHiddenCard: function( divId, card, targetDiv, playerColor )
    {
        //Set the divId of the card
        card.divId = divId;

        //Add to the card properties cache
        this.cardProperties[card.id] = card;

        dojo.place( this.format_block( 'jstpl_card_hidden', {
            id: divId,
            image: card.cardBackImage,
            player_color: playerColor,
        }), targetDiv, "before" );

        if (card.controllerId === this.player_id)
            this.addTippyTooltip( divId, `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(card.image) + card.image}" />`, this.CARD_TOOLTIP_DELAY);
    },

    createHiddenAttachmentCard: function( divId, attachment, targetDiv, playerColor, inDuel = false )
    {
        //Set the divId of the card
        attachment.divId = divId;

        //Add to the card properties cache
        if (!inDuel)
            this.cardProperties[attachment.id] = attachment;

        //Get the attached character and set up as a container
        if (attachment.attachedToId) 
        {
            const character = this.cardProperties[attachment.attachedToId];
            if (character)
                dojo.addClass(character.divId, '_7sfs-attachment-container');
            else
                attachment.attachedToId = undefined;
        }

        let placement = inDuel ? 'last' : attachment.attachedToId ? 'last' : 'before';
        let attachmentIndex = attachment.attachmentIndex ?? 0;

        dojo.place( this.format_block( 'jstpl_card_hidden_attachment', {
            id: divId,
            attachmentIndex: attachmentIndex,
            image: attachment.cardBackImage,
            player_color: playerColor,
        }), targetDiv, placement );

        dojo.addClass(divId, '_7sfs-attached-card');

        //Show tooltip only to the controller
        if (attachment.controllerId === this.player_id)
            this.addTippyTooltip( divId, `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(attachment.image) + attachment.image}" />`, this.CARD_TOOLTIP_DELAY);
    },

    createEventCard: function( divId, event, targetDiv )
    {
        //Set the divId of the card
        event.divId = divId;

        //Add to the card properties cache
        this.cardProperties[event.id] = event;

        dojo.place( this.format_block( 'jstpl_card_event', {
            id: divId,
            image: this.getCardImageUrlRoot(event.image) + event.image,
            inPlayXImageOffset: event.inPlayXImageOffset ?? 0,
        }), targetDiv, "before" );

        this.createTooltipForCard(event);

        if (event.reknown > 0) {
            divId = `${divId}-reknown`;
            dojo.place( this.format_block( 'jstpl_reknown_chip', {
                id: divId,
                amount: event.reknown,
            }),  `${event.divId}_image`, 'last');
            }
    },  

    createSchemeCard: function( divId, scheme, location )
    {
        //Set the divId of the card
        scheme.divId = divId;

        //Add to the card properties cache
        this.cardProperties[scheme.id] = scheme;

        const playerId = scheme.controllerId;
        const playerInfo = this.gamedatas.players[playerId];

        let position = 'after';
        
        //Is the card in the city due to some effect?
        const schemeInCity = this.isCardInCity(scheme.id);
        if (schemeInCity) {
            position = 'before';
        }

        dojo.place( this.format_block( 'jstpl_card_scheme', {
            id: divId,
            image: this.getCardImageUrlRoot(scheme.image) + scheme.image,
            player_color: playerInfo.color,
            initiative: scheme.initiative,
            panache: this.formatModifer(scheme.panacheModifier),
        }), location, position );

        if (schemeInCity) {
            dojo.addClass(divId, '_7sfs-scheme-container-in-city');
            const img = $(`${divId}_image`);
            dojo.addClass(img, '_7sfs-scheme-in-city');
        }
        else {
            dojo.removeClass(`${divId}-player-color`, '_7sfs-scheme-player-color');
        }
        
        if (scheme.reknown > 0) {
            dojo.place( this.format_block( 'jstpl_reknown_chip', {
                id: `${divId}-reknown`,
                amount: scheme.reknown,
            }),  `${divId}_image`, 'last');
        }

        this.createTooltipForCard(scheme);
    },  

    createAttachmentCard: function( divId, attachment, targetDiv, inDuel = false )
    {
        //Set the divId of the card
        attachment.divId = divId;

        //Add to the card properties cache
        if (!inDuel)
            this.cardProperties[attachment.id] = attachment;

        //Get the attached character and set up as a container
        if (attachment.attachedToId) {
            const character = this.cardProperties[attachment.attachedToId];
            if (character)
                dojo.addClass(character.divId, '_7sfs-attachment-container');
            else
                attachment.attachedToId = undefined;
        }

        let placement = inDuel ? 'last' : attachment.attachedToId ? 'last' : 'before';
        let attachmentIndex = attachment.attachmentIndex ?? 0;

        dojo.place( this.format_block( 'jstpl_card_attachment', {
            id: divId,
            attachmentIndex: attachmentIndex,
            faction: attachment.faction?.toLowerCase(),
            image: this.getCardImageUrlRoot(attachment.image) + attachment.image,
            resolve: this.attachmentFormatModifer(attachment.resolveModifier),
            combat: this.attachmentFormatModifer(attachment.combatModifier),
            finesse: this.attachmentFormatModifer(attachment.finesseModifier),
            influence: this.attachmentFormatModifer(attachment.influenceModifier),
            cost: attachment.wealthCost,
            inPlayXImageOffset: attachment.inPlayXImageOffset ?? 0,
        }), targetDiv, placement );

        if (attachment.controllerId)
        {
            if (attachment.attachedToId)
                dojo.addClass(divId, '_7sfs-attached-card');
            dojo.addClass(`${divId}_wealth_cost`, 'hidden');
        } 

        if (!attachment.showStatModifiers)
        {
            //Remove the class from child elements of the divId
            dojo.removeClass($(`${divId}_resolve`), '_7sfs-card-resolve');
            dojo.removeClass($(`${divId}_wealth_cost`), '_7sfs-card-wealth-cost _7sfs-city-attachment-wealth-cost');
            dojo.removeClass($(`${divId}_combat_box`), '_7sfs-card-stat-box _7sfs-card-combat-box');
            dojo.removeClass($(`${divId}_finesse_box`), '_7sfs-card-stat-box _7sfs-card-finesse-box');
            dojo.removeClass($(`${divId}_influence_box`), '_7sfs-card-stat-box _7sfs-card-influence');

            // WHY: Combat/finesse/influence icon + value styles live on nested
            // divs, so stripping the box classes alone still left icons/dashes.
            dojo.query(`#${divId}_combat_box ._7sfs-card-combat-value`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-combat-value _7sfs-attachment-combat-value');
                node.innerHTML = '';
            });
            dojo.query(`#${divId}_combat_box ._7sfs-card-combat-image`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-combat-image');
            });
            dojo.query(`#${divId}_finesse_box ._7sfs-card-finesse-value`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-finesse-value _7sfs-attachment-finesse-value');
                node.innerHTML = '';
            });
            dojo.query(`#${divId}_finesse_box ._7sfs-card-finesse-image`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-finesse-image');
            });
            dojo.query(`#${divId}_influence_box ._7sfs-card-influence-value`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-influence-value _7sfs-attachment-influence-value');
                node.innerHTML = '';
            });
            dojo.query(`#${divId}_influence_box ._7sfs-card-influence-image`).forEach((node) => {
                dojo.removeClass(node, '_7sfs-card-influence-image');
            });

            dojo.addClass(divId, '_7sfs-attached-card-no-modifiers');
        }
        
        if (attachment.reknown > 0) {
            dojo.place( this.format_block( 'jstpl_reknown_chip', {
                id: `${divId}-reknown`,
                amount: attachment.reknown,
            }),  `${divId}_image`, 'last');
        }

        if (attachment.engaged)
            dojo.addClass(`${divId}_image`, '_7sfs-engaged');

        if (attachment.conditions?.includes(this.SILVER_SPINE_ABILITY_USED)) {
            const id = `${divId}_silver_spine_ability_used`;
            dojo.place( this.format_block( 'jstpl_generic_chip', {
                id: id,
                class: '_7sfs-silver-spine-ability-used-chip',
            }),  `${divId}_image`, 'last');
            this.addTippyTooltip( id, `<div class='_7sfs-basic-tooltip'>${_("Silver Spine's once-per-Day ability has been used")}</div>` );
        }

        this.createTooltipForCard(attachment);
    },

    formatModifer: function( modifier )
    {
        if (modifier > 0) {
            return `+${modifier}`;
        } else {
            return modifier;
        }
    },

    attachmentFormatModifer: function( modifier )
    {
        if (modifier > 0) {
            return `+${modifier}`;
        } else if (modifier === 0) {
            return '-';
        } else {
            return modifier;
        }
    },

    getListofAvailableCityLocationImages: function()
    {
        const playerCount = Object.keys(this.gamedatas.players).length;
        let locations = ['dock-image', 'forum-image', 'bazaar-image'];
        if (playerCount > 2) {
            locations.push('oles-inn-image');
        }
        if (playerCount > 3) {
            locations.push('garden-image');
        }

        return locations;
    },

    getListofOutermostCityLocations: function()
    {
        const playerCount = Object.keys(this.gamedatas.players).length;
        switch (playerCount) {
            case 1:
            case 2:
                return ['dock-image', 'bazaar-image'];
            case 3:
                return ['oles-inn-image', 'bazaar-image'];
            case 4:
                return ['oles-inn-image', 'garden-image'];
        }
    },

    getListOfLocationsAdjacentToLocation: function( location )
    {
        switch (location) {
            case 'dock-image':
                locations = ['forum-image', 'oles-inn-image'];
                break;
            case 'forum-image':
                locations = ['dock-image', 'bazaar-image'];
                break;
            case 'bazaar-image':
                locations = ['forum-image', 'garden-image'];
                break;
            case 'oles-inn-image':
                locations = ['dock-image'];
                break;
            case 'garden-image':
                locations = ['bazaar-image'];
                break;
        }

        const playerCount = Object.keys(this.gamedatas.players).length;

        //Remove The Gardens if there are only 3 players
        if (Object.keys(this.gamedatas.players).length < 4) {
            locations = locations.filter((location) => location !== 'garden-image');
        }

        //Remove Ole's Inn if there are only 2 players
        if (Object.keys(this.gamedatas.players).length < 3) {
            locations = locations.filter((location) => location !== 'oles-inn-image');
        }

        return locations;
    },

    setupNewStockCard: function( cardDiv, cardTypeId, cardId )
    {
        const card = this.cardProperties[cardTypeId];
        // WHY: Mobile #approachDeck uses flex + relative positioning (see
        // 2026-04-07-06-approach-deck-mobile-stacking-bug.md), so ebg.stock
        // weight only affects desktop absolute left/top — not flex visual
        // order. Mirror addCardToDeck weight via CSS order so schemes (and
        // attachments) stay before characters on mobile.
        if (card) {
            cardDiv.style.order = (card.type === 'Scheme' || card.type === 'Attachment') ? '1' : '2';
        }
        if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
            if (card.type === 'Character') {
                this.createTextTooltipForCharacter(card, cardDiv.id);
                return;
            }
            if (card.type === 'Scheme') {
                this.createTextTooltipForScheme(card, cardDiv.id);
                return;
            }
            if (card.type === 'Attachment') {
                this.createTextTooltipForAttachment(card, cardDiv.id);
                return;
            }
            if (card.type === 'Risk') {
                this.createTextTooltipForRisk(card, cardDiv.id);
                return;
            }
            if (card.type === 'Event') {
                this.createTextTooltipForEvent(card, cardDiv.id);
                return;
            }
        }
        this.addTippyTooltip( cardDiv.id, this.buildImageTooltipHtml(card), this.STOCK_CARD_TOOLTIP_DELAY);
    },

    isCardInCity: function( cardId )
    {
        const card = this.cardProperties[cardId];
        return (card.location === this.LOCATION_CITY_DOCKS 
            || card.location === this.LOCATION_CITY_FORUM 
            || card.location === this.LOCATION_CITY_BAZAAR 
            || card.location === this.LOCATION_CITY_OLES_INN 
            || card.location === this.LOCATION_CITY_GOVERNORS_GARDEN);
    },

    isCardInPlay: function( cardId )
    {
        const card = this.cardProperties[cardId];
        return (this.isCardInCity(cardId) || card.location === this.LOCATION_PLAYER_HOME);
    },

    createCardId: function( card, location )
    {
        switch (location) {
            case this.LOCATION_CITY_OLES_INN:
                return card.controllerId ? `${card.controllerId}-${card.id}` : `oles-inn-${card.id}`;
            case this.LOCATION_CITY_DOCKS:
                return card.controllerId ? `${card.controllerId}-${card.id}` : `docks-${card.id}`;
            case this.LOCATION_CITY_FORUM:
                return card.controllerId ? `${card.controllerId}-${card.id}` : `forum-${card.id}`;
            case this.LOCATION_CITY_BAZAAR:
                return card.controllerId ? `${card.controllerId}-${card.id}` : `bazaar-${card.id}`;
            case this.LOCATION_CITY_GOVERNORS_GARDEN:
                return card.controllerId ? `${card.controllerId}-${card.id}` : `garden-${card.id}`;
            case this.LOCATION_PLAYER_HOME:
                return `${card.controllerId}-${card.id}`;
            default:
                return `${card.location}-${card.id}`;
        }
    },

    getTargetElementForLocation: function ( location, playerId = null )
    {
        const isMyCard = playerId != null && this.player_id != null
            && parseInt(playerId) === parseInt(this.player_id);
        switch (location) {
            case this.LOCATION_CITY_OLES_INN:
                return isMyCard ? 'oles-inn-my-cards-endcap' : 'oles-inn-endcap';
            case this.LOCATION_CITY_DOCKS:
                return isMyCard ? 'dock-my-cards-endcap' : 'dock-endcap';
            case this.LOCATION_CITY_FORUM:
                return isMyCard ? 'forum-my-cards-endcap' : 'forum-endcap';
            case this.LOCATION_CITY_BAZAAR:
                return isMyCard ? 'bazaar-my-cards-endcap' : 'bazaar-endcap';
            case this.LOCATION_CITY_GOVERNORS_GARDEN:
                return isMyCard ? 'garden-my-cards-endcap' : 'garden-endcap';
            case this.LOCATION_PLAYER_HOME:
                return `${playerId}-home-anchor`
        }
    },

    makeCityLocationSelectable: function(location) {
        dojo.addClass(location, '_7sfs-selectable');
        dojo.style(location, 'cursor', 'pointer');
        const handle = dojo.connect($(location), 'onclick', this, 'onCityLocationClicked');
        this.connects.push(handle);
    },

    markCityLocationAsChosen: function(location) {
        dojo.addClass(location, '_7sfs-chosen');
    },
    
    makeCardSelectable: function(image) {
        // WHY: Stiletto can destroy the challenger before Accept — cardProperties still
        // holds the card with divId=null; $(null_image) is null.
        if (!image) return;
        dojo.addClass(image, '_7sfs-selectable');
        dojo.style(image, 'cursor', 'pointer');
        const handle = dojo.connect(image, 'onclick', this, 'onCardInPlayClicked');
        this.connects.push(handle);                        
    },   
    
    resetCityLocations: function() {
        const locations = this.getListofAvailableCityLocationImages();
        locations.forEach((location) => {
            dojo.removeClass(location, '_7sfs-selectable');
            dojo.removeClass(location, '_7sfs-selected');
            dojo.removeClass(location, '_7sfs-chosen');
            dojo.style(location, 'cursor', 'default');
        });

        const playerHome = this.getCityLocationElement(this.LOCATION_PLAYER_HOME);
        dojo.removeClass(playerHome, '_7sfs-selectable');
        dojo.removeClass(playerHome, '_7sfs-selected');
        dojo.removeClass(playerHome, '_7sfs-home-endcap-marker');
        dojo.style(playerHome, 'cursor', 'default');
    },
    
    clearCardAsSelectable: function(image) {
        // WHY: Same as makeCardSelectable — destroyed participants leave null DOM nodes.
        if (!image) return;
        dojo.removeClass(image, '_7sfs-selectable');
        dojo.removeClass(image, '_7sfs-selected');
        dojo.removeClass(image, '_7sfs-chosen');
        dojo.style(image, 'cursor', 'default');
    },

    attachCard: function( equipped, attachment) {
        if (!equipped.attachedCards) {
            equipped.attachedCards = [];
        }
        equipped.attachedCards.push(attachment);
        attachment.attachmentIndex = equipped.attachedCards.length;
    },

    unattachCard: function( equipped, attachment) {
        equipped.attachedCards = equipped.attachedCards.filter((card) => card.id !== attachment.id);
        //Reorder the attachmentIndex on the attached cards
        let index = 1;
        equipped.attachedCards.forEach((card) => {
            card.attachmentIndex = index++;
        });
    },

    moveAttachmentsToCharacters: function(list) {
        const attachments = list.filter((card) => card.type === 'Attachment');
        attachments.forEach((attachment, index) => {
            //If the attachment is not attached to a character, then ignore
            if (!attachment.attachedToId) return;
            
            //Remove the attachment from the list
            list = list.filter((card) => card.id !== attachment.id);
            let equipped = list.find((card) => card.id == attachment.attachedToId);
            if (equipped)            
                this.attachCard(equipped, attachment);
        });
        return list;
    },

    orderCardsInLocation: function(list) {
        //Move all the leaders to the beginning of the list
        const leaders = list.filter((card) => card.traits.includes('Leader'));
        list = leaders.concat(list.filter((card) => !card.traits.includes('Leader')));

        //Move all the schemes to the beginning of the list
        const schemes = list.filter((card) => card.type == 'Scheme');
        list = schemes.concat(list.filter((card) => card.type != 'Scheme'));

        //Move all characters that are not controlled to the beginning of the list
        const characters = list.filter((card) => card.type === 'Character' && card.controllerId == 0);
        list = characters.concat(list.filter((card) => card.type !== 'Character' || card.controllerId != 0));

        //Move all the attachments to the beginning of the list
        const attachments = list.filter((card) => card.type === 'Attachment' && card.attachedToId == 0);
        list = attachments.concat(list.filter((card) => card.type !== 'Attachment'));

        //Move all the events to the beginning of the list
        const events = list.filter((card) => card.type === 'Event');
        list = events.concat(list.filter((card) => card.type !== 'Event'));

        return list;
    },

    displayLocationControlChip: function( location ) {
        const controllerId = this.gamedatas.locationControllers[location];
        if (controllerId != 0) 
        {
            const player = this.gamedatas.players[controllerId];
            const imageElement = this.getCityLocationElement(location);
            dojo.place( this.format_block( 'jstpl_location_control_chip', {
                id: imageElement.id,
                player_color: player.color,
            }),  imageElement, 'last');
        }
    },

    displayDuelTable: function(challengeStat, challengerName, defenderName, options) {
        if (this.isDynamicDuelDisplay()) {
            this.displayDuelLineBoard(challengeStat, challengerName, defenderName, options || {});
            return;
        }

        let participantsText = '';
        if (challengerName && defenderName) {
            participantsText = dojo.string.substitute(
                _("A Duel betwixt ${challenger} and ${defender}"),
                {
                    challenger: _(challengerName),
                    defender: _(defenderName),
                }
            );
        }
        dojo.place( this.format_block( 'jstpl_duel_table', {
            challengeStatClass: (challengeStat || '').toLowerCase(),
            participantsText: participantsText,
        }),  'city-wrapper', 'before');
        this.setupDuelScrollSync();
        this.setupDuelExpandPrompt();
        // WHY: Duel table is created on demand; Christmas chase shell lives in the
        // scenery strip above the ledger and needs a boot after place (city chase
        // boots at setup).
        if (this.isHolidayChristmas && this.isHolidayChristmas()) {
            this.setupChristmasChase();
        }
    },

    shouldDisplayDefenderLaneOnTop: function(options) {
        if (this.isSpectator) return false;
        const opts = options || {};
        const challengingPlayerId = opts.challengingPlayerId
            ?? this.gamedatas?.challengingPlayerId
            ?? this.cardProperties[opts.challengerId]?.controllerId;
        const defendingPlayerId = opts.defendingPlayerId
            ?? this.gamedatas?.defendingPlayerId
            ?? this.cardProperties[opts.defenderId]?.controllerId;
        if (!defendingPlayerId) return false;
        return this.player_id == defendingPlayerId && this.player_id != challengingPlayerId;
    },

    displayDuelLineBoard: function(challengeStat, challengerName, defenderName, options) {
        if ($('duel_wrapper')) {
            dojo.destroy('duel_wrapper');
        }

        let participantsText = '';
        if (challengerName && defenderName) {
            participantsText = dojo.string.substitute(
                _("A Duel betwixt ${challenger} and ${defender}"),
                {
                    challenger: _(challengerName),
                    defender: _(defenderName),
                }
            );
        }

        const challengerThreat = options.challengerThreat ?? 0;
        const defenderThreat = options.defenderThreat ?? 0;

        dojo.place(this.format_block('jstpl_duel_line_board', {
            challengeStatClass: (challengeStat || '').toLowerCase(),
            duelStatLabel: _('Duel Stat:'),
            participantsText: participantsText || _('Duel'),
            hideTooltip: _('Hide duel panel'),
            challengerRole: _('Challenger'),
            defenderRole: _('Defender'),
            challengerName: challengerName ? _(challengerName) : '',
            defenderName: defenderName ? _(defenderName) : '',
            threatLabel: _('Threat'),
            challengerThreat: challengerThreat,
            defenderThreat: defenderThreat,
            awaitingText: _('Awaiting pass...'),
        }), 'city-wrapper', 'last');

        // WHY: Show the viewing player's participant on top when they are the defender;
        // spectators, uninvolved players, and the challenger keep Challenger on top.
        if (this.shouldDisplayDefenderLaneOnTop(options)) {
            dojo.place('dl_lane_defender', 'dl_lane_challenger', 'before');
        }

        this.updateDuelLineAnchorThreats(challengerThreat, defenderThreat, 0, 0);

        if (options.challengerId && this.cardProperties[options.challengerId]) {
            this.renderDuelLineActor('challenger', this.cardProperties[options.challengerId]);
        }
        if (options.defenderId && this.cardProperties[options.defenderId]) {
            this.renderDuelLineActor('defender', this.cardProperties[options.defenderId]);
        }

        const toggleBtn = $('dl_toggle_btn');
        if (toggleBtn) {
            toggleBtn.onclick = () => {
                this.setDuelPanelCollapsed(!this._duelPanelCollapsed);
            };
        }
        this.setDuelPanelCollapsed(!!this._duelPanelCollapsed);

        if (this.isHolidayChristmas && this.isHolidayChristmas()) {
            this.setupChristmasChase();
        }
    },

    setDuelPanelCollapsed: function(collapsed) {
        this._duelPanelCollapsed = !!collapsed;
        const overlay = $('duel_wrapper');
        const panel = $('duel_line_panel');
        const btn = $('dl_toggle_btn');
        if (overlay) {
            overlay.classList.toggle('_7sfs-dl-overlay-collapsed', this._duelPanelCollapsed);
        }
        if (panel) {
            panel.classList.toggle('_7sfs-dl-panel-collapsed', this._duelPanelCollapsed);
        }
        if (btn) {
            btn.setAttribute('aria-expanded', this._duelPanelCollapsed ? 'false' : 'true');
            btn.setAttribute('title', this._duelPanelCollapsed ? _('Show duel panel') : _('Hide duel panel'));
            const icon = btn.querySelector('._7sfs-dl-toggle-icon');
            if (icon) {
                icon.innerHTML = this._duelPanelCollapsed ? '&#9662;' : '&#9652;';
            }
        }
        if (!this._duelPanelCollapsed) {
            this.updateDuelLineActorSpacing('challenger');
            this.updateDuelLineActorSpacing('defender');
        }
    },

    renderDuelLineActor: function(side, characterObj, attachments) {
        if (!characterObj) return;
        const containerId = `dl_actor_${side}`;
        const container = $(containerId);
        if (!container) return;

        if (attachments) {
            attachments.forEach((attachment) => {
                if (!this.cardProperties[attachment.id]) {
                    this.cardProperties[attachment.id] = attachment;
                }
            });
        }

        dojo.empty(container);
        const actorCopy = Object.assign({}, characterObj);
        actorCopy.attachedCards = [];
        actorCopy.duelPrefix = `dl_actor_${side}`;
        const actorDivId = `${actorCopy.duelPrefix}_${actorCopy.id}`;

        if (Array.isArray(characterObj.attachedCards)) {
            characterObj.attachedCards.forEach((att) => {
                const attachment = { ...(this.cardProperties[att.id] || att) };
                if (!attachment.attachedToId) {
                    attachment.attachedToId = actorCopy.id;
                }
                this.attachCard(actorCopy, attachment);
            });
        } else if (actorCopy.attachments && actorCopy.attachments.length) {
            actorCopy.attachments.forEach((attachmentId) => {
                if (this.cardProperties[attachmentId]) {
                    const attachment = { ...this.cardProperties[attachmentId] };
                    if (!attachment.attachedToId) {
                        attachment.attachedToId = actorCopy.id;
                    }
                    this.attachCard(actorCopy, attachment);
                }
            });
        }

        this.createCard(actorDivId, actorCopy, containerId, true);
        dojo.addClass(actorDivId, '_7sfs-attachment-container');

        if (this.isCharacterDestroyedOutOfPlay(actorCopy.id)) {
            this.placeDuelDestroyedActorLethalIcon(actorDivId);
        }

        const nameEl = $(`dl_name_${side}`);
        if (nameEl && actorCopy.name) {
            nameEl.innerHTML = _(actorCopy.name);
        }

        this.updateDuelLineActorSpacing(side);
    },

    // WHY: Engaged cards rotate 90deg clockwise around their 110x110 center, so
    // negative-left chips (resolve -15px, stat boxes -10px, condition chips) swing
    // upward above the actor slot and obscure the Challenger/Defender role badge.
    // Combine an engaged-state floor (for mid-transition toggles and collapsed
    // panels) with live DOM measurement across the actor and all its attachments.
    updateDuelLineActorSpacing: function(side, options = {}) {
        const container = $(`dl_actor_${side}`);
        if (!container) return;

        let topOverflow = 0;

        container.querySelectorAll('._7sfs-card._7sfs-engaged').forEach((cardEl) => {
            Array.from(cardEl.children).forEach((child) => {
                const cs = window.getComputedStyle(child);
                if (cs.display === 'none' || cs.visibility === 'hidden') return;
                const ml = parseFloat(cs.marginLeft) || 0;
                const left = cs.left !== 'auto' ? (parseFloat(cs.left) || 0) : 0;
                const protrusion = -(ml + left);
                if (protrusion > topOverflow) {
                    topOverflow = protrusion;
                }
            });
        });

        if (!options.transitioning) {
            const slotRect = container.getBoundingClientRect();
            if (slotRect.height > 0) {
                container.querySelectorAll('*').forEach((el) => {
                    const r = el.getBoundingClientRect();
                    if (r.width === 0 && r.height === 0) return;
                    const overflow = slotRect.top - r.top;
                    if (overflow > topOverflow) {
                        topOverflow = overflow;
                    }
                });
            }
        }

        const marginTop = topOverflow > 0 ? Math.ceil(topOverflow) : 0;
        container.style.marginTop = marginTop > 0 ? `${marginTop}px` : '';
    },

    syncDuelLineCardEngaged: function(cardId, engaged) {
        if (!this.isDynamicDuelDisplay || !this.isDynamicDuelDisplay()) return;
        ['challenger', 'defender'].forEach((side) => {
            const cardImage = $(`dl_actor_${side}_${cardId}_image`);
            if (!cardImage) return;
            if (engaged) {
                dojo.addClass(cardImage, '_7sfs-engaged');
            } else {
                dojo.removeClass(cardImage, '_7sfs-engaged');
            }
            this.updateDuelLineActorSpacing(side, { transitioning: true });
            let settled = false;
            const settle = () => {
                if (settled) return;
                settled = true;
                cardImage.removeEventListener('transitionend', onEnd);
                this.updateDuelLineActorSpacing(side);
            };
            const onEnd = (event) => {
                if (event.target === cardImage && event.propertyName === 'transform') {
                    settle();
                }
            };
            cardImage.addEventListener('transitionend', onEnd);
            setTimeout(settle, 550);
        });
    },

    syncDuelLineActorIfPresent: function(character) {
        if (!character || !this.isDynamicDuelDisplay || !this.isDynamicDuelDisplay()) return;
        ['challenger', 'defender'].forEach((side) => {
            if ($(`dl_actor_${side}_${character.id}`)) {
                this.renderDuelLineActor(side, character);
            }
        });
    },

    // WHY: Update the dueling line participant anchor's wound chip and resolve
    // readout in place (rather than rebuilding the whole actor card + attachments)
    // so mid-duel wounds/heals animate cleanly on the visible overlay.
    syncDuelLineActorWounds: function(character) {
        if (!character || !this.isDynamicDuelDisplay || !this.isDynamicDuelDisplay()) return;
        ['challenger', 'defender'].forEach((side) => {
            const actorDivId = `dl_actor_${side}_${character.id}`;
            const actorImage = $(`${actorDivId}_image`);
            if (!actorImage) return;

            const woundChipId = `${actorDivId}_wounds`;
            let woundChip = $(woundChipId);
            if (character.wounds > 0) {
                if (!woundChip) {
                    dojo.place(this.format_block('jstpl_generic_chip', {
                        id: woundChipId,
                        class: '_7sfs-wound-chip',
                    }), actorImage, 'last');
                    this.addTippyTooltip(woundChipId, `<div class='_7sfs-basic-tooltip'>${_("Wounds")}</div>`);
                    woundChip = $(woundChipId);
                }
                woundChip.innerHTML = character.wounds;
                if (this.animationManager && this.animationManager.animationsActive()) {
                    woundChip.animate([
                        { transform: 'scale(1)' },
                        { transform: 'scale(1.4)' },
                        { transform: 'scale(1)' }
                    ], {
                        duration: 300,
                        easing: 'ease-in-out'
                    });
                }
            } else if (woundChip) {
                dojo.destroy(woundChip);
            }

            const resolveEl = $(`${actorDivId}_resolve_value`);
            if (resolveEl) {
                resolveEl.innerHTML = character.modifiedResolve;
                if (character.modifiedResolve != character.resolve || character.wounds > 0) {
                    dojo.addClass(resolveEl, '_7sfs-modified-stat-value');
                } else {
                    dojo.removeClass(resolveEl, '_7sfs-modified-stat-value');
                }
                if (this.animationManager && this.animationManager.animationsActive()) {
                    resolveEl.animate([
                        { transform: 'scale(1)' },
                        { transform: 'scale(1.4)' },
                        { transform: 'scale(1)' }
                    ], {
                        duration: 300,
                        easing: 'ease-in-out'
                    });
                }
            }
        });
    },

    updateDuelLineAnchorThreats: function(challengerThreat, defenderThreat, challengerLethal, defenderLethal) {
        const cEl = $('dl_threat_challenger');
        if (cEl && challengerThreat !== undefined && challengerThreat !== null) {
            cEl.innerHTML = challengerThreat;
            if (Number(challengerThreat) > 0) {
                dojo.addClass(cEl, '_7sfs-threat-chip-threatened');
            } else {
                dojo.removeClass(cEl, '_7sfs-threat-chip-threatened');
            }
            if (challengerLethal == 1) {
                cEl.innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            }
        }

        const dEl = $('dl_threat_defender');
        if (dEl && defenderThreat !== undefined && defenderThreat !== null) {
            dEl.innerHTML = defenderThreat;
            if (Number(defenderThreat) > 0) {
                dojo.addClass(dEl, '_7sfs-threat-chip-threatened');
            } else {
                dojo.removeClass(dEl, '_7sfs-threat-chip-threatened');
            }
            if (defenderLethal == 1) {
                dEl.innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            }
        }
    },

    // WHY: Same Combat/Finesse/Influence sprites as in-play character stats, in a light-grey
    // circle left of Challenger/Defender chips. Pre-duel only — duel table owns the stat once started.
    placeChallengeStatChip: function(divId, challengeStat) {
        if (!divId || !challengeStat || this.inDuel) return;

        const chipId = `${divId}_challenge_stat`;
        if ($(chipId)) {
            dojo.destroy(chipId);
        }

        const statClass = String(challengeStat).toLowerCase();
        dojo.place( this.format_block( 'jstpl_generic_chip', {
            id: chipId,
            class: '_7sfs-challenge-stat-chip',
        }),  `${divId}_image`, 'last');
        dojo.place(`<div class="_7sfs-card-${statClass}-image"></div>`, chipId);
        this.addTippyTooltip( chipId, `<div class='_7sfs-basic-tooltip'>${_("Challenge Stat")}: ${_(challengeStat)}</div>` );
    },

    // WHY: Live destroy notifs rewrite cardProperties.location to "Player Locker"/
    // "Player Discard". On refresh, corpses are only in gamedatas players' locker/
    // discard arrays (not mirrored into cardProperties — piles open on click).
    // Serialized duel actors keep the round-start city location, so pile membership
    // is the refresh source of truth.
    isCharacterDestroyedOutOfPlay: function(characterId) {
        const idNum = Number(characterId);
        const card = this.cardProperties[characterId];
        if (card && card.location) {
            const loc = String(card.location);
            if (loc === this.LOCATION_PLAYER_LOCKER
                || loc === this.LOCATION_PLAYER_DISCARD
                || loc.indexOf('Locker-') === 0
                || loc.indexOf('Discard-') === 0) {
                return true;
            }
        }

        const players = this.gamedatas && this.gamedatas.players;
        if (!players) return false;
        for (const player of Object.values(players)) {
            if ((player.locker || []).some((c) => Number(c.id) === idNum)) return true;
            if ((player.discard || []).some((c) => Number(c.id) === idNum)) return true;
        }
        return false;
    },

    // WHY: When a participant is destroyed but the duel continues (adversary threat
    // remains — e.g. Stiletto short duel, actor death with leftover pool), their
    // card stays in the Actor column. Overlay the same skull used on lethal threat
    // chips so that corpse still reads as a lethal/threat seat.
    placeDuelDestroyedActorLethalIcon: function(actorDivId) {
        if (!actorDivId) return;
        const imageId = `${actorDivId}_image`;
        if (!$(imageId)) return;

        const chipId = `${actorDivId}_duel_lethal`;
        if ($(chipId)) return;

        dojo.place( this.format_block( 'jstpl_generic_chip', {
            id: chipId,
            class: '_7sfs-duel-actor-lethal-chip',
        }), imageId, 'last');
        $(chipId).innerHTML = '<span class="_7sfs-lethal">&#9760;</span>';

        this.addTippyTooltip( chipId, `<div class='_7sfs-basic-tooltip'>${_("Lethal Threat")}</div>` );
    },

    markDestroyedDuelActorCards: function(characterId) {
        if (!this.inDuel || !characterId) return;
        const idStr = String(characterId);
        dojo.query('._7sfs-duel-round-actor > div').forEach((node) => {
            // WHY: ids are duel_{round}_{characterId} (classic) or dl_actor_{side}_{characterId} (dueling line).
            const parts = (node.id || '').split('_');
            const isClassic = parts.length === 3 && parts[0] === 'duel' && parts[2] === idStr;
            const isLine = parts.length === 4 && parts[0] === 'dl' && parts[1] === 'actor' && parts[3] === idStr;
            if (!isClassic && !isLine) return;
            this.placeDuelDestroyedActorLethalIcon(node.id);
        });
    },

    removeChallengeStatChip: function(divId) {
        if (!divId) return;
        const chipId = `${divId}_challenge_stat`;
        if ($(chipId)) {
            dojo.destroy(chipId);
        }
    },

    // WHY: Shared by duelEnd / reject / cancel / challengeMarkersCleared (Stiletto kills
    // a challenge participant while !IN_DUEL — survivor still has Defender chips).
    clearChallengeParticipantChips: function(challengerId, defenderId) {
        this.challengeStat = null;
        if (this.gamedatas) {
            this.gamedatas.challengeStat = null;
        }

        const challenger = this.cardProperties[challengerId];
        if (challenger)
        {
            challenger.conditions = (challenger.conditions || []).filter(condition => condition !== this.CHALLENGER);
            if (challenger.divId) {
                dojo.destroy(`${challenger.divId}_challenger`);
                this.removeChallengeStatChip(challenger.divId);
            }
            this.refreshTooltipForCard(challenger);
        }

        const defender = this.cardProperties[defenderId];
        if (defender)
        {
            defender.conditions = (defender.conditions || []).filter(condition => condition !== this.DEFENDER);
            if (defender.divId) {
                dojo.destroy(`${defender.divId}_defender`);
                this.removeChallengeStatChip(defender.divId);
            }
            this.refreshTooltipForCard(defender);
        }
    },

    removeAllChallengeStatChips: function() {
        Object.values(this.cardProperties || {}).forEach((character) => {
            if (character?.divId) {
                this.removeChallengeStatChip(character.divId);
            }
        });
    },

    updateChallengeStatChips: function(challengeStat) {
        if (!challengeStat) return;
        this.challengeStat = challengeStat;
        if (this.gamedatas) {
            this.gamedatas.challengeStat = challengeStat;
        }

        // WHY: Once in duel, only the duel table shows the type — do not re-place on characters.
        if (this.inDuel) return;

        Object.values(this.cardProperties || {}).forEach((character) => {
            if (!character?.divId || !character.conditions) return;
            if (character.conditions.includes(this.CHALLENGER) || character.conditions.includes(this.DEFENDER)) {
                this.placeChallengeStatChip(character.divId, challengeStat);
            }
        });
    },

    // WHY: canceled names are stored as "Card: Ability (Canceled)" — strike only the
    // ability portion so the (Canceled) label stays readable.
    formatDuelAbilityNameMarkup: function(name) {
        const marker = '(Canceled)';
        const idx = name.lastIndexOf(marker);
        if (idx < 0)
            return `<div>${name}</div>`;

        const abilityName = name.substring(0, idx).trimEnd();
        return `<div><span class="_7sfs-duel-ability-canceled">${abilityName}</span> ${marker}</div>`;
    },

    setupDuelScrollSync: function() {
        const top = $('duel_scroll_top');
        const bottom = $('duel');
        if (!top || !bottom) return;

        // WHY: guard against feedback loop where one scrollbar fires a scroll event
        // that updates the other, which fires its own scroll event, and so on.
        let syncing = false;
        top.addEventListener('scroll', () => {
            if (syncing) { syncing = false; return; }
            syncing = true;
            bottom.scrollLeft = top.scrollLeft;
        });
        bottom.addEventListener('scroll', () => {
            if (syncing) { syncing = false; return; }
            syncing = true;
            top.scrollLeft = bottom.scrollLeft;
        });
    },

    updateDuelScrollWidth: function() {
        const table = $('duel_table');
        const inner = $('duel_scroll_top_inner');
        if (table && inner)
            inner.style.width = table.scrollWidth + 'px';
    },

    // WHY: Newest rounds insert after the header, so the first rows are always
    // stats + header + recent rounds. Collapse older rounds by default so the
    // ledger does not push the board (and mobile combat hand) off-screen.
    setupDuelExpandPrompt: function() {
        const prompt = $('duel_expand_prompt');
        const table = $('duel_table');
        if (!prompt || !table) return;

        prompt.onclick = () => {
            const collapsed = dojo.hasClass(table, '_7sfs-duel-collapsed');
            if (collapsed) {
                dojo.removeClass(table, '_7sfs-duel-collapsed');
            } else {
                dojo.addClass(table, '_7sfs-duel-collapsed');
            }
            this.updateDuelExpandPrompt();
            this.updateDuelScrollWidth();
        };

        this.updateDuelExpandPrompt();
    },

    updateDuelExpandPrompt: function() {
        const prompt = $('duel_expand_prompt');
        const table = $('duel_table');
        const wrapper = $('duel_wrapper');
        if (!prompt || !table) return;

        const rowCount = table.rows ? table.rows.length : 0;
        // WHY: Only offer expand when there is at least one hidden older round
        // (rows beyond the visible top 5: stats + header + 3 newest rounds).
        if (rowCount <= 5) {
            prompt.style.display = 'none';
            if (wrapper) dojo.removeClass(wrapper, '_7sfs-duel-expand-visible');
            return;
        }

        prompt.style.display = '';
        if (wrapper) dojo.addClass(wrapper, '_7sfs-duel-expand-visible');
        if (dojo.hasClass(table, '_7sfs-duel-collapsed')) {
            prompt.innerHTML = _('Show earlier rounds') + ' ▾';
        } else {
            prompt.innerHTML = _('Hide earlier rounds') + ' ▴';
        }
    },

    displayDuelRow: function(row)
    {
        if (this.isDynamicDuelDisplay()) {
            this.displayDuelLineRound(row);
            return;
        }

        const headerRow = $('duel_header_row');

        var maneuvers = row.maneuverNames;
        if (!maneuvers)
            maneuvers = [];
        else
            //Surround the maneuver names with div tags
            maneuvers = maneuvers.map((maneuver) => this.formatDuelAbilityNameMarkup(maneuver));

        var techniques = row.techniqueNames;
        if (!techniques)
            techniques = [];
        else
            //Surround the technique names with div tags
            techniques = techniques.map((technique) => this.formatDuelAbilityNameMarkup(technique));

        let techniqueMarkup = '';
        techniques.forEach((technique) => {
            techniqueMarkup += technique;
        });

        let maneuverMarkup = '';
        maneuvers.forEach((maneuver) => {
            maneuverMarkup += maneuver;
        });

        dojo.place( this.format_block( 'jstpl_duel_round', {
            round: row.round,
            challengerName: row.challengerName,
            startingChallengerThreat: row.startingChallengerThreat,
            defenderName: row.defenderName,
            startingDefenderThreat: row.startingDefenderThreat,
            combatRiposte: row.combatRiposte ?? 0,
            combatParry: row.combatParry ?? 0,
            combatThrust: row.combatThrust ?? 0,
            technique: techniques.length > 0 ? techniqueMarkup : 'Not Chosen',
            techniqueRiposte: row.techniqueRiposte ?? 0,
            techniqueParry: row.techniqueParry ?? 0,
            techniqueThrust: row.techniqueThrust ?? 0,
            maneuver: maneuvers.length > 0 ? maneuverMarkup : 'Not Chosen',
            maneuverRiposte: row.maneuverRiposte ?? 0,
            maneuverParry: row.maneuverParry ?? 0,
            maneuverThrust: row.maneuverThrust ?? 0,
            endingChallengerThreat: row.endingChallengerThreat,
            endingDefenderThreat: row.endingDefenderThreat,
            wounds: row.wounds,
        }),  headerRow, 'after');

        if (row.attachments)
            row.attachments.forEach((attachment) => {
                if (!this.cardProperties[attachment.id])
                    this.cardProperties[attachment.id] = attachment;
            });

        let containerDivId = `duel_round_${row.round}_actor`;
        row.actor.duelPrefix = `duel_${row.round}`;
        let actorDivId = `${row.actor.duelPrefix}_${row.actor.id}`;

        row.actor.attachments.forEach((attachmentId) => {
            const attachment = { ...this.cardProperties[attachmentId] };
            if (!attachment.attachedToId)
                attachment.attachedToId = row.actor.id;
            this.attachCard(row.actor, attachment);
        });
        this.createCard(actorDivId, row.actor, containerDivId, true);
        dojo.addClass(actorDivId, '_7sfs-attachment-container');

        // WHY: Serialized actor_location is a round-start snapshot; live cardProperties
        // has Locker/Discard after destroy. Stiletto / actor-death+continuing-threat
        // leave a corpse in the Actor column for later rounds.
        if (this.isCharacterDestroyedOutOfPlay(row.actor.id)) {
            this.placeDuelDestroyedActorLethalIcon(actorDivId);
        }

        const combatCards = row.combatCards;
        if (combatCards)
        {
            var dashedRiposte = true;
            var dashedParry = true;
            var dashedThrust = true;

            const divId = `duel_round_${row.round}_combat`;
            $(divId).innerHTML = '';
            combatCards.forEach((combatCard) => 
            {                
                dojo.place( this.format_block('jstpl_row_combat_card', { 
                    round: row.round,
                    id: combatCard.id,
                    image: this.getCardImageUrlRoot(combatCard.image) + combatCard.image 
                }),  divId, 'last');

                const cardDivId = `duel_round_${row.round}_combat_card_${combatCard.id}`;
                this.addTippyTooltip(cardDivId, `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(combatCard.image) + combatCard.image}" />`, this.CARD_TOOLTIP_DELAY);
                if (row.gambled)
                {
                    dojo.addClass(cardDivId, '_7sfs-engaged');
                    dojo.addClass(cardDivId, '_7sfs-duel-row-combat-card-gambled');
                }

                if (! combatCard.dashedRiposte)
                    dashedRiposte = false;
                if (! combatCard.dashedParry)
                    dashedParry = false;
                if (! combatCard.dashedThrust)
                    dashedThrust = false;
            });

            if (dashedRiposte)
            {
                const riposteSpan = $(`duel_round_${row.round}_combat_riposte`);
                riposteSpan.innerHTML = '&mdash;';
                riposteSpan.style.color = 'red';
            }
            if (dashedParry)
            {
                const parrySpan = $(`duel_round_${row.round}_combat_parry`);
                parrySpan.innerHTML = '&mdash;';
                parrySpan.style.color = 'red';
            }
            if (dashedThrust)
            {
                const thrustSpan = $(`duel_round_${row.round}_combat_thrust`);
                thrustSpan.innerHTML = '&mdash;';
                thrustSpan.style.color = 'red';
            }
        }

        if (!row.combatCards)
        {
            dojo.addClass(`duel_round_${row.round}_combat`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_combat_stats`, '_7sfs-ability-not-chosen');
        }
        if (!row.techniqueNames)
        {
            dojo.addClass(`duel_round_${row.round}_technique`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_technique_stats`, '_7sfs-ability-not-chosen');
        }
        if (!row.maneuverNames)
        {
            dojo.addClass(`duel_round_${row.round}_maneuver`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_maneuver_stats`, '_7sfs-ability-not-chosen');
        }

        if (row.startingChallengerThreat > 0)
            dojo.addClass(`duel_round_${row.round}_starting_challenger_threat`, '_7sfs-threat-chip-threatened');
        if (row.startingDefenderThreat > 0)
            dojo.addClass(`duel_round_${row.round}_starting_defender_threat`, '_7sfs-threat-chip-threatened');
        if (row.endingChallengerThreat > 0)
            dojo.addClass(`duel_round_${row.round}_ending_challenger_threat`, '_7sfs-threat-chip-threatened');
        if (row.endingDefenderThreat > 0)
            dojo.addClass(`duel_round_${row.round}_ending_defender_threat`, '_7sfs-threat-chip-threatened');

        // WHY starting + ending: lethal is a property of the side's pool for the round
        // (carried into N+1 starting from N ending). Only painting ending left Round N+1
        // Starting Threat Pool without the skull even when the flag was set.
        if (row.challengerThreatIsLethal == 1)
        {
            $(`duel_round_${row.round}_starting_challenger_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            $(`duel_round_${row.round}_ending_challenger_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
        }
        if (row.defenderThreatIsLethal == 1)
        {
            $(`duel_round_${row.round}_starting_defender_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            $(`duel_round_${row.round}_ending_defender_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
        }

        if (row.actorId === row.challengerId)
        {
            dojo.addClass(`duel_round_${row.round}_starting_challenger_threat_row`, '_7sfs-duel-acting-character');
            dojo.addClass(`duel_round_${row.round}_ending_challenger_threat_row`, '_7sfs-duel-acting-character');
            
        }
        if (row.actorId == row.defenderId)
        {
            dojo.addClass(`duel_round_${row.round}_starting_defender_threat_row`, '_7sfs-duel-acting-character');
            dojo.addClass(`duel_round_${row.round}_ending_defender_threat_row`, '_7sfs-duel-acting-character');
        }

        this.addTippyTooltip(`duel_round_${row.round}_wounds`, `<div class='_7sfs-basic-tooltip'>${_("The amount of wounds the Actor took, or will take, for this round")}</div>` );

        this.updateDuelScrollWidth();
        this.updateDuelExpandPrompt();
    },

    displayDuelLineRound: function(row) {
        const isChallenger = String(row.actorId) === String(row.challengerId);
        const side = isChallenger ? 'challenger' : 'defender';
        const otherSide = isChallenger ? 'defender' : 'challenger';

        const roundPill = $('dl_current_round');
        if (roundPill) {
            roundPill.innerHTML = dojo.string.substitute(_('Round ${round}'), { round: row.round });
            roundPill.style.display = '';
        }

        const activeLane = $(`dl_lane_${side}`);
        const inactiveLane = $(`dl_lane_${otherSide}`);
        if (activeLane) dojo.addClass(activeLane, '_7sfs-dl-lane-active');
        if (inactiveLane) dojo.removeClass(inactiveLane, '_7sfs-dl-lane-active');

        if (row.actor) {
            // WHY: row.actor is unserialized from duel_round.actor_serialized (a
            // round-start snapshot). Prefer live cardProperties when the character
            // is still in play so mid-round en garde/engage/attachment/stat changes
            // survive page refresh; fall back to row.actor for destroyed corpses
            // which are not mirrored into cardProperties on refresh.
            const liveActor = (!this.isCharacterDestroyedOutOfPlay(row.actor.id) && this.cardProperties[row.actor.id])
                || row.actor;
            this.renderDuelLineActor(side, liveActor, row.attachments);
        }
        // Ensure opponent anchor card is populated if not yet rendered
        const otherActorContainer = $(`dl_actor_${otherSide}`);
        const otherId = isChallenger ? row.defenderId : row.challengerId;
        if (otherActorContainer && !otherActorContainer.children.length && otherId && this.cardProperties[otherId]) {
            this.renderDuelLineActor(otherSide, this.cardProperties[otherId]);
        }

        const track = $(`dl_track_${side}`);
        if (!track) return;

        const emptyMsg = track.querySelector('._7sfs-dl-track-empty');
        if (emptyMsg) {
            dojo.destroy(emptyMsg);
        }

        dojo.query('._7sfs-dl-round._7sfs-dl-round-current').forEach((node) => {
            dojo.removeClass(node, '_7sfs-dl-round-current');
        });

        const rawManeuvers = row.realManeuverNames !== undefined ? row.realManeuverNames : row.maneuverNames;
        const maneuvers = (rawManeuvers || []).map((m) => this.formatDuelAbilityNameMarkup(m));
        const rawTechniques = row.realTechniqueNames !== undefined ? row.realTechniqueNames : row.techniqueNames;
        const techniques = (rawTechniques || []).map((t) => this.formatDuelAbilityNameMarkup(t));
        const notes = (row.combatNotes || []).map((n) => `<div class="_7sfs-dl-note-item">${n}</div>`);

        const noneText = _('None');
        dojo.place(this.format_block('jstpl_duel_line_round', {
            round: row.round,
            roundLabel: dojo.string.substitute(_('Round ${round}'), { round: row.round }),
            woundsLabel: _('Wounds'),
            wounds: row.wounds ?? 0,
            notChosenText: _('No Card'),
            combatRiposte: row.combatRiposte ?? 0,
            combatParry: row.combatParry ?? 0,
            combatThrust: row.combatThrust ?? 0,
            notesLabel: _('Card Effects'),
            notesDisplay: notes.length > 0 ? '' : 'display:none;',
            notesMarkup: notes.join(''),
            maneuverLabel: _('Maneuver'),
            maneuver: maneuvers.length > 0 ? maneuvers.join('') : noneText,
            maneuverRiposte: row.maneuverRiposte ?? 0,
            maneuverParry: row.maneuverParry ?? 0,
            maneuverThrust: row.maneuverThrust ?? 0,
            techniqueLabel: _('Technique'),
            technique: techniques.length > 0 ? techniques.join('') : noneText,
            techniqueRiposte: row.techniqueRiposte ?? 0,
            techniqueParry: row.techniqueParry ?? 0,
            techniqueThrust: row.techniqueThrust ?? 0,
            riposteTitle: _('Riposte'),
            parryTitle: _('Parry'),
            thrustTitle: _('Thrust'),
            startThreatLabel: _('Start'),
            endThreatLabel: _('End'),
            challengerLabel: _('Challenger'),
            defenderLabel: _('Defender'),
            startingChallengerThreat: row.startingChallengerThreat ?? 0,
            startingDefenderThreat: row.startingDefenderThreat ?? 0,
            endingChallengerThreat: row.endingChallengerThreat ?? 0,
            endingDefenderThreat: row.endingDefenderThreat ?? 0,
        }), track, 'last');

        const roundEl = $(`dl_round_${row.round}`);
        if (roundEl) {
            dojo.addClass(roundEl, '_7sfs-dl-round-current');
        }

        const combatCards = row.combatCards;
        if (combatCards && combatCards.length) {
            let dashedRiposte = true;
            let dashedParry = true;
            let dashedThrust = true;

            const divId = `duel_round_${row.round}_combat`;
            $(divId).innerHTML = '';
            combatCards.forEach((combatCard) => {
                dojo.place(this.format_block('jstpl_row_combat_card', {
                    round: row.round,
                    id: combatCard.id,
                    image: this.getCardImageUrlRoot(combatCard.image) + combatCard.image,
                }), divId, 'last');

                const cardDivId = `duel_round_${row.round}_combat_card_${combatCard.id}`;
                this.addTippyTooltip(
                    cardDivId,
                    `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(combatCard.image) + combatCard.image}" />`,
                    this.CARD_TOOLTIP_DELAY
                );
                if (row.gambled) {
                    dojo.addClass(cardDivId, '_7sfs-engaged');
                    dojo.addClass(cardDivId, '_7sfs-duel-row-combat-card-gambled');
                }

                if (!combatCard.dashedRiposte) dashedRiposte = false;
                if (!combatCard.dashedParry) dashedParry = false;
                if (!combatCard.dashedThrust) dashedThrust = false;
            });

            if (dashedRiposte) {
                const riposteSpan = $(`duel_round_${row.round}_combat_riposte`);
                riposteSpan.innerHTML = '&mdash;';
                riposteSpan.style.color = 'red';
            }
            if (dashedParry) {
                const parrySpan = $(`duel_round_${row.round}_combat_parry`);
                parrySpan.innerHTML = '&mdash;';
                parrySpan.style.color = 'red';
            }
            if (dashedThrust) {
                const thrustSpan = $(`duel_round_${row.round}_combat_thrust`);
                thrustSpan.innerHTML = '&mdash;';
                thrustSpan.style.color = 'red';
            }
        } else {
            dojo.addClass(`duel_round_${row.round}_combat`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_combat_stats`, '_7sfs-ability-not-chosen');
        }

        if (!techniques.length) {
            dojo.addClass(`duel_round_${row.round}_technique`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_technique_stats`, '_7sfs-ability-not-chosen');
        }
        if (!maneuvers.length) {
            dojo.addClass(`duel_round_${row.round}_maneuver`, '_7sfs-ability-not-chosen');
            dojo.addClass(`duel_round_${row.round}_maneuver_stats`, '_7sfs-ability-not-chosen');
        }

        if (row.startingChallengerThreat > 0) {
            dojo.addClass(`duel_round_${row.round}_starting_challenger_threat`, '_7sfs-threat-chip-threatened');
        }
        if (row.startingDefenderThreat > 0) {
            dojo.addClass(`duel_round_${row.round}_starting_defender_threat`, '_7sfs-threat-chip-threatened');
        }
        if (row.endingChallengerThreat > 0) {
            dojo.addClass(`duel_round_${row.round}_ending_challenger_threat`, '_7sfs-threat-chip-threatened');
        }
        if (row.endingDefenderThreat > 0) {
            dojo.addClass(`duel_round_${row.round}_ending_defender_threat`, '_7sfs-threat-chip-threatened');
        }
        if (row.challengerThreatIsLethal == 1) {
            $(`duel_round_${row.round}_starting_challenger_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            $(`duel_round_${row.round}_ending_challenger_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
        }
        if (row.defenderThreatIsLethal == 1) {
            $(`duel_round_${row.round}_starting_defender_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
            $(`duel_round_${row.round}_ending_defender_threat`).innerHTML += '<span class="_7sfs-lethal">&#9760;</span>';
        }

        this.updateDuelLineAnchorThreats(
            row.endingChallengerThreat,
            row.endingDefenderThreat,
            row.challengerThreatIsLethal,
            row.defenderThreatIsLethal
        );

        this.addTippyTooltip(
            `duel_round_${row.round}_wounds`,
            `<div class='_7sfs-basic-tooltip'>${_("The amount of wounds the Actor took, or will take, for this round")}</div>`
        );

        track.scrollLeft = track.scrollWidth;
    },

    showApproachDeckAtTop: function() {
        const container = $('approachDeck-container');
        if (!container) return;

        const firstRect = container.getBoundingClientRect();
        dojo.place('approachDeck-container', 'city-wrapper', 'before');
        dojo.removeClass('approachDeck-container', '_7sfs-dimmed');

        if (this.animationManager && this.animationManager.animationsActive()) {
            const lastRect = container.getBoundingClientRect();
            const deltaY = firstRect.top - lastRect.top;
            if (deltaY !== 0) {
                container.animate([
                    { transform: `translateY(${deltaY}px)`, opacity: 0.5 },
                    { transform: 'translateY(0)', opacity: 1 }
                ], { duration: 500, easing: 'ease-in-out' });
            }
        }
    },

    showApproachDeckAtBottom: function() {
        const container = $('approachDeck-container');
        if (!container) return;

        const firstRect = container.getBoundingClientRect();
        dojo.place('approachDeck-container', 'hand_anchor', 'before');
        dojo.addClass('approachDeck-container', '_7sfs-dimmed');

        if (this.animationManager && this.animationManager.animationsActive()) {
            const lastRect = container.getBoundingClientRect();
            const deltaY = firstRect.top - lastRect.top;
            if (deltaY !== 0) {
                container.animate([
                    { transform: `translateY(${deltaY}px)`, opacity: 1 },
                    { transform: 'translateY(0)', opacity: 0.5 }
                ], { duration: 500, easing: 'ease-in-out' });
            }
        }
    },

    getCityLocationElement: function(location) {
        return dojo.query(`[data-location="${location}"]`)[0];
    },

    highlightCharacterChosen: function(cardId) {
        const card = this.cardProperties[cardId];
        if (!card) return;
        const image = $(`${card.divId}_image`);
        dojo.addClass(image, '_7sfs-chosen');
    },  

    highlightCardsAsChosen: function(ids) {
        ids.forEach((id) => {
            const card = this.cardProperties[id];
            if (!card) return;
            const image = $(`${card.divId}_image`);
            dojo.addClass(image, '_7sfs-chosen');
        });
        this.clientStateArgs.ids = ids;
    },

    highlightCardsAsSelectable: function(ids) {
        ids.forEach((id) => {
            const card = this.cardProperties[id];
            if (!card) return;
            const image = $(`${card.divId}_image`);
            this.clearCardAsSelectable(image);
            this.makeCardSelectable(image);
        });
        this.clientStateArgs.ids = ids;
    },

    unhighlightCharacterChosen: function(id) {
        const card = this.cardProperties[id];
        if (!card) return;
        const image = $(`${card.divId}_image`);
        dojo.removeClass(image, '_7sfs-chosen');
    },

    unhighlightCards: function(ids) {
        ids.forEach((id) => {
            const card = this.cardProperties[id];
            if (!card) return;
            const image = $(`${card.divId}_image`);
            this.clearCardAsSelectable(image);
        });
    },
    
    makeHomeEndcapMarkerSelectable: function() {
        var home = $(`${this.getActivePlayerId()}-home-anchor`);
        dojo.addClass(home, '_7sfs-home-endcap-marker');
        dojo.addClass(home, '_7sfs-selectable');
        dojo.style(home, 'cursor', 'pointer');
        const handle = dojo.connect($(home), 'onclick', this, 'onCityLocationClicked');
        this.connects.push(handle);                
    },

    getCardImageUrlRoot: function(cardImage) {
        return cardImage.startsWith('img/') ? g_gamethemeurl : 'https://dtdb.co/images/7s5s/en/';
    },

    crewCapCheck: function() {
        const player = this.gamedatas.players[this.player_id];
        const leader = player.leader;
        const crewCap = leader.modifiedCrewCap;

        // WHY: Exclude Brutes — they do not count against Crew Cap (matches getCharacterCountByPlayerId).
        const characters = Object.values(this.cardProperties).filter((card) => 
            (card.type === 'Character' || card.type === 'Leader')
            && card.controllerId === this.player_id
            && this.isCardInPlay(card.id)
            && !(card.traits && card.traits.includes('Brute')));
        return characters.length + 1 <= crewCap; // +1 for the character being recruited
    },

    // WHY: Shared confirm dialog for any recruit-style path (basic Recruit, Cirilo, Kaspar, Filling the Ranks).
    withCrewCapWarning: function(callback) {
        if (!this.crewCapCheck()) {
            this.confirmationDialog(_("You will exceed your crew cap if you Recruit. Are you sure you want to continue?"), callback);
        } else {
            callback();
        }
    },

    basicRecruitActionCrewCapCheck: function() {
        this.withCrewCapWarning(() => this.bgaPerformAction('actHighDramaRecruitActionStart', {}));
    },

    // WHY: Soft warn for new players before basic Claim engages into a pressure they
    // will lose on standing Influence. Same confirm-dialog shape as crew-cap recruit.
    // Uses locationInfluenceTotals chips (getInfluencePressureValue + standing auras).
    // Strict highest wins; ties fail — matches normal pressureLocation (not win-ties flags).
    basicClaimWouldSucceedAtLocation: function(location) {
        const totalsByLocation = this.gamedatas.locationInfluenceTotals;
        if (!location || !totalsByLocation) {
            return true;
        }

        const totals = totalsByLocation[location];
        if (!totals || totals.length === 0) {
            return true;
        }

        const myId = Number(this.player_id);
        const mine = totals.find((entry) => Number(entry.playerId) === myId);
        const myInfluence = mine ? Number(mine.influence) : 0;

        return totals.every((entry) =>
            Number(entry.playerId) === myId || Number(entry.influence) < myInfluence
        );
    },

    withBasicClaimFailWarning: function(callback, performerId) {
        const performer = performerId ? this.cardProperties[performerId] : null;
        const location = performer ? performer.location : null;

        if (location && !this.basicClaimWouldSucceedAtLocation(location)) {
            this.confirmationDialog(
                _("Your Influence pressure at this location will not succeed. Are you sure you want to continue?"),
                callback
            );
        } else {
            callback();
        }
    },

    // WHY: Mirrors Reaction_AttachmentTypeLimit — after equip, >1 non-OffHand Weapon/Armor/Attire
    // of the same type, or >1 OffHand, forces a discard pick. Warn before paying so the player
    // is not surprised. OffHands do not count against the typed slots (same as the reaction).
    // Returns the conflicting type label (Weapon/Armor/Attire/Offhand) or null if OK.
    attachmentTypeLimitConflict: function(performerId, attachment) {
        if (!performerId || !attachment) {
            return null;
        }

        const performer = this.cardProperties[performerId];
        if (!performer) {
            return null;
        }

        // WHY attachedCards not attachments: server property array `attachments` is id[] and
        // goes stale — notif_attachmentEquipped / attachCard only maintain attachedCards
        // (full objects). Using attachments missed the first Sabre on Soline (_04054/_01089).
        const existing = Array.isArray(performer.attachedCards)
            ? performer.attachedCards
            : (Array.isArray(performer.attachments)
                ? performer.attachments.map((id) => this.cardProperties[id]).filter(Boolean)
                : []);

        if (attachment.offHand) {
            return existing.some((a) => a.offHand) ? _('Offhand') : null;
        }

        const traits = attachment.traits || [];
        const limitedTypes = ['Weapon', 'Armor', 'Attire'];
        for (const type of limitedTypes) {
            if (!traits.includes(type)) {
                continue;
            }
            const sameType = existing.some((a) =>
                !a.offHand && Array.isArray(a.traits) && a.traits.includes(type)
            );
            if (sameType) {
                return _(type);
            }
        }

        return null;
    },

    withAttachmentTypeLimitWarning: function(callback, performerId, attachment) {
        const conflictType = this.attachmentTypeLimitConflict(performerId, attachment);
        if (conflictType) {
            this.confirmationDialog(
                dojo.string.substitute(
                    _("Equipping this will require discarding a ${type}. Are you sure you want to continue?"),
                    { type: conflictType }
                ),
                callback
            );
        } else {
            callback();
        }
    },

    displayForumInterveneList: function(interveneList) {
        this.removeForumInterveneList();

        if (!interveneList || interveneList.length === 0) {
            return;
        }

        const forumImage = $('forum-image');
        if (!forumImage) return;

        dojo.place(this.format_block('jstpl_forum_parley_gone_wrong_intervene_list', {}), forumImage, 'first');

        const container = $('forum-parley-intervene-list');
        interveneList.forEach((entry) => {
            const span = dojo.create('span', {
                innerHTML: entry.playerName,
                style: `color:#${entry.playerColor}`,
            }, container);
        });

        this.addTippyTooltip('forum-parley-intervene-list', `<div class='_7sfs-basic-tooltip'>${_('Parley Gone Wrong - These players are allowed to Intervene')}</div>`);
    },

    removeForumInterveneList: function() {
        const existing = $('forum-parley-intervene-list');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    // WHY: Reminder that Motion to Delay locked this location from being claimed.
    // Same overlay shape as Parley Gone Wrong's Forum intervene list.
    displayMotionToDelayLabel: function(locationName) {
        this.removeMotionToDelayLabel();

        if (!locationName) {
            return;
        }

        const imageElement = this.getCityLocationElement(locationName);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_motion_to_delay_label', {}), imageElement, 'first');

        const container = $('motion-to-delay-label');
        dojo.create('span', {
            innerHTML: _('Motion to Delay'),
            style: 'color: #ffffff',
        }, container);

        this.addTippyTooltip('motion-to-delay-label', `<div class='_7sfs-basic-tooltip'>${_('Motion to Delay - This location cannot be controlled')}</div>`);
    },

    removeMotionToDelayLabel: function() {
        const existing = $('motion-to-delay-label');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    // WHY: Standing Influence totals per city location (Parley-style overlay,
    // top-left white). Values are getInfluencePressureValue sums (claim-relevant).
    // Viewer-first order is done here (not in PHP notify->all) so each client
    // sees their own total first.
    // WHY also cache on gamedatas: basicClaimWouldSucceedAtLocation reads this;
    // setup already has it, but locationInfluenceTotalsUpdated only used to redraw.
    displayLocationInfluenceTotals: function(locationInfluenceTotals) {
        this.removeLocationInfluenceTotals();

        if (!locationInfluenceTotals) {
            return;
        }

        this.gamedatas.locationInfluenceTotals = locationInfluenceTotals;

        const viewerId = Number(this.player_id);

        Object.keys(locationInfluenceTotals).forEach((locationName) => {
            const totals = locationInfluenceTotals[locationName];
            if (!totals || totals.length === 0) {
                return;
            }

            const imageElement = this.getCityLocationElement(locationName);
            if (!imageElement) return;

            // WHY: Stable sort — viewer first, everyone else keeps server turn_order.
            const ordered = totals.slice();
            if (viewerId) {
                ordered.sort((a, b) => {
                    const aMine = Number(a.playerId) === viewerId ? 0 : 1;
                    const bMine = Number(b.playerId) === viewerId ? 0 : 1;
                    return aMine - bMine;
                });
            }

            const id = locationName.replace(/[^a-zA-Z0-9]/g, '_');
            dojo.place(this.format_block('jstpl_location_influence_list', { id }), imageElement, 'first');

            const container = $(`location-influence-list-${id}`);
            // WHY: &nbsp; (not ' ') so the gap survives even if CSS ever goes back to flex.
            container.innerHTML = ordered.map((entry) =>
                `<span style="color:#${entry.playerColor}">${entry.influence}</span>`
            ).join('&nbsp;');

            this.addTippyTooltip(
                `location-influence-list-${id}`,
                `<div class='_7sfs-basic-tooltip'>${_('Current Player Influence Totals')}</div>`
            );
        });
    },

    removeLocationInfluenceTotals: function() {
        dojo.query('._7sfs-location-influence-list').forEach(dojo.destroy);
    },

    displaySirensScreamUsedList: function(cardId, usedList) {
        this.removeSirensScreamUsedList();

        if (!usedList || usedList.length === 0) {
            return;
        }

        const card = this.cardProperties[cardId];
        if (!card || !card.divId) return;

        const imageElement = $(`${card.divId}_image`);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_sirens_scream_used_list', {}), imageElement, 'last');

        const container = $('sirens-scream-used-list');
        usedList.forEach((entry) => {
            dojo.create('span', {
                innerHTML: entry.playerName,
                style: `color:#${entry.playerColor}`,
            }, container);
        });

        this.addTippyTooltip('sirens-scream-used-list', `<div class='_7sfs-basic-tooltip'>${_("Siren's Scream - Players who have taken a Renown this Day")}</div>`);
    },

    removeSirensScreamUsedList: function() {
        const existing = $('sirens-scream-used-list');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    displayCrabsInABucketUsedList: function(cardId, usedList) {
        this.removeCrabsInABucketUsedList();

        if (!usedList || usedList.length === 0) {
            return;
        }

        const card = this.cardProperties[cardId];
        if (!card || !card.divId) return;

        const imageElement = $(`${card.divId}_image`);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_crabs_in_a_bucket_used_list', {}), imageElement, 'last');

        const container = $('crabs-in-a-bucket-used-list');
        usedList.forEach((entry) => {
            dojo.create('span', {
                innerHTML: entry.playerName,
                style: `color:#${entry.playerColor}`,
            }, container);
        });

        this.addTippyTooltip('crabs-in-a-bucket-used-list', `<div class='_7sfs-basic-tooltip'>${_("Crabs in a Bucket - Players who have used this Action this Day")}</div>`);
    },

    removeCrabsInABucketUsedList: function() {
        const existing = $('crabs-in-a-bucket-used-list');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    displayEarlyMorningArrangementsUsedList: function(cardId, usedList) {
        this.removeEarlyMorningArrangementsUsedList();

        if (!usedList || usedList.length === 0) {
            return;
        }

        const card = this.cardProperties[cardId];
        if (!card || !card.divId) return;

        const imageElement = $(`${card.divId}_image`);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_early_morning_arrangements_used_list', {}), imageElement, 'last');

        const container = $('early-morning-arrangements-used-list');
        usedList.forEach((entry) => {
            dojo.create('span', {
                innerHTML: entry.playerName,
                style: `color:#${entry.playerColor}`,
            }, container);
        });

        this.addTippyTooltip('early-morning-arrangements-used-list', `<div class='_7sfs-basic-tooltip'>${_("Early Morning Arrangements - Players who have used this Action this Day")}</div>`);
    },

    removeEarlyMorningArrangementsUsedList: function() {
        const existing = $('early-morning-arrangements-used-list');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    displayLocationActionUsedList: function(actionId, locationName, usedList) {
        this.removeLocationActionUsedList(actionId);

        if (!usedList || usedList.length === 0) {
            return;
        }

        const imageElement = this.getCityLocationElement(locationName);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_location_action_used_list', { actionId }), imageElement, 'last');

        const container = $(`location-action-used-list-${actionId}`);
        usedList.forEach((entry) => {
            const spanId = `location-action-used-list-${actionId}-player-${entry.playerId}`;
            dojo.create('span', {
                id: spanId,
                innerHTML: entry.playerName,
                style: `color:#${entry.playerColor}`,
            }, container);
            this.addTippyTooltip(spanId, `<div class='_7sfs-basic-tooltip'>${_('This player has taken the action for this location to Draw a Card')}</div>`);
        });
    },

    removeLocationActionUsedList: function(actionId) {
        const existing = $(`location-action-used-list-${actionId}`);
        if (existing) {
            dojo.destroy(existing);
        }
    },

    displayCatsEmbargoCardName: function(cardId, embargoedCardName) {
        this.removeCatsEmbargoCardName();

        if (!embargoedCardName) {
            return;
        }

        const card = this.cardProperties[cardId];
        if (!card || !card.divId) return;

        const imageElement = $(`${card.divId}_image`);
        if (!imageElement) return;

        dojo.place(this.format_block('jstpl_cats_embargo_card_name', {}), imageElement, 'last');

        const container = $('cats-embargo-card-name');
        dojo.create('span', {
            innerHTML: _(embargoedCardName),
            style: 'color: #ffffff',
        }, container);

        this.addTippyTooltip('cats-embargo-card-name', `<div class='_7sfs-basic-tooltip'>${_("The Cat's Embargo - Embargoed card")}</div>`);
    },

    removeCatsEmbargoCardName: function() {
        const existing = $('cats-embargo-card-name');
        if (existing) {
            dojo.destroy(existing);
        }
    },

    /**
     * FLIP-animate an already-placed card from an origin element to its
     * current layout rect. Call after createCard / addCardToDeck so
     * backgrounds are applied (bga-cards fromElement slides a blank card).
     * Resolves immediately when animations are gated off or elements missing.
     *
     * @param {HTMLElement} cardElement
     * @param {HTMLElement} fromElement
     * @param {{duration?: number, preserveScale?: boolean}} [options]
     * @returns {Promise<void>}
     */
    animateCardFromElement: async function(cardElement, fromElement, options)
    {
        const duration = (options && options.duration) || 500;
        const preserveScale = options && options.preserveScale;
        if (! cardElement || ! fromElement || ! this.animationManager || ! this.animationManager.animationsActive()) {
            return;
        }

        const fromRect = fromElement.getBoundingClientRect();
        const toRect = cardElement.getBoundingClientRect();
        const deltaX = fromRect.left - toRect.left;
        const deltaY = fromRect.top - toRect.top;

        cardElement.style.transition = 'none';
        if (preserveScale) {
            await cardElement.animate([
                { transform: `translate(${deltaX}px, ${deltaY}px)`, opacity: 1 },
                { transform: 'translate(0, 0)', opacity: 1 }
            ], {
                duration: duration,
                easing: 'ease-out'
            }).finished;
            return;
        }

        await cardElement.animate([
            { transform: `translate(${deltaX}px, ${deltaY}px) scale(0.2)`, opacity: 0.8 },
            { transform: 'translate(0, 0) scale(1)', opacity: 1 }
        ], {
            duration: duration,
            easing: 'ease-out'
        }).finished;
    },

    /**
     * FLIP-animate a card from its current layout rect toward a destination
     * element (e.g. a discard pile icon). Does not reparent — call after
     * this to destroy or move the card. Resolves immediately when animations
     * are gated off or elements missing.
     *
     * WHY not slideAndAttach for pile icons: targets like #city-discard are
     * tiny absolute-positioned markers; attaching a full card would blow out layout.
     *
     * @param {HTMLElement} cardElement
     * @param {HTMLElement} toElement
     * @param {{duration?: number, preserveScale?: boolean}} [options]
     * @returns {Promise<void>}
     */
    animateCardToElement: async function(cardElement, toElement, options)
    {
        const duration = (options && options.duration) || 500;
        const preserveScale = options && options.preserveScale;
        if (! cardElement || ! toElement || ! this.animationManager || ! this.animationManager.animationsActive()) {
            return;
        }

        const fromRect = cardElement.getBoundingClientRect();
        const toRect = toElement.getBoundingClientRect();
        const deltaX = toRect.left - fromRect.left;
        const deltaY = toRect.top - fromRect.top;

        cardElement.style.transition = 'none';
        if (preserveScale) {
            // WHY fill:forwards — without it WAAPI snaps the card back to its
            // layout rect when the animation ends, which looks like the card
            // reappears in the city row before destroy/collapse (equip fly).
            await cardElement.animate([
                { transform: 'translate(0, 0)', opacity: 1 },
                { transform: `translate(${deltaX}px, ${deltaY}px)`, opacity: 1 }
            ], {
                duration: duration,
                easing: 'ease-out',
                fill: 'forwards'
            }).finished;
            return;
        }

        await cardElement.animate([
            { transform: 'translate(0, 0) scale(1)', opacity: 1 },
            { transform: `translate(${deltaX}px, ${deltaY}px) scale(0.2)`, opacity: 0.8 }
        ], {
            duration: duration,
            easing: 'ease-in'
        }).finished;
    },

    /**
     * FLIP-animate a styled card from the player's score-panel seal into place.
     *
     * @param {HTMLElement} cardElement
     * @param {string|number} playerId
     * @param {{duration?: number}} [options]
     * @returns {Promise<void>}
     */
    animateCardFromPlayerSeal: async function(cardElement, playerId, options)
    {
        return this.animateCardFromElement(cardElement, $(`${playerId}-score-seal`), options);
    },
})
});
