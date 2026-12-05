/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Holiday.js — seasonal client-only decorations (Halloween, Christmas, etc.)
 *
 * WHY separate mixin: keeps Setup / deck-picker free of seasonal branches; flip
 * window.CITY_HALLOWEEN / CITY_CHRISTMAS and redeploy when the season ends.
 */

// WHY: Seasonal city-tower / map / ambience swap. Client-only — no server/gamedatas.
// Only one holiday should be 1 at a time; Christmas wins if both are set.
window.CITY_HALLOWEEN = 0;
window.CITY_CHRISTMAS = 1;
// WHY: Flip to 1 while tuning Santa — zeroes first/between delays so the flyby
// starts as soon as #city width is ready. Leave 0 for production.
window.SANTA_DEBUG_IMMEDIATE = 0;

define(['dojo', 'dojo/_base/declare'], (dojo, declare) => {
return declare('seventhseacityoffivesails.holiday', null, {

    // WHY: Pref 120 "Disable Holiday Ambiance" — Yes(1) overrides CITY_* flags so
    // players can turn off seasonal art without a deploy. Default No(2) keeps flags.
    isHolidayAmbianceDisabled: function()
    {
        return this.getGameUserPreference(this.USER_PREFERENCES_DISABLE_HOLIDAY_AMBIANCE) == 1;
    },

    isHolidayHalloween: function()
    {
        if (this.isHolidayAmbianceDisabled()) {
            return false;
        }
        // WHY: Christmas takes precedence so flipping both on doesn't stack classes.
        return window.CITY_HALLOWEEN === 1 && !this.isHolidayChristmas();
    },

    isHolidayChristmas: function()
    {
        if (this.isHolidayAmbianceDisabled()) {
            return false;
        }
        return window.CITY_CHRISTMAS === 1;
    },

    // WHY: Class on #city keeps tower DOM ids intact for city-deck FLIP origins.
    // Class on body also covers home-discard / hand-count outside #city.
    // Call early in setup(), right after main board HTML is inserted.
    setupHolidayClasses: function()
    {
        if (this.isHolidayChristmas()) {
            dojo.addClass('city', '_7sfs-city-christmas');
            dojo.addClass(document.body, '_7sfs-christmas');
            return;
        }
        if (!this.isHolidayHalloween()) {
            return;
        }
        dojo.addClass('city', '_7sfs-city-halloween');
        dojo.addClass(document.body, '_7sfs-halloween');
    },

    // WHY: After unused locations (Ole's / Garden) are destroyed so we only
    // seed sides that remain on the board for this player count.
    setupHolidayFeatures: function()
    {
        if (this.isHolidayChristmas()) {
            this.setupChristmasLights();
            this.setupChristmasSleigh();
            // WHY: Duel chase boots from displayDuelTable — duel DOM isn't on the board yet.
            return;
        }
        if (!this.isHolidayHalloween()) {
            return;
        }
        this.addTippyTooltip('city-halloween-horseman', `<div class='_7sfs-basic-tooltip'>${_('Happy Halloween!')}</div>`);
        this.setupHalloweenGhosts();
        this.setupHalloweenChase();
    },

    // WHY: CITY_CHRISTMAS ambient decoration only. Client-only; no server state.
    // Four outdoor light strands along #city's black border (top/right/bottom/left),
    // stopping short of the corner trees. Bulb count from strand length so spacing
    // stays ~14px. ResizeObserver re-seeds when characters grow/shrink the city.
    setupChristmasLights: function()
    {
        const root = $('city-christmas-lights');
        const city = $('city');
        if (!root || !city) {
            return;
        }

        // WHY: setup() can be re-entered on a full client refresh path — drop the
        // old observer so we don't stack re-seeds on one #city.
        if (this._christmasLightsResizeObserver) {
            this._christmasLightsResizeObserver.disconnect();
            this._christmasLightsResizeObserver = null;
        }

        // WHY: No white — washes out against the wall/gap snow drifts.
        const COLORS = ['#e53935', '#43a047', '#fdd835', '#1e88e5', '#fb8c00'];
        const BULB_SPACING = 14;
        const SAG_PX = 7;
        // WHY: Clear the 33px Christmas-tree towers at the corners (towers sit at
        // -11px; inset ~20px keeps bulbs from painting over the tree discs).
        const CORNER_INSET = 20;

        // WHY: sagSign pushes the middle of the strand outward from the city so
        // the hang reads as outdoor lights on the exterior wall, not inward.
        const strands = [
            { id: 'city-christmas-lights-top', axis: 'h', sagSign: 1, wire: 'M0,4 Q50,16 100,4' },
            { id: 'city-christmas-lights-right', axis: 'v', sagSign: 1, wire: 'M4,0 Q16,50 4,100' },
            { id: 'city-christmas-lights-bottom', axis: 'h', sagSign: 1, wire: 'M0,4 Q50,16 100,4' },
            { id: 'city-christmas-lights-left', axis: 'v', sagSign: -1, wire: 'M16,0 Q4,50 16,100' },
        ];

        // Generation token — abandon in-flight strand retries after a newer place().
        let placeGen = 0;
        let lastW = 0;
        let lastH = 0;
        let rafPending = null;

        const seedStrand = (strandEl, axis, sagSign, wireD, gen) => {
            if (gen !== placeGen) {
                return;
            }
            const length = axis === 'h' ? strandEl.clientWidth : strandEl.clientHeight;
            // WHY: setup() can run before layout; retry until the wall has a real box.
            if (length < BULB_SPACING * 2) {
                setTimeout(() => seedStrand(strandEl, axis, sagSign, wireD, gen), 100);
                return;
            }

            strandEl.innerHTML = '';

            // Wire path in a 100×20 (or 20×100) viewBox — preserveAspectRatio none
            // stretches the sag to the live wall length.
            const svgNS = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('class', '_7sfs-christmas-lights-wire');
            svg.setAttribute('aria-hidden', 'true');
            if (axis === 'h') {
                svg.setAttribute('viewBox', '0 0 100 20');
            } else {
                svg.setAttribute('viewBox', '0 0 20 100');
            }
            svg.setAttribute('preserveAspectRatio', 'none');
            const path = document.createElementNS(svgNS, 'path');
            path.setAttribute('d', wireD);
            svg.appendChild(path);
            strandEl.appendChild(svg);

            // WHY: Left wall anchors near the city (high x); sagSign -1 walks left.
            // Other walls anchor near the inner edge (low x/y) and sag outward.
            const anchor = sagSign < 0 ? 14 : 3;

            const count = Math.max(6, Math.floor(length / BULB_SPACING));
            for (let i = 0; i < count; i++) {
                const t = (i + 0.5) / count;
                const sag = Math.sin(t * Math.PI) * SAG_PX;
                const bulb = dojo.create('div', {
                    'class': '_7sfs-christmas-light-bulb',
                }, strandEl);
                bulb.style.backgroundColor = COLORS[i % COLORS.length];
                bulb.style.boxShadow = `0 0 5px 1px ${COLORS[i % COLORS.length]}`;
                // Stagger twinkle so the strand doesn't blink in lockstep
                bulb.style.animationDelay = `${(i * 0.37 % 2.4).toFixed(2)}s`;
                bulb.style.animationDuration = `${(1.6 + (i % 5) * 0.35).toFixed(2)}s`;

                if (axis === 'h') {
                    bulb.style.left = `${t * 100}%`;
                    bulb.style.top = `${anchor + sagSign * sag}px`;
                } else {
                    bulb.style.top = `${t * 100}%`;
                    bulb.style.left = `${anchor + sagSign * sag}px`;
                }
            }
        };

        // Position strands to the city border between the corner towers.
        // WHY: offsetWidth/Height (layout px) — same BGA-zoom lesson as the
        // Halloween chase; GBR would drift under CSS zoom on mobile.
        const place = (force) => {
            const w = city.offsetWidth;
            const h = city.offsetHeight;
            if (w < 80 || h < 80) {
                setTimeout(() => place(force), 100);
                return;
            }
            // WHY: Gap-snow CSS has a narrow variant (soft/feathered) vs wide
            // (denser patches). Same RO as lights — city width tracks card spread.
            // Hysteresis avoids class flicker while cards animate across the cut.
            const NARROW_ENTER = 520;
            const NARROW_EXIT = 580;
            const narrowNow = city.classList.contains('_7sfs-city-narrow')
                ? w < NARROW_EXIT
                : w < NARROW_ENTER;
            city.classList.toggle('_7sfs-city-narrow', narrowNow);

            // WHY: ResizeObserver fires on sub-pixel noise during card anims —
            // only rebuild bulbs when the wall actually changed size.
            if (!force && w === lastW && h === lastH) {
                return;
            }
            lastW = w;
            lastH = h;
            placeGen += 1;
            const gen = placeGen;

            const top = $('city-christmas-lights-top');
            const right = $('city-christmas-lights-right');
            const bottom = $('city-christmas-lights-bottom');
            const left = $('city-christmas-lights-left');
            if (!top || !right || !bottom || !left) {
                return;
            }

            top.style.left = `${CORNER_INSET}px`;
            top.style.right = `${CORNER_INSET}px`;
            top.style.width = '';

            bottom.style.left = `${CORNER_INSET}px`;
            bottom.style.right = `${CORNER_INSET}px`;
            bottom.style.width = '';

            left.style.top = `${CORNER_INSET}px`;
            left.style.bottom = `${CORNER_INSET}px`;
            left.style.height = '';

            right.style.top = `${CORNER_INSET}px`;
            right.style.bottom = `${CORNER_INSET}px`;
            right.style.height = '';

            strands.forEach(({ id, axis, sagSign, wire }) => {
                const el = $(id);
                if (el) {
                    seedStrand(el, axis, sagSign, wire, gen);
                }
            });
        };

        place(true);

        // WHY: City grows/shrinks as characters muster or leave. Re-seed so
        // ~14px spacing holds instead of stretching a fixed bulb count.
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(() => {
                if (rafPending !== null) {
                    cancelAnimationFrame(rafPending);
                }
                rafPending = requestAnimationFrame(() => {
                    rafPending = null;
                    place(false);
                });
            });
            ro.observe(city);
            this._christmasLightsResizeObserver = ro;
        }
    },

    // WHY: CITY_CHRISTMAS ambient Santa flyby along the city top wall. Client-only.
    // Enter stage left → land center of top wall → speech balloon → take off →
    // exit stage right. Lines live in an array so new quips are one push away.
    setupChristmasSleigh: function()
    {
        const sleigh = $('city-christmas-sleigh');
        const sprite = $('city-christmas-sleigh-sprite');
        const balloon = $('city-christmas-sleigh-balloon');
        const villagers = $('city-christmas-villagers');
        const villagersFace = $('city-christmas-villagers-face');
        const city = $('city');
        if (!sleigh || !sprite || !balloon || !city) {
            return;
        }

        // WHY: Re-entry guard — setup() can refresh; don't stack flyby timers.
        if (sleigh.dataset.sleighBooted === '1') {
            return;
        }
        sleigh.dataset.sleighBooted = '1';

        // WHY: Crowd lives at the UR tree (admiring) until Santa lands — then
        // they run to the sled, hop, and walk back when he takes off. Optional:
        // villagers DOM may be missing on older cached templates.
        // left = cluster center (CSS translateX(-50%)). Tree is a tight 56px
        // clump kissing the UR tree; sleigh spreads to 104px on the flipped
        // sled mid (see CSS comment).
        const VILLAGERS_AT_TREE = 'calc(100% - 36px)';
        const VILLAGERS_AT_SLEIGH = 'calc(50% - 78px)';
        // WHY: Run is snappy so they arrive before the park dwell feels empty;
        // walk is leisurely and roughly matches DEPART_MS so they trek home
        // while he flies out.
        const VILLAGERS_RUN_MS = 900;
        const VILLAGERS_WALK_MS = 4000;

        const villagersLookLeft = () => {
            if (!villagersFace) {
                return;
            }
            villagersFace.style.transform = '';
        };
        const villagersLookRight = () => {
            if (!villagersFace) {
                return;
            }
            villagersFace.style.transform = 'scaleX(-1)';
        };
        const villagersCheer = (on) => {
            if (!villagers) {
                return;
            }
            if (on) {
                dojo.addClass(villagers, '_7sfs-christmas-villagers-cheering');
            } else {
                dojo.removeClass(villagers, '_7sfs-christmas-villagers-cheering');
            }
        };
        // WHY: Formation class owns width + per-sprite lefts. Apply at the
        // start of a move so they unclump as they dash / reclump as they walk
        // home — not a sudden pop after arrival.
        const villagersSetAtSleigh = (atSleigh) => {
            if (!villagers) {
                return;
            }
            if (atSleigh) {
                dojo.addClass(villagers, '_7sfs-christmas-villagers-at-sleigh');
            } else {
                dojo.removeClass(villagers, '_7sfs-christmas-villagers-at-sleigh');
            }
        };
        const villagersSnapTo = (left) => {
            if (!villagers) {
                return;
            }
            villagers.style.transition = 'none';
            villagers.style.left = left;
            void villagers.offsetWidth;
        };
        const villagersMoveTo = (left, durationMs, easing = 'linear') => new Promise((resolve) => {
            if (!villagers) {
                resolve();
                return;
            }
            let done = false;
            const finish = () => {
                if (done) {
                    return;
                }
                done = true;
                villagers.removeEventListener('transitionend', onEnd);
                villagers.style.transition = 'none';
                villagers.style.left = left;
                resolve();
            };
            const onEnd = (event) => {
                if (event.target !== villagers || event.propertyName !== 'left') {
                    return;
                }
                finish();
            };
            villagers.addEventListener('transitionend', onEnd);
            villagers.style.transition = `left ${durationMs}ms ${easing}`;
            villagers.style.left = left;
            setTimeout(finish, durationMs + 50);
        });
        // WHY: Face right toward the UR tree while idle; cheer off; tree clump.
        const villagersAtTree = (snap = true) => {
            villagersCheer(false);
            villagersLookRight();
            villagersSetAtSleigh(false);
            if (snap) {
                villagersSnapTo(VILLAGERS_AT_TREE);
            }
        };
        villagersAtTree(true);

        // Easy to extend — pick one at random each visit.
        const SANTA_LINES = [
            _('I have a present for Angelo... Is he here?'),
            _("The Red Hand Gang is in this City?  I'm not stopping here!"),
            _("Merry Christmas to all, and to all a good night!"),
            _("Ho, ho, ho!  Merry Christmas!"),
            _("Don't arrest those children. It was my fault. I gave them the toys."),
            _("Watch out for that dolly. She's a hardened criminal, I hear."),

            //From Carmello
            _("Buratino's been a naughty boy. Only coal for him this year!"),
            _("Prince of Thieves? Soline is getting dangerously close to being on the naughty list."),
            _("Is El Gato on the naughty list? Ho, ho, ho! Of course not. The cat's in the bag!"),
            _("I gave Andriana a marionette once, she fashioned the wires into a garrot..."),
            _("Toy soldiers are wasted on Odette - she's already got her musketeers."),
            _("... and a copy of Operation for Otto Streit."),
            _("No stocking for Horatio Lockwood, dear elves. I've seen what that boy does with his socks."),
            _("Let's get this pretty new dress to Ved'ma..."),
            _("I'd fill Servo and Sibella's stockings with coal, but I don't fancy a visit from their father."),
            _("Do you think all the orphans actually asked for chemistry sets? Or does Madre Dolores take me for a fool?"),
            _("No Syrneth toys this year, little elves. This City's too naughty."),
            _("There's got to be a weapon that Rena Klingenhalter doesn't already own!"),
            _("Urraca can have anything she wants! She's the only nice person in town!"),
            _("Penya, stay out of my sleigh!"),
            _("If you behave, Yevgeni, I'll even give you Rudolf's red syrneth nose!"),

            //From Discord
            _("Santa knows who's been Villainous and Heroic!"),
            _("I know when you've Engaged, I know when you're En Garde, I know who has been Villainous, so be Heroic for goodness' sake!"),

            //From Gemini
            _("The Harbormaster? Ho, ho, ho! Navigating the five harbors without a Guild license is a risky business, even for an old sailor like me. Good thing the Flying Sleigh doesn't pay dockage fees!"),
            _("You've got five quarters in this city, and not a single one of them agrees on who's been naughty or nice! Though I suppose when you're dealing with the Vodacce Princes and the Eisen Iron Guard, 'nice' is a relative term."),
            _("I see plenty of locked doors, hidden coves, and secret passages down in the Sinker. Just remember, lads: I’m the only one permitted to sneak down chimneys in the dead of night!"),
            _("To the fine fellows of the Explorer’s Society — leave the Syrneth artifacts under the floorboards tonight. I’m bringing clockwork toys, not ancient, world-ending relics!"),
            _("Put away the rapiers, my friends! On Christmas Eve, the only 'riposte' I want to see is a polite 'thank you' for the ginger biscuits and warm cider!"),
            _("The Inquisition? Don't mind the red coat and the white beard, Father — I’m not a Sorcerer, I’m just very efficient with my logistics!"),
            _("Merry Christmas to all, and to all a fair wind! Keep your powder dry, your cutlasses sharp, and your stockings hung by the hearth!"),
            _("The Merchant Quarter? Now, my good Vendel friends, these gifts aren't an investment, there’s no Guild tax on them, and I won’t accept a promissory note! Just take the wooden train and say 'Merry Christmas' before I audit your ledgers!"),
            _("Pirate Nations? I’ve seen some long scrolls in my time, Captain, but the ledger for the Brotherhood of the Coast is longer than the anchor chain on a Montaigne galleon! You're getting enough coal to fuel a foundry!"),
            _("Ah, Monsieur de la Roche! Put down the velvet fan and step away from the mirror. No, Porté magic won't let you tear a hole in the fabric of reality just to peek inside your presents early!"),
            _("Ho, ho, ho! Ussurans! Now here are folks who know how to handle a proper winter! Though I must admit, Matushka’s sleigh is a bit more terrifying than mine—fewer bells, more wolves!"),
            _("Avalon? A bit of Sidhe Glamour in the air tonight, eh? Well, those fair folk can keep their illusions—my reindeer really do fly, and these peppermint sticks are entirely real!"),
            _("The Rusty Anchor? Easy on the rum, lads! Leave out a mug of spiced cider and a mince pie instead, or Rudolph’s nose won't be the only thing glowing red by morning!"),
            _("Mercenaries? Stand down, boys! You don’t need a musket or a halberd to guard the rooftops tonight—unless you’re trying to keep the neighborhood kids from spotting the sleigh!"),
            _("Ah, Castille! My time in your City taught me a thing or two about your famous apple brandy. Let’s toast to the end of the year with a bottle of 'Granada'!"),
            _("Five factions fighting for control of one city? Sounds like my workshop on the twenty-third of December when the elves run out of green paint!"),
            _("Vodacce Fate Witches? Now see here, Signora — don't you go pulling on those red threads of fate to see what I put in your stocking! It ruins the surprise, and frankly, it gives me a terrible headache!"),
            _("Five districts, a hundred canals, and twice as many bridges — and every single one of them has a tollbooth! Good thing Dasher and Dancer don't have to touch the cobblestones!"),
            _("Swordsman's Guild? A lovely lunge, Master Swordsman, truly textbook! Though I think you'll find a candy cane is slightly less effective for parrying a Donovan riposte."),
            _("The Whispering Web? I hear the spies in this city know every secret from Kirk to Charouse. Well, they can keep their whispers—I’m the only one who truly knows when you’ve been sleeping and knows when you’re awake!"),
            _("A sea monster? Ho, ho, ho! Down, boy! Back to the depths with you! You're far too big for a stocking, and I certainly didn't pack enough peppermint for a creature of the deep!"),
            _("Rose and Cross? Keep up the good deeds, my noble friends! You make my job much easier—though I must admit, you're terrible for the coal mining industry!"),
            _("A tavern brawl? Now, now, gentlemen! If you're going to throw each other through the tavern windows, at least wait until I've finished putting the presents under the tree!"),
            _("Vestenmennavenjar Raiders? Put away the battleaxes, boys! I don't need a skald to sing a saga about my trip down your chimney — just leave out some salted herring and warm mead, and I’ll keep your longships off the Naughty List!"),
            _("Los Vagabundos? I love the dramatic cape and the mask, amigo, truly I do—but sneaking across rooftops in the dead of night is my trademark! Try not to trip over my sleigh while you're brooding!"),
            _("To the fine minds of the Grand Academy: don't bother trying to calculate the aerodynamics of a flying reindeer or the volume of my sack. Some things in Théah are better left unstudied!"),
            _("Sarmatian Commonwealth Ambassadors: A Golden Liberty for all? Wonderful! Does that mean I’m free to drop off a dozen nutcrackers without having to listen to a three-hour Sejm debate?"),
            _("Rilasciare? Down with tyrants and up with chimney sweeps! I love your revolutionary spirit, lads, just don't go blowing up the hearth before I've had a chance to climb down it!"),
            _("One minute it's a blistering Vodacce sun, the next it's a freezing Ussuran gale! Good thing I dressed in layers — though Rudolph is starting to complain about the humidity!"),
            _("Invisible College? Keep your experiments away from the fireplace tonight, my brilliant friends! The last time I visited a secret laboratory, I nearly singed my beard on an alchemical burner!"),
            _("Ho, ho, ho! May your sails always catch the wind, your dice always roll high, and your stockings be heavier than a chest of Guilders! Merry Christmas, Five Sails!"),

            //Promo Codes
            _("Merry Christmas from Pine Box Entertainment!  Use code 05Serenissima in your games to see the next Castille Leader card from the Cloak and Dagger expansion!"),
            _("Merry Christmas from Pine Box Entertainment!  Use code 05Gary in your games to see the next Eisen Leader card from the Cloak and Dagger expansion!"),
            _("Merry Christmas from Pine Box Entertainment!  Use code 05DabneyUS01 in your games to see the next Ussura Leader card from the Cloak and Dagger expansion!"),
            _("Merry Christmas from Pine Box Entertainment!  Use code 05Cooper41 in your games to see the next Vodacce Leader card from the Cloak and Dagger expansion!"),
            _("Merry Christmas from Pine Box Entertainment!  Use code 05Dandy43 in your games to see the next Montaigne Leader card from the Cloak and Dagger expansion!"),
        ];

        const SLEIGH_W = 200;
        // Native art faces left — flip for left→right travel.
        const FACE_RIGHT = 'scaleX(-1)';
        const FLY_TOP = -72;
        const LAND_TOP = -48;
        const METEOR_TOP = -160;
        const ARRIVE_MS = 4500;
        const DEPART_MS = 4000;
        const METEOR_MS = 450;
        const PARK_MS = 3000;
        // WHY: Longer SANTA_LINES (promo codes / Vodacce-Eisen quip) need more
        // dwell; was 4s, now 10s.
        const SPEECH_MS = 10000;
        // WHY: Later visits wait 2-3 minutes so the flyby stays a treat.
        const BETWEEN_MS_MIN = 120000;
        const BETWEEN_MS_MAX = 180000;
        // WHY: Eddie — first visit 1–2 min after width-ready (was 2s for visibility
        // testing; too in-your-face on every table boot).
        const FIRST_DELAY_MS_MIN = 60000;
        const FIRST_DELAY_MS_MAX = 120000;

        // WHY: Click-to-meteor invalidates the in-flight visit without cancelling
        // its Promises mid-flight (that hung the loop). Old moveTo finish checks
        // runId and skips applying its end pose if a newer run took over.
        let runId = 0;

        const cityWidth = () => city.clientWidth || city.offsetWidth || 0;

        // WHY: Sleigh is 200px; a real city (even 2-player) is far wider. First paint
        // after refresh often reports a stub width — landing/exit then hug stage left
        // (matches Eddie's report: first visit broken, 1-minute revisit fine).
        const MIN_CITY_W = SLEIGH_W * 2;

        // WHY: Eddie's "stage left/right" = browser viewport edges (0 / innerWidth),
        // not #city edges. Sleigh is still absolute under #city, so convert viewport
        // X → city-local translate via IgnoreZoom (same layout px as transform;
        // native GBR breaks under BGA mobile autoscale — Halloween chase lesson).
        const cityViewportRect = () => (typeof this.getBoundingClientRectIgnoreZoom === 'function'
            ? this.getBoundingClientRectIgnoreZoom(city)
            : city.getBoundingClientRect());

        const viewWidthLayout = () => {
            const ign = cityViewportRect();
            const native = city.getBoundingClientRect();
            // WHY: When autoscale zoom ≠ 1, innerWidth is viewport CSS px while
            // IgnoreZoom left is layout px — scale so exit lines up with the
            // real browser right edge.
            const scale = native.width > 0 ? ign.width / native.width : 1;
            return window.innerWidth * scale;
        };

        const viewportToCityX = (viewportX) => viewportX - cityViewportRect().left;

        // Land on the center of the city top wall (city-local).
        const centerX = () => Math.max(0, (cityWidth() - SLEIGH_W) / 2);

        // Fully off the browser: left edge at -SLEIGH_W / at viewWidth.
        const enterX = () => viewportToCityX(0) - SLEIGH_W;
        const exitX = () => viewportToCityX(viewWidthLayout());

        const pickLine = () => SANTA_LINES[Math.floor(Math.random() * SANTA_LINES.length)];

        const hideBalloon = () => {
            dojo.removeClass(balloon, '_7sfs-christmas-sleigh-balloon-visible');
            balloon.innerHTML = '';
        };

        const showBalloon = () => {
            balloon.innerHTML = pickLine();
            dojo.addClass(balloon, '_7sfs-christmas-sleigh-balloon-visible');
        };

        const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

        // WHY: Pose via transform on the sleigh shell (sprite keeps scaleX facing).
        // left/top CSS transitions were committing the end pose immediately on
        // refresh — no visible enter/exit. Transform transitions tween reliably.
        const applyPose = (x, y) => {
            sleigh.style.transform = `translate(${x}px, ${y}px)`;
        };

        const freezePose = () => {
            const raw = window.getComputedStyle(sleigh).transform;
            let x = 0;
            let y = 0;
            if (raw && raw !== 'none') {
                try {
                    const matrix = new DOMMatrixReadOnly(raw);
                    x = matrix.m41;
                    y = matrix.m42;
                } catch (err) {
                    const parts = raw.replace(/^matrix\(|\)$/g, '').split(',');
                    if (parts.length >= 6) {
                        x = parseFloat(parts[4]) || 0;
                        y = parseFloat(parts[5]) || 0;
                    }
                }
            }
            sleigh.style.transition = 'none';
            applyPose(x, y);
            void sleigh.offsetWidth;
        };

        // WHY: Arrive keeps ease-in-out (settle onto the wall). Depart is linear —
        // ease-in-out was visibly braking as he left stage right (Eddie: don't).
        // runId guard: a click-meteor bumps runId so a stale finish won't yank
        // him back to the aborted tween's end pose.
        const moveTo = (x, y, durationMs, easing = 'ease-in-out') => new Promise((resolve) => {
            if (!document.body.contains(sleigh)) {
                resolve();
                return;
            }
            const myRun = runId;
            let done = false;
            const finish = () => {
                if (done) {
                    return;
                }
                done = true;
                sleigh.removeEventListener('transitionend', onEnd);
                if (myRun === runId) {
                    // WHY: Commit the end pose into the style so the next transition:none
                    // snap doesn't fall back to the stylesheet's initial translate.
                    applyPose(x, y);
                    sleigh.style.transition = 'none';
                }
                resolve();
            };
            const onEnd = (event) => {
                if (event.target !== sleigh || event.propertyName !== 'transform') {
                    return;
                }
                finish();
            };
            sleigh.addEventListener('transitionend', onEnd);
            sleigh.style.transition = `transform ${durationMs}ms ${easing}`;
            applyPose(x, y);
            setTimeout(finish, durationMs + 50);
        });

        // WHY: SANTA_DEBUG_IMMEDIATE skips the long waits so we can re-test enter/
        // land/speech/exit without sitting through 1–3 minute timers.
        const santaImmediate = window.SANTA_DEBUG_IMMEDIATE === 1;

        const betweenDelay = () => santaImmediate
            ? 0
            : BETWEEN_MS_MIN
                + Math.floor(Math.random() * (BETWEEN_MS_MAX - BETWEEN_MS_MIN));

        const firstDelay = () => santaImmediate
            ? 0
            : FIRST_DELAY_MS_MIN
                + Math.floor(Math.random() * (FIRST_DELAY_MS_MAX - FIRST_DELAY_MS_MIN));

        const visit = async () => {
            if (!document.body.contains(sleigh)) {
                return;
            }

            const myRun = ++runId;

            hideBalloon();
            // WHY: Reset crowd at the UR tree before each enter — admiring, not
            // camping the landing pad.
            villagersAtTree(true);
            sprite.style.transform = FACE_RIGHT;
            sleigh.style.transition = 'none';
            applyPose(enterX(), FLY_TOP);
            // WHY: Force layout so the upcoming transform transition isn't coalesced
            // into this off-stage snap (same lesson as Halloween chase boot).
            void sleigh.offsetWidth;
            sleigh.style.visibility = 'visible';

            // WHY: 50ms gap after snap — Halloween chase uses this; same-tick
            // transition:none → transition:transform was still jumping on refresh.
            await wait(50);
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }

            await moveTo(centerX(), LAND_TOP, ARRIVE_MS);
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }

            // WHY: Run to the sled only after he's parked — hopping mid-approach
            // looked frantic, and camping the pad made the tree idle beat dead.
            // Spread formation as they dash so they arrive already ringing the sled.
            villagersLookLeft();
            villagersSetAtSleigh(true);
            await villagersMoveTo(VILLAGERS_AT_SLEIGH, VILLAGERS_RUN_MS, 'ease-out');
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            villagersCheer(true);

            await wait(PARK_MS);
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }

            showBalloon();
            await wait(SPEECH_MS);
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }

            hideBalloon();
            // WHY: Stop hop + walk home as he lifts off (face right toward tree /
            // his exit). Clump formation as they leave so they arrive nestled at
            // the tree. Walk duration matches DEPART_MS so the trek reads with
            // the flyaway rather than as a separate coda.
            villagersCheer(false);
            villagersLookRight();
            villagersSetAtSleigh(false);
            const walkHome = villagersMoveTo(VILLAGERS_AT_TREE, VILLAGERS_WALK_MS, 'linear');
            await moveTo(exitX(), FLY_TOP, DEPART_MS, 'linear');
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }

            // WHY: Hide while waiting so a layout blip can't flash him on-stage.
            sleigh.style.visibility = 'hidden';
            await walkHome;
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            villagersAtTree(false);
            await wait(betweenDelay());
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            visit();
        };

        // WHY: Eddie — click Santa → abandon the polite visit and streak stage
        // right like a meteor. Bumping runId lets the old visit drain harmlessly.
        const meteorShoo = async () => {
            if (!document.body.contains(sleigh) || sleigh.style.visibility === 'hidden') {
                return;
            }
            const myRun = ++runId;
            hideBalloon();
            // WHY: Same leave reaction as a polite departure — stop cheer, face
            // right, then walk home once he's streaked off (meteor is too fast
            // to trek in parallel without looking like they predicted the click).
            villagersCheer(false);
            villagersLookRight();
            freezePose();
            sleigh.style.visibility = 'visible';
            await moveTo(exitX(), METEOR_TOP, METEOR_MS, 'linear');
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            sleigh.style.visibility = 'hidden';
            villagersSetAtSleigh(false);
            await villagersMoveTo(VILLAGERS_AT_TREE, VILLAGERS_WALK_MS, 'linear');
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            villagersAtTree(false);
            await wait(betweenDelay());
            if (myRun !== runId || !document.body.contains(sleigh)) {
                return;
            }
            visit();
        };

        sleigh.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            meteorShoo();
        });

        // WHY: Poll until #city has a real laid-out width (two stable readings).
        // Skip while pickDecks has #city.hidden (width 0). Cap wait so unstable
        // Planning layout can't spin forever. Absolute failsafe forces visit.
        let lastReadyW = -1;
        let bootStartedAt = 0;
        let booted = false;
        const BOOT_GIVE_UP_MS = 2000;
        const armVisit = () => {
            if (booted) {
                return;
            }
            booted = true;
            setTimeout(visit, firstDelay());
        };
        const boot = () => {
            if (!document.body.contains(sleigh)) {
                return;
            }
            if (city.classList.contains('hidden')) {
                setTimeout(boot, 100);
                return;
            }
            const width = cityWidth();
            if (width < MIN_CITY_W) {
                setTimeout(boot, 50);
                return;
            }
            if (!bootStartedAt) {
                bootStartedAt = Date.now();
            }
            const stable = width === lastReadyW;
            lastReadyW = width;
            if (!stable && (Date.now() - bootStartedAt) < BOOT_GIVE_UP_MS) {
                setTimeout(boot, 50);
                return;
            }
            armVisit();
        };
        boot();
        // WHY: If width/hidden polls never settle, still start the loop — better
        // late Santa than silent forever (Eddie Planning miss).
        setTimeout(armVisit, 5000);
    },

    // WHY: Deck-picker banner gets a festival blurb when Halloween is on.
    decorateHolidayDeckPickerBanner: function(bannerDescription)
    {
        if (!this.isHolidayHalloween()) {
            return bannerDescription;
        }
        return '<div style="background-color: rgba(45, 45, 45, 0.9); color: #FF7518; border: 2px solid #FF7518; padding: 10px; border-radius: 5px;">' +
            _('Samhein, Vaticine Holy Days, Festival of Flames, Halloween...') +
            '<br>' +
            _('Whatever you want to call it, it\'s currently being celebrated in the City of Five Sails!') +
            '</div><br>' +
            bannerDescription;
    },

    // WHY: CITY_HALLOWEEN ambient decoration only. Client-only; no server state.
    // One ghost layer per location side (my-cards / other-cards), 1–5 sprites each,
    // wandering via CSS left/top transitions. Layer z-index stays under cards.
    setupHalloweenGhosts: function()
    {
        const GHOST_SIZE = 50;
        const MAX_GHOSTS = 5;

        dojo.query('._7sfs-city-my-cards, ._7sfs-city-other-cards').forEach((side) => {
            const layer = dojo.create('div', { 'class': '_7sfs-halloween-ghost-layer' }, side, 'first');
            const count = 1 + Math.floor(Math.random() * MAX_GHOSTS);

            for (let i = 0; i < count; i++) {
                const ghost = dojo.create('div', { 'class': '_7sfs-halloween-ghost' }, layer);
                // Stagger bob so they don't pulse in lockstep
                ghost.style.animationDelay = `${(Math.random() * 3.5).toFixed(2)}s`;
                ghost.style.animationDuration = `${(2.8 + Math.random() * 2.4).toFixed(2)}s`;
                this.wanderHalloweenGhost(ghost, layer, GHOST_SIZE);
            }
        });
    },

    wanderHalloweenGhost: function(ghost, layer, size)
    {
        const place = (animate) => {
            const width = layer.clientWidth;
            const height = layer.clientHeight;
            // WHY: setup() runs before layout; retry until the side has a real box.
            if (width < size || height < size) {
                setTimeout(() => place(false), 100);
                return;
            }

            const maxX = Math.max(0, width - size);
            const maxY = Math.max(0, height - size);
            const x = Math.random() * maxX;
            const y = Math.random() * maxY;
            // Slow drift — 5–12s per leg so motion reads as ambient, not busy
            const durationMs = 5000 + Math.floor(Math.random() * 7000);

            ghost.style.transition = animate
                ? `left ${durationMs}ms linear, top ${durationMs}ms linear`
                : 'none';
            ghost.style.left = `${x}px`;
            ghost.style.top = `${y}px`;

            setTimeout(() => place(true), animate ? durationMs : 50);
        };

        place(false);
    },

    // WHY: CITY_CHRISTMAS ambient chase across the scenery strip ON TOP of the duel
    // table (not inside the stats row). Client-only. Same pack-turn contract as
    // Halloween: chase.left = Bumble; Rudolph / Hermey / Yukon stay just ahead via
    // offsets; staggered individual turnarounds at each end.
    // Called from displayDuelTable (duel DOM is created on demand, not at setup).
    setupChristmasChase: function()
    {
        const scenery = $('duel-christmas-scenery');
        const chase = $('duel-christmas-chase');
        const bumble = $('duel-christmas-bumble');
        const rudolph = $('duel-christmas-rudolph');
        const hermey = $('duel-christmas-hermey');
        const yukon = $('duel-christmas-yukon');
        if (!scenery || !chase || !bumble || !rudolph || !hermey || !yukon) {
            return;
        }

        // WHY: Re-entry guard — displayDuelTable can rebuild; destroy/recreate is fine
        // because the old nodes are gone, but avoid double-boot if called twice on
        // the same shell.
        if (chase.dataset.chaseBooted === '1') {
            return;
        }
        chase.dataset.chaseBooted = '1';

        this.addTippyTooltip('duel-christmas-bumble', `<div class='_7sfs-basic-tooltip'>${_('Merry Christmas!')}</div>`);

        const BUMBLE = 34;
        // Native art faces left — scaleX(-1) when traveling toward the right end.
        const FACE_RIGHT = 'scaleX(-1)';
        const FACE_LEFT = 'scaleX(1)';
        // WHY: Stagger so the lead flee-er (furthest ahead) hits the wall and turns
        // first, then the others, then Bumble — reads as individuals, not a unit.
        const TURN_STAGGER_MS = 550;
        const TURN_SLIDE_MS = 850;
        const PAD = 8;
        // WHY: Yukon is lead / furthest ahead. Endpoints must reserve his overhang —
        // Halloween can briefly overlap the tower, but this scenery strip has hard
        // edges and overflow:visible, so the old width-BUMBLE stop let him (and the
        // pack) run off the table.
        const YUKON_AHEAD_RIGHT = 74;
        const YUKON_AHEAD_LEFT = 58;
        const YUKON_W = 17;

        const faceOf = (towardRight) => (towardRight ? FACE_RIGHT : FACE_LEFT);

        // Ahead offsets relative to Bumble at left:0 — always just ahead of him.
        // Order ahead: Rudolph, Hermey, Yukon (Yukon is lead / furthest).
        const aheadOf = (towardRight) => (towardRight
            ? { rudolph: '38px', hermey: '56px', yukon: `${YUKON_AHEAD_RIGHT}px` }
            : { rudolph: '-22px', hermey: '-40px', yukon: `-${YUKON_AHEAD_LEFT}px` });

        const snapToward = (towardRight) => {
            const face = faceOf(towardRight);
            const ahead = aheadOf(towardRight);
            bumble.style.transform = face;
            rudolph.style.transform = face;
            hermey.style.transform = face;
            yukon.style.transform = face;
            rudolph.style.left = ahead.rudolph;
            hermey.style.left = ahead.hermey;
            yukon.style.left = ahead.yukon;
        };

        // WHY: At the boundary, turn lead (Yukon) → Hermey → Rudolph → Bumble.
        const turnToward = (towardRight, onDone) => {
            const face = faceOf(towardRight);
            const ahead = aheadOf(towardRight);

            yukon.style.transform = face;
            yukon.style.left = ahead.yukon;

            setTimeout(() => {
                hermey.style.transform = face;
                hermey.style.left = ahead.hermey;
            }, TURN_STAGGER_MS);

            setTimeout(() => {
                rudolph.style.transform = face;
                rudolph.style.left = ahead.rudolph;
            }, TURN_STAGGER_MS * 2);

            setTimeout(() => {
                bumble.style.transform = face;
            }, TURN_STAGGER_MS * 3);

            // WHY: Wait for the last flee-er's left slide before the return leg.
            setTimeout(onDone, TURN_STAGGER_MS * 2 + TURN_SLIDE_MS);
        };

        // WHY: Measure the scenery strip (full duel-wrapper width), not the scrolled
        // table. offsetWidth (layout px), not getBoundingClientRect — BGA CSS zoom on
        // mobile makes GBR return scaled viewport coords that don't match CSS left.
        // leftX / rightX keep Yukon's leading edge inside PAD of the strip ends.
        const endpoints = () => {
            const width = scenery.clientWidth || scenery.offsetWidth || 0;
            const leftX = PAD + YUKON_AHEAD_LEFT;
            const rightX = Math.max(leftX, width - (YUKON_AHEAD_RIGHT + YUKON_W) - PAD);
            return {
                ready: width >= leftX + BUMBLE + PAD,
                leftX,
                rightX,
            };
        };

        const ride = (towardRight) => {
            // WHY: Duel wrapper can be destroyed mid-chase; bail cleanly.
            if (!document.body.contains(chase)) {
                return;
            }

            const { ready, leftX, rightX } = endpoints();
            if (!ready) {
                setTimeout(() => ride(towardRight), 100);
                return;
            }

            const targetX = towardRight ? rightX : leftX;
            // Ambient — 7–16s per crossing; random so each pass feels different.
            // WHY: Floor was 3s — too zippy across a full duel-wrapper width.
            const durationMs = 7000 + Math.floor(Math.random() * 9000);

            let done = false;
            const onArrive = () => {
                if (done || !document.body.contains(chase)) {
                    return;
                }
                done = true;
                chase.removeEventListener('transitionend', onTransitionEnd);
                turnToward(!towardRight, () => ride(!towardRight));
            };
            const onTransitionEnd = (event) => {
                if (event.target !== chase || event.propertyName !== 'left') {
                    return;
                }
                onArrive();
            };

            chase.addEventListener('transitionend', onTransitionEnd);
            chase.style.transition = `left ${durationMs}ms linear`;
            chase.style.left = `${targetX}px`;
            setTimeout(onArrive, durationMs + 50);
        };

        const boot = () => {
            if (!document.body.contains(chase)) {
                return;
            }
            const { ready, leftX } = endpoints();
            if (!ready) {
                setTimeout(boot, 100);
                return;
            }
            snapToward(true);
            chase.style.transition = 'none';
            chase.style.left = `${leftX}px`;
            setTimeout(() => ride(true), 50);
        };

        boot();
    },

    // WHY: CITY_HALLOWEEN ambient chase along the city top edge between the day-phase
    // chip and UR tower. Client-only. One left transition on the chase group (horseman
    // position); villagers stay just ahead via offsets. At a boundary they turn one at
    // a time (lead villager first), then the return leg starts — not a lockstep flip.
    setupHalloweenChase: function()
    {
        const chase = $('city-halloween-chase');
        const horseman = $('city-halloween-horseman');
        const villager1 = $('city-halloween-villager-1');
        const villager2 = $('city-halloween-villager-2');
        const city = $('city');
        if (!chase || !horseman || !villager1 || !villager2 || !city) {
            return;
        }

        const HORSE = 31;
        // Native art faces left — scaleX(-1) when traveling toward the tower (right).
        const FACE_RIGHT = 'scaleX(-1)';
        const FACE_LEFT = 'scaleX(1)';
        // WHY: Stagger so the lead villager (furthest ahead) "hits the wall" and turns
        // first, then the other, then the horseman — reads as individuals, not a unit.
        // Kept slower than the crossing so the pivot reads as a deliberate scramble.
        const TURN_STAGGER_MS = 650;
        const TURN_SLIDE_MS = 850;

        const faceOf = (towardTower) => (towardTower ? FACE_RIGHT : FACE_LEFT);

        // Ahead offsets relative to horseman at left:0 — always just ahead of him.
        const aheadOf = (towardTower) => (towardTower
            ? { v1: '34px', v2: '50px' }
            : { v1: '-20px', v2: '-36px' });

        // Instant formation (boot / no stagger).
        const snapToward = (towardTower) => {
            const face = faceOf(towardTower);
            const ahead = aheadOf(towardTower);
            horseman.style.transform = face;
            villager1.style.transform = face;
            villager2.style.transform = face;
            villager1.style.left = ahead.v1;
            villager2.style.left = ahead.v2;
        };

        // WHY: At the boundary, turn lead villager → other villager → horseman, each
        // flipping and sliding to the new ahead side on their own beat.
        const turnToward = (towardTower, onDone) => {
            const face = faceOf(towardTower);
            const ahead = aheadOf(towardTower);

            villager2.style.transform = face;
            villager2.style.left = ahead.v2;

            setTimeout(() => {
                villager1.style.transform = face;
                villager1.style.left = ahead.v1;
            }, TURN_STAGGER_MS);

            setTimeout(() => {
                horseman.style.transform = face;
            }, TURN_STAGGER_MS * 2);

            // WHY: Wait for the last villager's left slide to finish before the return leg.
            setTimeout(onDone, TURN_STAGGER_MS + TURN_SLIDE_MS);
        };

        // WHY: Use offsetLeft/offsetWidth (layout px), not getBoundingClientRect.
        // BGA applies CSS zoom on mobile; native GBR returns scaled viewport coords
        // that don't match CSS `left` — chase stopped short of the tower. offset*
        // stays in the same coordinate system as absolute positioning under #city.
        // (BGA docs: getBoundingClientRectIgnoreZoom for zoomed-area positioning.)
        const endpoints = () => {
            const phase = $('city-day-phase');
            const phaseRow = $('city-day-phase-row');
            const tower = $('city-ur-tower');
            // Fallback 160 matches #city-day-phase-row { left: 160px }.
            // WHY: Park just to the right of the chip (old in-row spot) so endpoint
            // doesn't cover Dawn / High Drama text.
            // WHY: Row is display:none until turnPhase > 0 — offsetWidth 0 → fallback.
            let phaseX = 160;
            if (phase && phaseRow && phase.offsetWidth > 0) {
                phaseX = phaseRow.offsetLeft + phase.offsetLeft + phase.offsetWidth + 4;
            }
            // WHY: Stop when horseman's right edge meets the tower's left. Villagers
            // sit ahead and may briefly overlap the tower edge — better than cutting
            // the horseman short of his boundary.
            const towerLeft = tower
                ? tower.offsetLeft
                : Math.max(phaseX + HORSE * 2, city.clientWidth);
            return { ready: city.clientWidth >= 50, phaseX, towerX: towerLeft - HORSE };
        };

        // towardTower=true → ride to UR tower; false → ride back to phase.
        // Callers must already have snapped/turned the pack to face towardTower.
        const ride = (towardTower) => {
            const { ready, phaseX, towerX } = endpoints();
            if (!ready) {
                setTimeout(() => ride(towardTower), 100);
                return;
            }

            const targetX = towardTower ? towerX : phaseX;
            // Ambient — 3–15s per crossing; random so each pass feels different.
            const durationMs = 3000 + Math.floor(Math.random() * 5000);

            let done = false;
            const onArrive = () => {
                if (done) {
                    return;
                }
                done = true;
                chase.removeEventListener('transitionend', onTransitionEnd);
                // WHY: Turn individuals at the boundary, then start the return leg.
                turnToward(!towardTower, () => ride(!towardTower));
            };
            const onTransitionEnd = (event) => {
                if (event.target !== chase || event.propertyName !== 'left') {
                    return;
                }
                onArrive();
            };

            chase.addEventListener('transitionend', onTransitionEnd);
            chase.style.transition = `left ${durationMs}ms linear`;
            chase.style.left = `${targetX}px`;
            setTimeout(onArrive, durationMs + 50);
        };

        const boot = () => {
            const { ready, phaseX } = endpoints();
            if (!ready) {
                setTimeout(boot, 100);
                return;
            }
            snapToward(true);
            chase.style.transition = 'none';
            chase.style.left = `${phaseX}px`;
            setTimeout(() => ride(true), 50);
        };

        boot();
    },
})
});
