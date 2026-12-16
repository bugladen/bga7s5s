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
    return declare('seventhseacityoffivesails.onupdateactionbuttons_cad', null, {

    onUpdateActionButtons_cad: function( stateName, args )
    {
        const methods = {

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            // PTv0.5.1 target-first Confirm (not location Confirm).
            'highDramaPhase05DabneyUS01': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            'highDramaPhase05Bogeyman': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Covert Action — no Engage printed, so Back is legal (Serenissima / Corncob).
            'highDramaPhase05Monsignor': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            'highDramaPhase05Forsythe': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Refuge': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Overcoat': () => {
                // WHY: Mandatory claim-or-move-renown (Soline "or" — no Pass).
                // Args nest: OnUpdateActionButtons uses args.args.* (one less than OnEnteringState).
                if (args.args.canClaim) {
                    this.addActionButton(`actClaim`, 'Claim Location', () => this.bgaPerformAction('actFromCardWithId', {id: 0}));
                }
                if (args.args.locationIds && args.args.locationIds.length > 0) {
                    this.addActionButton(`actCityLocationsSelected`, 'Confirm Move From Location', () => this.onCityLocationsSelected());
                    dojo.addClass('actCityLocationsSelected', 'disabled');
                }
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            'planningPhaseResolveWhenRevealed_05Hacked': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05Hacked': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05Bloodbond': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05Bloodpact': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Locations', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            'highDramaPhase05Bloodpact': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Bloodpact_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Bloodpact_3': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseYes`, 'Parley', () => this.bgaPerformAction('actFromCardWithId', { id: 1 }));
                this.addActionButton(`actChooseNo`, 'No Parley', () => this.bgaPerformAction('actFromCardWithId', { id: 2 }));
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            // Pass always legal ("up to three"); Confirm enables for 1–3 selected.
            'planningPhaseResolveSchemes_05Bloodbond_2': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onMultipleChooseListCardsConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
            },

            'planningPhaseResolveSchemes_05Hung': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            // WHY: Prototype CAD — plain button labels, no _() (hide from translators).
            'planningPhaseResolveSchemes_05Hung_2': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05Rum': () => {
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05Rum_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05William': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05William_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05William_3': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'planningPhaseResolveSchemes_05William_4': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onPaymentConfirmedFromCard());
            },

            'highDramaPhase05William': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                // WHY: Instant button pick — attached Artifacts are awkward to click on the board.
                (args.args.attachments || []).forEach((attachment) => {
                    this.addActionButton(
                        `actChooseAttachment-${attachment.id}`,
                        attachment.name,
                        () => this.bgaPerformAction('actFromCardWithId', { id: attachment.id })
                    );
                });
            },

            'highDramaPhase05William_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'duelChooseTechnique_05DabneyUS01': () => {
                // WHY: EventHub zeroes Technique Parry/Riposte when combat card(s) have
                // dashed that axis — hide the option so it is not offered as a no-op.
                if (args.parryAvailable)
                {
                    this.addActionButton(`btnParry`, '+1 Parry', () => this.bgaPerformAction('actFromCardWithId', { id: 1 }));
                }
                if (args.riposteAvailable)
                {
                    this.addActionButton(`btnRiposte`, '+1 Riposte', () => this.bgaPerformAction('actFromCardWithId', { id: 0 }));
                }
                this.addActionButton(`btnLethal`, 'Lethal', () => this.bgaPerformAction('actFromCardWithId', { id: 2 }));
            },

            'duelChooseTechnique_05Bogeyman': () => {
                // WHY: EventHub zeroes Technique Riposte when combat card(s) have
                // dashed Riposte — hide the option so it is not offered as a no-op.
                this.addActionButton(`btnThrust`, '+1 Thrust', () => this.bgaPerformAction('actFromCardWithId', { id: 1 }));
                if (args.riposteAvailable)
                {
                    this.addActionButton(`btnRiposte`, '+1 Riposte', () => this.bgaPerformAction('actFromCardWithId', { id: 0 }));
                }
            },

            'highDramaChallengeActionResolveTechnique_05DabneyUS01': () => {
                // WHY: Technique is duel-only (no challenge-useful
                // choice). Pass out if a stale transition lands here.
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actPass', {}), { id: 'actPass', color: 'alert' });
            },

            // WHY: Covert Action — no Engage printed, so Back is legal on the Weapon pick (Vulture).
            'highDramaPhase05Corncob': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Corncob_2': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Corncob_3': () => {
                this.addActionButton(`actPayForCards`, 'Confirm', () => this.onPaymentConfirmedFromCard());
            },

            'highDramaPhase05Rum': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Rum_2': () => {
                this.addActionButton(`actPayForCards`, 'Confirm', () => this.onPaymentConfirmedFromCard());
            },

            // WHY: Covert wound — no Engage printed, so Back is legal (unlike Teens).
            'highDramaPhase05Vulture': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: City Action, no Engage — Back legal on wound-source pick.
            // WHY: Engage cost not paid until location confirm — Back legal on Diplomat pick.
            'highDramaPhase05Retainer': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Engage still unpaid — Back re-picks the Diplomat.
            'highDramaPhase05Retainer_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton('actCityLocationsSelected', 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Sawbonesa': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Wound cost not paid until target confirm — Back re-picks wound source.
            'highDramaPhase05Sawbonesa_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Covert Action — no Engage printed, so Back is legal on the discard pick.
            'highDramaPhase05Sawbonesb': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Plain Action, no Engage — Back legal on target pick. No Back on discard (heal already flushed).
            'highDramaPhase05Quack': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Quack_2': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            // WHY: Covert Action — no Engage printed, so Back is legal on the discard pick (Corncob/Vulture).
            'highDramaPhase05Serenissima': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: No Back after cost card is chosen — locker+Engarde resolve together on
            // target pick. Pass only when Engaged ids are empty (effect softlock escape;
            // discard cost still paid). Args: OnUpdateActionButtons uses args.args.*
            // (one less nest than OnEnteringState).
            'highDramaPhase05Serenissima_2': () => {
                if (!args.args.ids || args.args.ids.length === 0) {
                    this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                } else {
                    this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                    dojo.addClass('actChooseCardSelected', 'disabled');
                }
            },

            'duelChooseTechnique_05Serenissima': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Serenissima buttons.
            'highDramaChallengeActionResolveTechnique_05Serenissima': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            'duelChooseTechnique_05Pocketknife': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            // WHY: Challenge discard picker reuses duelChooseTechnique_05Pocketknife buttons.
            'highDramaChallengeActionResolveTechnique_05Pocketknife': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            // WHY: Button-per-card like 02043b — dueling line is not factionHand selection.
            'duelResolveManeuver_05Pocketknife': () => {
                (args.args.cards || []).forEach((card) => {
                    this.addActionButton(`actChooseCard-${card.id}`, card.name, () => this.bgaPerformAction('actFromCardWithId', { id: card.id }));
                });
            },

            // WHY: Hand chooser → put on top of deck (01115 confirm + onCardDiscarded).
            'duelResolveManeuver_05Montoya': () => {
                this.addActionButton(`actChooseDiscardCard`, 'Confirm Selection', () => this.onCardDiscarded());
                dojo.addClass('actChooseDiscardCard', 'disabled');
            },

            // WHY: Adversary may discard equipped Attachment; Decline (id 0) → engage stick.
            'duelResolveManeuver_05Stash': () => {
                (args.args.attachments || []).forEach((attachment) => {
                    this.addActionButton(`actChooseAttachment-${attachment.id}`, attachment.name, () => this.bgaPerformAction('actFromCardWithId', { id: attachment.id }));
                });
                this.statusBar.addActionButton('Decline', () => this.bgaPerformAction('actFromCardWithId', { id: 0 }), { id: 'actDecline', color: 'alert' });
            },

            'duelResolveManeuver_05Stash_2': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: No Back on any Teens state - the performer was engaged at announce.
            'highDramaPhase05Teens': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Shakedown': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Gasp': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Cornered': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Cornered_2': () => {
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
                this.addActionButton(`actCityLocationsSelected`, 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05RedTape': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            // WHY: Reveal keeps cards in hand — do not use onCardsDiscarded (it removes from UI).
            'highDramaPhase05RedTape_2': () => {
                this.addActionButton(`actChooseRevealCards`, 'Confirm Selection', () => {
                    const selectedCards = this.factionHand.getSelection();
                    const ids = selectedCards.map((item) => item.id);
                    this.bgaPerformAction('actFromCardWithIds', {
                        'ids': JSON.stringify(ids),
                    });
                });
                dojo.addClass('actChooseRevealCards', 'disabled');
            },

            'highDramaPhase05RedTape_3': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Teens_2': () => {
                (args.args.attachments || []).forEach((attachment) => {
                    this.addActionButton(`actChooseAttachment-${attachment.id}`, attachment.name, () => this.bgaPerformAction('actFromCardWithId', { id: attachment.id }));
                });
            },

            'highDramaPhase05Teens_3': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
            },

            'highDramaPhase05Teens_4': () => {
                this.addActionButton(`actPayForCards`, 'Confirm', () => this.onPaymentConfirmedFromCard());
            },

            'duelChooseTechnique_05Cooper': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'duelChooseTechnique_05Cooper41': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            },

            'highDramaPhase05Dandya': () => {
                this.addActionButton('actFactionCardsSelected', 'Confirm', () => this.onPaymentConfirmedFromCard());
                dojo.addClass('actFactionCardsSelected', 'disabled');
            },

            'highDramaPhase05Dandya_2': () => {
                this.addActionButton('actCityLocationsSelected', 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Dandyb': () => {
                this.addActionButton('actFactionCardsSelected', 'Confirm', () => this.onPaymentConfirmedFromCard());
                dojo.addClass('actFactionCardsSelected', 'disabled');
            },

            'highDramaPhase05Dandyv2a': () => {
                this.addActionButton('actFactionCardsSelected', 'Confirm', () => this.onPaymentConfirmedFromCard());
                dojo.addClass('actFactionCardsSelected', 'disabled');
            },

            'highDramaPhase05Dandyv2a_2': () => {
                this.addActionButton('actCityLocationsSelected', 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Dandyv2b': () => {
                this.addActionButton('actFactionCardsSelected', 'Confirm', () => this.onPaymentConfirmedFromCard());
                dojo.addClass('actFactionCardsSelected', 'disabled');
            },

            'highDramaPhase05Dandyv2b_2': () => {
                this.addActionButton('actCityLocationsSelected', 'Confirm Location', () => this.onCityLocationsSelected());
                dojo.addClass('actCityLocationsSelected', 'disabled');
            },

            'highDramaPhase05Dandy43a': () => {
                this.addActionButton('actChooseCardSelected', 'Confirm Selection', () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            },

            'highDramaPhase05Dandy43b': () => {
                this.addActionButton('actFactionCardsSelected', 'Confirm', () => this.onPaymentConfirmedFromCard());
                dojo.addClass('actFactionCardsSelected', 'disabled');
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            },

            'highDramaPhase05Dandy43b_2': () => {
                const options = (args.args && args.args.valetOptions) ? args.args.valetOptions : [];
                options.forEach((option) => {
                    this.addActionButton(
                        `actMusterValet_${option.id}`,
                        `Muster ${option.label}`,
                        () => this.bgaPerformAction('actFromCardWithId', { id: option.id })
                    );
                });
            },

            'setupTable_05Gary': () => {
                this.addActionButton(`actChooseCardSelected`, 'Confirm Selection', () => this.onChooseListCardConfirmed());
                this.statusBar.addActionButton('Pass', () => this.bgaPerformAction('actFromCardPass', {}), { id: 'actPass', color: 'alert' });
                dojo.addClass('actChooseCardSelected', 'disabled');
            },
            'setupTable_05Gary_2': () => {
                this.addActionButton(`actOk`, 'Ok', () => this.onMultipleOk());
            },

            'duelChooseTechnique_05GaryFlipped': () => {
                args.args.attachments.forEach((attachment) => {
                    this.addActionButton(`actChooseAttachment-${attachment.id}`, attachment.name, () => this.bgaPerformAction('actFromCardWithId', {id: attachment.id}));
                });
            },

            // WHY: Same destroy-cost buttons as duel — challenge Resolve hub uses a
            // separate state name that must return to RESOLVE_TECHNIQUE_EVENTS.
            'highDramaChallengeActionResolveTechnique_05GaryFlipped': () => {
                args.args.attachments.forEach((attachment) => {
                    this.addActionButton(`actChooseAttachment-${attachment.id}`, attachment.name, () => this.bgaPerformAction('actFromCardWithId', {id: attachment.id}));
                });
            },

        };

        if (methods[stateName])
            methods[stateName]();
    },

})
});
