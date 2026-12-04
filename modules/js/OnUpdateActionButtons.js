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
return declare('seventhseacityoffivesails.onupdateactionbuttons', null, {

// Main game methods only
onUpdateActionButtons: function( stateName, args )
{
    debug( 'onUpdateActionButtons: '+ stateName, args );

    // This lives outside of the methods object because it is dependent on the player being active or not.
    // It contains logic to display or hide a special modal to choose a deck.
    // It must no longer be shown after the player has selected a deck.
    // Once a player has chosen an action in a multi-active client state and waiting on other players, 
    // only onUpdateActionButtons is called, so that's why the code lives here.
    if (stateName === 'pickDecks') {
        if(this.isCurrentPlayerActive())
        {
            this.addActionButton(`actConfirmDeck`, _('Confirm Deck'), () => this.deckPickerDeckSelected());
            dojo.addClass('actConfirmDeck', 'disabled');

            if ( ! document.getElementById('deck-picker'))
            {
                dojo.addClass('city', 'hidden');
                dojo.addClass('approachDeck-container', 'hidden');
                dojo.addClass('factionHand-placeholder', 'hidden');
                // WHY: Holiday mixin (Holiday.js) may prepend seasonal festival copy.
                let banner_description = this.decorateHolidayDeckPickerBanner(
                    _('Explore Starter Decks using the buttons below, or select <strong>Custom Deck Code</strong> to paste a custom deck code. When ready, click <strong>Confirm Deck</strong> to confirm selected Deck.')
                );
                dojo.place( this.format_block( 'jstpl_deck_picker', {
                    banner_description: banner_description,
                    castille_description_core: _('<strong>Castille</strong>: Soline el Gato grew up on the streets and canals of the Castillian District of Five Sails and knows intimately what it takes to survive in a city such as Five Sails. The leader of a den of thieves and scoundrels, Soline uses her cunning and adaptability to always keep her opponents on their toes, not knowing what to expect. Soline’s style is one of disruption, making it increasingly difficult for an opponent to gain ground.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/b3e77c40-12d3-47e7-a559-3e72f87762f4">Core Castille Starter</a></p>'),
                    eisen_description_core: _('<strong>Eisen</strong>: An accomplished General in the War of the Cross, Kaspar Dietrich returned home to Eisen, only to find it in ruins, overrun by monsters. As such, he has a passionate distrust for all things sorcery and supernatural. Kaspar fled south to the port city of Five Sails where he hopes to use his formidable reputation as a master commander and strategist to build an army to reclaim his homeland. He utilizes strategies that involve making use of the city and the mercenaries and equipment available to him.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/7c4bcda2-b788-48f9-bae1-5c55ceacd514">Core Eisen Starter</a></p>'),
                    montaigne_description_core: _('<strong>Montaigne</strong>: Odette Dubois d’Arrent is the most recent arrival to the city. She is a courtier from Montaigne, a country that does not have a district or established foothold in Five Sails. She is tasked to help her patron expand his influence within the free city.  As such, she is eager to find allies. But she did not arrive in Five Sails alone. A small, but elite, group of skilled Musketeers accompanies her and protects her from the rougher elements of the City. Her strengths include movement and creative positioning to make the most of her political abilities and her Musketeer’s steel. <p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/cee927a0-4ec3-4868-a7cf-cf38be98ab1e">Core Montaigne Starter</a></p>'),
                    ussura_description_core: _('<strong>Ussura</strong>: Yevgeni the Boar is a man so large and foreboding that even the elements seem to bow down before him. He has become something of a folk hero in the eyes of the Ussuran district and his reputation as such extends well beyond the cast of his shadow. He is not native to Five Sails, but has no memory of his life prior to his arrival. Because of this, he searches for the answers of his past. Yevgeni’s style is much like the man himself; bold, direct, and powerful. He prefers to get the job done himself rather than send anyone else to do the work.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/79d1ded0-9ae7-4aa4-bf23-bd375ddbe4a5">Core Ussura Starter</a></p>'),
                    vodacce_description_core: _('<strong>Vodacce</strong>: “Don” Constanzo Scarpa loves his city, for Five Sails is indeed his city, and he is willing to do whatever it takes to protect it, even if it is from itself. Reputation, family and loyalty are the things that are of paramount importance to Constanzo as he tries to advance politically through the ranks of the city’s elite. Constanzo’s style is cutthroat and brutal where the ends always justify the means. He cares not for what or even who gets sacrificed along the way as long as it advances his goals. <p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/eb30bae2-8c70-4f9a-917b-7ce3309a146f">Core Vodacce Starter</a></p>'),
                    angeline_description_balanced: _('<strong>Montaigne</strong>: Angeline was a Musketeer who tired of taking orders from officials and politicians she knew to be corrupt. She left her post for the freedom of exile – but not before slaying enough duplicitous villains among the Montaigne noble to earn l’Emperuer’s personal wrath. With the murder of Musketeer Dufort, her eternal question for justice leads her to working together with her old comrades Urbain and Bastien. The uneasy alliance may not hold long-term, but for now? All for one, and one for all!<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/27bd45ee-a312-4a4b-b1d3-2609f2fb20cb">Balanced Angeline</a></p>'),
                    cesca_description_balanced: _('<strong>Vodacce</strong>: The Don’s empire of crime was stitched together by endless hours of sorcery. Chief among his sorcerous seamstresses is Cesca del Rosso. No woman in the Vodacce district is more accomplished, ambitious or wicked. Not content to stay in her Master’s shadow, Cesca now takes center stage as his left-hand woman. While the Don’s children will one day inherit his kingdom, they are young and have too much left to learn. In the meantime, Cesca is more than ready to act as regent.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/1b540d5f-6e99-44e9-b17f-371156ceef62">Balanced Cesca</a></p>'),
                    constanzo_description_balanced: _('<strong>Vodacce</strong>: “Don” Constanzo Scarpa loves his city, for Five Sails is indeed his city, and he is willing to do whatever it takes to protect it, even if it is from itself. Reputation, family and loyalty are the things that are of paramount importance to Constanzo as he tries to advance politically through the ranks of the city’s elite. Constanzo’s style is cutthroat and brutal where the ends always justify the means. He cares not for what or even who gets sacrificed along the way as long as it advances his goals. <p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/399dad17-80ff-4354-a5ce-b150e7d3b868">Balanced Constanzo</a></p>'),
                    daniella_description_balanced: _('<strong>Eisen</strong>: Daniella is Kaspar’s wife, and their deep affections have seen them through the thick and thin of the War of the Cross. The two came to Five Sails at her insistence, hoping to find a new stronghold from which they could build out justice and prosperity. Unbeknownst to her husband, Daniella is willing to use any tool to reach this end. Daughter to a Voddace Streghe, Daniella secretly makes use of her inherited magic to assist in their goals. She is an accomplished warrior, capable sorceress, and zealously devoted to her cause.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/49af8b5e-ac5c-4a20-9b20-c5c9924fc416">Balanced Daniella</a></p>'),
                    ekaterina_description_balanced: _('<strong>Ussura</strong>: If knowledge was truly power, Ekaterina would rule supreme over the City of Five Sails. Unfortunately, her deep study of the City’s history, blended culture, and crisscrossing ley lines has only made her aware of the impending doom hanging over its rooftops. Not content to watch idly as the City tears itself apart, Ekaterina works hand-in-hand with Yevgeni to chase away the forces of villainy. Through cunning magics and open collaboration with all the City’s misfits and foreigners, Ekaterina puts her knowledge to use.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/8cb23fb4-fdc1-49f4-9fef-29343808f795">Balanced Ekaterina</a></p>'),
                    kaspar_description_balanced: _('<strong>Eisen</strong>: An accomplished General in the War of the Cross, Kaspar Dietrich returned home to Eisen, only to find it in ruins, overrun by monsters. As such, he has a passionate distrust for all things sorcery and supernatural. Kaspar fled south to the port city of Five Sails where he hopes to use his formidable reputation as a master commander and strategist to build an army to reclaim his homeland. He utilizes strategies that involve making use of the city and the mercenaries and equipment available to him.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/6ae94c6e-bf14-43eb-9e78-e6fbbf5bc873">Balanced Kaspar</a></p>'),
                    odette_description_balanced: _('<strong>Montaigne</strong>: Odette Dubois d’Arrent is the most recent arrival to the city. She is a courtier from Montaigne, a country that does not have a district or established foothold in Five Sails. She is tasked to help her patron expand his influence within the free city.  As such, she is eager to find allies. But she did not arrive in Five Sails alone. A small, but elite, group of skilled Musketeers accompanies her and protects her from the rougher elements of the City. Her strengths include movement and creative positioning to make the most of her political abilities and her Musketeer’s steel. <p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/baf2f8f1-c104-4393-9ffe-bc15124c28df">Balanced Odette</a></p>'),
                    sanjay_description_balanced: _('<strong>Castille</strong>: Do cats really hold nine lives? Or is there simply an innumerable horde of feral cats plaguing the City of Five Sails’ streets? Always ready with a quick joke and a quicker blade, Sanjay has donned El Gato’s mask to help Soline take the incoming heat and hatred their gang has garnered. Where Soline is sly, he is bold. Where Soline is lighthearted, he is lethal. Beware, cat-catchers! Anyone foolish enough to cross blades with Sanjay will soon find their single life spent.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/7528fcaf-0882-42f1-b06e-591ca3eb001a">Balanced Sanjay</a></p>'),
                    soline_description_balanced: _('<strong>Castille</strong>: Soline el Gato grew up on the streets and canals of the Castillian District of Five Sails and knows intimately what it takes to survive in a city such as Five Sails. The leader of a den of thieves and scoundrels, Soline uses her cunning and adaptability to always keep her opponents on their toes, not knowing what to expect. Soline’s style is one of disruption, making it increasingly difficult for an opponent to gain ground.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/863d61de-6901-4880-8f60-db8b4305edd3">Balanced Soline</a></p>'),
                    yevgeni_description_balanced: _('<strong>Ussura</strong>: Yevgeni the Boar is a man so large and foreboding that even the elements seem to bow down before him. He has become something of a folk hero in the eyes of the Ussuran district and his reputation as such extends well beyond the cast of his shadow. He is not native to Five Sails, but has no memory of his life prior to his arrival. Because of this, he searches for the answers of his past. Yevgeni’s style is much like the man himself; bold, direct, and powerful. He prefers to get the job done himself rather than send anyone else to do the work.<p>Deck: <a target="_blank" href="https://sailsdb.onrender.com/decks/20d3fbb1-3996-41b4-9faa-d6f921361f32">Balanced Yevgeni</a></p>'),
                    custom_description: _('Paste your deck JSON above.  Use <a href="https://sailsdb.onrender.com" target="_blank">SailsDB</a> to generate the JSON code.'),
                    select_description: _('Confirm Deck'),
                }),  'city-wrapper', 'after');
            }
        }
        else if (! this.isSpectator)
        {
            dojo.destroy('deck-picker');
            dojo.removeClass('city', 'hidden');
            dojo.removeClass('approachDeck-container', 'hidden');
            // factionHand-placeholder will be shown by notification when cards are drawn
        }
    }
                
    if( ! this.isCurrentPlayerActive() )
        return;

    const methods = {
        'planningPhase': () => {
            this.addActionButton(`actEndPlanningPhase`, _('Confirm Approach Cards'), () => this.onPlanningCardsSelected());
            dojo.addClass('actEndPlanningPhase', 'disabled');

            //Enable the approach deck.  Here because onEnteringState can't be used to multiactive client states
            this.approachDeck.setSelectionMode(2);
        },

        'highDramaPlayerTurn': () => {
            if (args._private.canChallenge)
                this.addActionButton(`actChallengeAction`, _('Challenge'), () => this.bgaPerformAction('actHighDramaChallengeActionStart', {}));
            if (args._private.canClaim)
                this.addActionButton(`actClaimAction`, _('Claim'), () => this.bgaPerformAction('actHighDramaClaimActionStart', {}));
            if (args._private.canEquip)
                this.addActionButton(`actEquipAction`, _('Equip'), () => this.bgaPerformAction('actHighDramaEquipActionStart', {}));
            if (args._private.canMove)
                this.addActionButton(`actMoveAction`, _('Move'), () => this.bgaPerformAction('actHighDramaMoveActionStart', {}));
            if (args._private.canRecruit)
                this.addActionButton(`actRecruitAction`, _('Recruit'), () => this.basicRecruitActionCrewCapCheck());
            if (args._private.hasInPlayActions)
            {
                this.addActionButton(`btnInPlayAction`, _('In-Play Action'), () => this.bgaPerformAction('actHighDramaChooseInPlayActionStart', {})) 
                this.addTippyTooltip( 'btnInPlayAction', `<div class='_7sfs-basic-tooltip'>${_("Use an In-Play Action")}</div>` );
            }
            if (args._private.hasInHandActions)
            {
                this.addActionButton(`btnInHandAction`, _('In-Hand Action'), () => this.bgaPerformAction('actHighDramaChooseInHandActionStart', {})) 
                this.addTippyTooltip( 'btnInHandAction', `<div class='_7sfs-basic-tooltip'>${_("Use an In-Hand Action")}</div>` );
            }
            if (args._private.hasBrutes)
                this.addActionButton(`btnBrute`, _('Play Brute'), () => this.bgaPerformAction('actHighDramaChooseBruteStart', {})) 

            // WHY: EXTRA_ACTION_PERFORMER may lock the performer, but Pass is still allowed
            // (e.g. Bloody Entrance — "may perform another action").
            this.statusBar.addActionButton(_('Pass'), () => this.onConfirmPass(), { id: 'actPass', color: 'alert' });
        },

        'highDramaMoveActionChoosePerformer': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaMoveActionChooseLocation': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actCityLocationsSelected`, _('Confirm'), () => this.onCityLocationsSelected());
            dojo.addClass('actCityLocationsSelected', 'disabled');
        },

        'highDramaRecruitActionChoosePerformer': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaRecruitActionParley': () => {
            // WHY: Silver Tongue Risk already paid — Back would land on basic Recruit performer choose.
            if (args.recruitType != this.SILVER_TONGUE_RECRUIT_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseYes`, _('Yes'), () => this.bgaPerformAction('actHighDramaRecruitActionParleyYes', {}));
            this.addActionButton(`actChooseNo`, _('No'), () => this.bgaPerformAction('actHighDramaRecruitActionParleyNo', {}));
        },

        'highDramaRecruitActionChooseMercenary': () => {
            if (args.recruitType == this.NORMAL_RECRUIT_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaRecruitActionPayForMercenary': () => {
            if (args.recruitType == this.NORMAL_RECRUIT_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            else if (args.recruitType == this.KASPAR_RECRUIT_TYPE)
            {
                // WHY: Non-Negotiable skips 01035_4. Back must not land on Parley / No Parley.
                const backTransition = args.negotiable ? 'backKaspar' : 'backKasparRecruit';
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: backTransition}), { id: 'actBack', color: 'alert' });
            }
            else if (args.recruitType == this.KASPAR_V2_RECRUIT_TYPE)
            {
                // WHY: Same Negotiable split as Kaspar, aimed at the _01035v2 states.
                const backTransition = args.negotiable ? 'backKasparV2' : 'backKasparV2Recruit';
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: backTransition}), { id: 'actBack', color: 'alert' });
            }
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onRecruitCharacterConfirmed());
        },

        'highDramaInPlayActionChooseAction'  : () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            args._private.actions.forEach((action, index) => {
                const perform = () => this.bgaPerformAction('actHighDramaInPlayActionChosen', { actionId: action.id});
                // WHY: Kaspar (Action_01035 and Action_01035v2) engages + reveals on confirm — warn when picking the action, before that commit.
                // includes('Action_01035') matches both class ids ({id}_Action_01035 and {id}_Action_01035v2).
                const onClick = String(action.id).includes('Action_01035')
                    ? () => this.withCrewCapWarning(perform)
                    : perform;
                this.addActionButton(
                    `btnChooseAction_${action.id}`, action.name, onClick)
            });
    },

        'highDramaInPlayActionConfirm'  : () => {
            this.addActionButton(`actConfirm`, _('Confirm'), () => this.bgaPerformAction('actHighDramaInPlayActionConfirm', {}));
            this.statusBar.addActionButton('Cancel', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
        },

        'highDramaInPlayActionChoosePerformer'  : () => {
            // WHY: Soft-lock escape when availability lagged behind Engage filters
            // (Crabs in a Bucket / Siren's Scream class). Pass only if no performers.
            // WHY args.ids not args.args.ids: onUpdateActionButtons gets getArgs() flat;
            // onEnteringState nests one more level under .args (BGA).
            if (!args.ids || args.ids.length === 0) {
                this.statusBar.addActionButton(_('Pass'), () => this.bgaPerformAction('actHighDramaInPlayActionCancelNoPerformer', {}), { id: 'actPass', color: 'alert' });
            } else {
                this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
                dojo.addClass('actChooseCardSelected', 'disabled');
            }
        },

        'highDramaInHandActionChooseAction'  : () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            args._private.actions.forEach((action) => { 
                this.addActionButton(
                    `btnChooseAction_${action.id}`, action.name, () => this.bgaPerformAction('actHighDramaInHandActionChosen', { actionId: action.id})) 
            });
        },

        'highDramaInHandActionChoosePerformer'  : () => {
            // WHY: Soft-lock escape when Penya sink (or similar) cleared every legal
            // performer after commit. abnormalFlow hides Back — Pass must remain.
            // WHY args._private.ids: in-hand chooser args are private to active.
            const ids = (args._private && args._private.ids) || [];
            if (!ids.length) {
                this.statusBar.addActionButton(_('Pass'), () => this.bgaPerformAction('actHighDramaInHandActionCancelNoPerformer', {}), { id: 'actPass', color: 'alert' });
                return;
            }
            if (! args._private.abnormalFlow)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaInHandActionPay': () => {
            if (! args._private.abnormalFlow)
            {
                if (args._private.requiresPerformerSelected)
                    this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backPerformer'}), { id: 'actBack', color: 'alert' });
                else
                    this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backChooseAction'}), { id: 'actBack', color: 'alert' });
            }
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onActionCardFromHandPaymentConfirmed());
        },

        'highDramaBruteActionChooseBrute'  : () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onChooseHandCardConfirmed());
            dojo.addClass('actFactionCardsSelected', 'disabled');
        },

        'highDramaBruteActionPayForBrute': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onPaymentConfirmed());
        },

        'highDramaEquipActionChoosePerformer': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaEquipActionChooseAttachmentLocation': () => {
            // WHY: SMUGGLED_ITEM (Action_01187) arrives here after the in-play action is
            // already confirmed — no prior chooser to return to, so no back arrow.
            if (args._private.equipType === this.NORMAL_EQUIP_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            if (args._private.attachmentsInHand.length > 0) {
                this.addActionButton(`actChooseFromHand`, _('Equip from Hand'), () => this.bgaPerformAction('actSimpleTransition', {transition: 'equipFromHand'}));
            }
            if (args._private.attachmentsInPlay.length > 0) {
                this.addActionButton(`actChooseFromPlay`, _('Equip from Play'), () => this.bgaPerformAction('actSimpleTransition', {transition: 'equipFromPlay'}));
            }
        },

        'highDramaEquipActionChooseAttachmentFromHand': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onChooseHandCardConfirmed());
            dojo.addClass('actFactionCardsSelected', 'disabled');
        },

        'highDramaEquipActionChooseAttachmentFromPlay': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaEquipActionPayForAttachmentFromHand': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onPaymentConfirmed());
        },

        'highDramaEquipActionPayForAttachmentFromPlay': () => {
            if (args._private.equipType === this.LETS_HAGGLE_EQUIP_TYPE) 
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backLetsHaggle'}), { id: 'actBack', color: 'alert' });
            else
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actFactionCardsSelected`, _('Confirm'), () => this.onPaymentConfirmed());
        },

        'highDramaClaimActionChoosePerformer': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaChallengeActionChoosePerformer': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaChallengeActionChooseTarget': () => {
            if (args.challengeType == this.NORMAL_CHALLENGE_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            else if (args.challengeType == this.TRISKELION_CHALLENGE_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backTriskelion'}), { id: 'actBack', color: 'alert' });
            else if (args.challengeType == this.EPEE_SANGLANTE_CHALLENGE_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backEpeeSanglante'}), { id: 'actBack', color: 'alert' });
            else if (args.challengeType == this.CAVALIER_HAT_CHALLENGE_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backCavalierHat'}), { id: 'actBack', color: 'alert' });

            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onChooseInPlayCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'highDramaChallengeActionActivateTechnique': () => {
            // WHY: CAD Valeri already moved to the target's location before this picker.
            // Back → CHOOSE_TARGET uses adjacent checks / generic target UI and can stick
            // the game (same class as Servo / Andriana / Wilhelm move-then-challenge).
            if (args.challengeType != this.SERVO_SCARPA_CHALLENGE_TYPE && 
                args.challengeType != this.ANDRIANA_DONDOLOS_CHALLENGE_TYPE &&
                args.challengeType != this.WILHELM_DUNST_CHALLENGE_TYPE &&
                args.challengeType != this.VALERI_CHALLENGE_TYPE)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });

            args.techniques.forEach((technique) => { 
                this.addActionButton(
                    `actChooseTechnique${technique.id}-btn`, technique.name, () => this.bgaPerformAction('actHighDramaChallengeActionTechniqueActivated', { techniqueId: technique.id})) 
            });
            this.statusBar.addActionButton(_('Pass'), () => this.onPass(), { id: 'actPass', color: 'alert' });
        },
        
        'highDramaChallengeActionAcceptChallenge': () => {
            this.addActionButton(`btnAccept`, _('Accept'), () => this.bgaPerformAction('actHighDramaChallengeActionAccept', {})) 
            const refuseLabel = (args.mustDiscardToRefuse && args.defenderHandCount > 0)
                ? _('Refuse (discard a card)')
                : _('Refuse');
            this.addActionButton(`btnRefuse`, refuseLabel, () => this.bgaPerformAction('actHighDramaChallengeActionReject', {})) 
            this.addActionButton(`actChooseCardSelected`, _('Intervene'), () => this.onChooseInPlayCardConfirmed());
            if (args.challengeType == this.EPEE_SANGLANTE_CHALLENGE_TYPE || args.challengeType == this.UNSANCTIONED_DUEL_CHALLENGE_TYPE || args.challengeType == this.STAND_YOUR_GROUND_CHALLENGE_TYPE || args.challengeType == this.RAGE_CHALLENGE_TYPE)
                dojo.addClass('btnRefuse', 'disabled');
            if (args.challengeType == this.AJA_CHALLENGE_TYPE && args.defenderFinesse < 3)
                dojo.addClass('btnRefuse', 'disabled');
            // WHY: When Least Expected Duelist — refuse requires discarding; empty hand cannot refuse.
            if (args.mustDiscardToRefuse && args.defenderHandCount < 1)
                dojo.addClass('btnRefuse', 'disabled');
            // WHY: Mōri Daichi — relative Combat blocks refuse for either participant role.
            if (args.cannotRefuseDueToDaichi)
                dojo.addClass('btnRefuse', 'disabled');
            // WHY: Knives Out — characters at its location cannot refuse.
            if (args.cannotRefuseDueToKnivesOut)
                dojo.addClass('btnRefuse', 'disabled');
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'playerReaction': () => {
            args._private.args.buttons.forEach((button, index) => {
                const buttonId = `actReaction-${index}`;
                const perform = () => this.bgaPerformAction('actReactionForState', {reactionId: button.reaction});
                // WHY: Filling the Ranks (fillRanks) recruits a Mercenary — same crew-cap warn as basic Recruit.
                const onClick = button.reaction === 'fillRanks'
                    ? () => this.withCrewCapWarning(perform)
                    : perform;
                if (button.text.includes('Pass') || button.text.includes('Decline')) {
                    this.statusBar.addActionButton(button.text, onClick, { id: buttonId, color: 'alert' });
                } else {
                    this.addActionButton(buttonId, button.text, onClick);
                }
                if (button.disabled) {
                    dojo.addClass(buttonId, 'disabled');
                }
                if (button.card) {
                    if (this.getGameUserPreference(this.USER_PREFERENCES_CARD_HOVER_TYPE) == 2) {
                        this.createTextTooltipForRisk(button.card, buttonId);
                    } else {
                        this.addTippyTooltip(buttonId, `<img class="_7sfs-card-tooltip-img" src="${this.getCardImageUrlRoot(button.card.image) + button.card.image}" />`);
                    }
                }
            });
        },

        'playerPayForReaction': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm'), () => this.onReactionPaymentConfirmed());
        },

        'duelChooseAction': () => {
            if (args._private.gambleAvailable)
            {
                var translated = dojo.string.substitute(
                    _("Gamble (${gamblesLeft} Left)"),
                    {
                        gamblesLeft: args._private.gamblesLeft
                    }
                );
                this.addActionButton(`btnGamble`, translated, () => this.bgaPerformAction('actDuelActionGamble', {})) 
            }
            if (args._private.maneuversAvailable)
            {
                this.addActionButton(`btnManueuver`, _('Maneuver'), () => this.bgaPerformAction('actDuelActionChooseManeuver', {}))
                this.addTippyTooltip( 'btnManueuver', `<div class='_7sfs-basic-tooltip'>${_("Use a Maneuver from the combat card played this round")}</div>` );
            }
            if (args._private.techniquesAvailable)
            {
                this.addActionButton(`btnTechnique`, _('Technique'), () => this.bgaPerformAction('actDuelActionChooseTechnique', {})) 
                this.addTippyTooltip( 'btnTechnique', `<div class='_7sfs-basic-tooltip'>${_("Add Technique from Character or Attachment")}</div>` );
            }
            if (args._private.combatCardAvailable)
            {
                this.addActionButton(`btnCombatCard`, _('Combat Card'), () => this.onDuelChooseCombatCardConfirmed());
                dojo.addClass('btnCombatCard', 'disabled');
                this.addTippyTooltip( 'btnCombatCard', `<div class='_7sfs-basic-tooltip'>${_("Play a Combat Card. Technique and Maneuver can be chosen afterward.")}</div>` );
            }
            if ( ! args._private.endDuelAvailable)
                this.statusBar.addActionButton(_('End Round'), () => this.bgaPerformAction('actDuelDoneRound', {}), { id: 'btnDone', color: 'alert' }); 
            if (args._private.endDuelAvailable)
                this.addActionButton(`btnEndDuel`, _('End Duel'), () => this.bgaPerformAction('actDuelEndDuel', {})) 
        },

        'duelChooseTechnique': () => {
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            args.techniques.forEach((technique) => { 
                this.addActionButton(
                    `btnChooseTechnique_${technique.id}`, technique.name, () => this.bgaPerformAction('actDuelTechniqueChosen', { techniqueId: technique.id})) 
            });
        },

        'duelUseManeuverFromCombatCard': () => {
            // WHY always show Back: Maneuver is a hub opt-in like Technique; returns to
            // duelChooseAction without clearing DUEL_PENDING_MANEUVER_CARD.
            this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            args._private.maneuvers.forEach((maneuver) => { 
                this.addActionButton(
                    `btnChooseManeuver_${maneuver.id}`, maneuver.name, () => this.bgaPerformAction('actDuelUseManeuverFromCombatCard', { maneuverId: maneuver.id})) 
            });
        },

        'duelPayForManeuverFromCombatCard': () => {
            if (args._private.gambled || args._private.abnormalFlow)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBackWithTransition', { transition: 'backAbnormalFlow'}), { id: 'actBack', color: 'alert' });
            else
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actPayForCards`, _('Confirm'), () => this.onCombatCardPaymentConfirmed());
        },

        'duelChooseGambleCard': () => {
            if (args._private.cards.length == 0)
                this.statusBar.addActionButton('<', () => this.bgaPerformAction('actBack', {}), { id: 'actBack', color: 'alert' });
            this.addActionButton(`actChooseCardSelected`, _('Confirm Selection'), () => this.onChooseListCardConfirmed());
            dojo.addClass('actChooseCardSelected', 'disabled');
        },

        'planningPhaseResolveWhenRevealedCardsChooseOrder': () => {
            args.whenRevealedCards.forEach((card) => {
                this.addActionButton(
                    `actChooseWhenRevealedCard_${card.cardId}`,
                    `${card.playerName}: ${card.cardName}`,
                    () => this.bgaPerformAction('actChooseWhenRevealedCard', { cardId: card.cardId })
                );
            });
        },

        'chooseNextReaction': () => {
            args.reactions.forEach((r) => {
                const idsKey = r.eventIds.join('_');
                this.addActionButton(
                    `actChooseNextReaction_${idsKey}`,
                    r.label,
                    () => this.bgaPerformAction('actChooseNextReaction', { eventIds: JSON.stringify(r.eventIds) })
                );
            });
        },

        'duskPhaseDiscard': () => {
            this.addActionButton(`actChooseDiscardCards`, _('Confirm Selection'), () => this.onCardsChosenForDiscard());
            dojo.addClass('actChooseDiscardCards', 'disabled');

            //Code here instead of onEnteringState because multiactive client states are not ready at that point
            const player = this.gamedatas.players[this.player_id];
            const leader = player.leader;
            const panache = leader.panache;
            const count = this.factionHand.getCards().length;
            const expectedDiscardCount = count - panache;

            var translated = dojo.string.substitute(
                _("(${amount} card(s) to discard)"),
                {
                    amount: expectedDiscardCount
                }
            );

            const statusBarTitle = _('${you} have discarded ${discarded}/${count} card(s) down to your unmodified Leader Panache value of ${panache}:');
            this.bga.statusBar.setTitle(statusBarTitle, {
                discarded: this.factionHand.getSelection().length,
                count: expectedDiscardCount,
                panache: panache,
            });

            $('faction_hand_info').innerHTML = translated;
            this.factionHand.setSelectionMode('multiple');

        }
    };

    if( methods[stateName] )
        methods[stateName]()
    
    this.onUpdateActionButtons_7s5s( stateName, args );        
    this.onUpdateActionButtons_tac( stateName, args );
    this.onUpdateActionButtons_faf( stateName, args );
    this.onUpdateActionButtons_bas( stateName, args );
    this.onUpdateActionButtons_cad( stateName, args );
}

})
});
