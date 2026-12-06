<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Bloodpact;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;

class _05Bloodpact extends Scheme implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Signed in Blood";
        $this->Image = "05Bloodpact.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 7;

        $this->initializeFaction("Vodacce");

        $this->Initiative = 54;
        $this->PanacheModifier = 0;

        $this->Traits = [
            "Bargain",
            "Duress",
        ];

        $this->Text = "<p>Add a Renown to two different locations.</p>
<hr />
<p><b>Action:</b> Wound your performer • Reveal the top six cards of the City Deck. You may lose control of a location to recruit a revealed Mercenary to this location at -1 cost. Sink the rest. <i>(Your performer may parley.)</i></p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Bloodpact(),
        ];
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveScheme && $event->scheme->Id == $this->Id)
        {
            $event->theah->game->notify->all("message", '${scheme_inject_code} now resolves. ${player_name} must choose two city locations to place Renown onto.', [
                "scheme_inject_code" => $this->getInjectCode(),
                "player_name" => $event->playerName,
            ]);

            // WHY: MEDIUM so this pick drains before the next player's EventResolveScheme (LOW).
            $transition = EventFactory::createTransitionEvent($event->playerId, $this->Id, "05Bloodpact");
            $transition->priority = Event::MEDIUM_PRIORITY;
            $event->theah->queueEvent($transition);
        }
    }
}
