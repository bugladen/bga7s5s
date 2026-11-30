---
name: create-city-event-card
description: Implement or finish a City Event Card (modules/php/cards/faf/_03cdNN.php, bas/_04cdNN.php, and similar). Use this skill whenever the user asks you to implement, finish, scaffold, or wire up a City Event Card, or when they reference a card whose class extends CityEventCard and has unimplemented Text. Triggers on phrases like "implement this city event", "finish _03cdNN", "finish _04cd07", "wire up the Forced ability", or "add a City Action to this event card."
---

# Creating a City Event Card

City event cards are city-deck cards that sit at a city location and modify play through Forced abilities, City Actions, or City Reactions. This skill is the playbook for fleshing out a `_03cdNN.php` / `_04cdNN.php` (or any `extends CityEventCard`) stub into a working card.

The `faf` branch established the rich interactive pattern — separate State classes, dedicated JS files per expansion, multi-player sequential loops via queued transitions. Follow that for City Actions / Reactions. **Pure Forced** (no player choice) stays on the card class only (see `bas/_04cd07`) — do not invent Action/State/JS scaffolding. **Forced that requires choosing** (e.g. "each player must choose one of their characters here") still needs State + JS; it is Forced timing/obligation, not a City Action — see `bas/_04cd11` and [pattern-a.md](pattern-a.md).

## How to use this skill (progressive disclosure)

1. Confirm `extends CityEventCard`. Parse cost vs effects with **Ability grammar (`•` / left-to-right)**, then classify each printed Text clause with the **Pick the Right Ability Shape** table below.
2. **Read only the companion files that match** - do not load every pattern file.
3. Mirror a code exemplar from [references.md](references.md) rather than inventing.
4. Before finishing, run the deep checklist in [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-a.md](pattern-a.md) | Forced ability |
| [pattern-b.md](pattern-b.md) | City Action (full faf flow) |
| [pattern-c.md](pattern-c.md) | City Reaction / Reaction while in Home |
| [wiring.md](wiring.md) | pre-commit + style |
| [sub-patterns.md](sub-patterns.md) | reusable sub-patterns (loops, choosers, etc.) |
| [references.md](references.md) | exemplars |
| [checklist.md](checklist.md) | full finish checklist |

When in doubt, mirror a reference rather than invent.

## Base Anatomy

Every `CityEventCard` lives under `modules/php/cards/<expansion>/` (e.g. `faf/`, `bas/`) and inherits from `CityEventCard`, which itself extends `Card` and uses `CityDeckCardTrait`. Required scaffolding (already present in stubs):

```php
namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf; // or bas, tac, …

use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityEventCard;

class _03cdNN extends CityEventCard
{
    public function __construct()
    {
        parent::__construct();

        $this->Name           = clienttranslate('...');
        $this->Image          = '03cdNN.jpg';
        $this->ExpansionName  = 'faf';   // or bas / _7s5s / tac
        $this->ExpansionNumber = 3;      // bas = 4
        $this->CardNumber     = 0;       // city deck cards keep CardNumber = 0
        $this->CityCardNumber = NN;      // the visible city number on the card

        $this->Traits = [ clienttranslate('...'), ];

        $this->Text = clienttranslate("...");

        $this->resetCard();
    }
}
```

Key facts:
- The card's runtime `$this->Location` is the city location it currently occupies (e.g. `Game::LOCATION_CITY_OLES_INN`). For **in-play** Forced/Reactions use `$event->theah->cardInCity($this)`. For **"when this card is revealed"** Forced, gate on `EventCityCardAddedToLocation` + `$event->cardId == $this->Id` instead — see [pattern-a.md](pattern-a.md).
- `CityEventCard::handleEvent` clears per-day usage tracking on `EventNewDay`. Always call `parent::handleEvent($event)` first when overriding.
- Text tooltips for events are already wired in `modules/js/Utilities.js` (`createTextTooltipForEvent`) — no JS changes needed for a new event's tooltip.
- File naming: leading underscore + the city-card image stem, e.g. `_03cd08.php` for `03cd08.jpg`, `_04cd07.php` for `04cd07.jpg`. Class name matches the filename.
- Interactive City Actions **and interactive Forced** need expansion-scoped JS (`OnEnteringState.<exp>.js`, etc.). Pure Forced (no choice) does not.


## Ability grammar (`•` / left-to-right)

Parse every printed ability with these rules **before** picking a pattern:

1. **Cost is left of the `•` (dot).** Costs/conditions gate availability and must succeed for the ability to be used. No `•` → no cost (every clause is an effect).
2. **Effects are right of the `•`.** When there is no `•`, the whole line after the keyword is effects.
3. **Effects resolve left to right if possible.** If an effect cannot resolve (no legal target, condition false, etc.), skip it and continue with the next effect. Do **not** gate the whole ability's availability on a later effect that might fail — earlier effects still happen.

Examples: Yepikhodov `Action_03051` (move always; En Garde only if applicable). When the printed line puts a target **before** the `•`, that target is a cost — gate availability on it (CAD Valeri `Action_05DabneyUS01` PTv0.5.1).


## Pick the Right Ability Shape

Read the card's `Text` and classify each clause before writing any code:

| Card phrase | Pattern |
|---|---|
| **`<b>Forced:</b>` / `<b>City Forced:</b>`** — auto-triggers, **no player choice** | Override `handleEvent` on the card class only. No Action/Reaction/State/JS. Multiple Forced paragraphs = multiple `if` branches. Reveal → `EventCityCardAddedToLocation`; end of High Drama → `EventHighDramaPhaseEnd`; beginning of Dusk → `EventDuskPhaseBegin`; character becomes engaged → `EventCardEngaged` — see [pattern-a.md](pattern-a.md). Exemplars: `bas/_04cd07` (reveal + end HD draws), `bas/_04cd19` (reveal → Renown; engage → wound). |
| **`<b>Forced:</b>` that says "must choose" / each player picks a target** | Still Forced (not a City Action/Reaction). Card `handleEvent` queues per-player `createTransitionEvent`s; State class + expansion JS for the picker. No Pass if "must"; zombie auto-picks. See [pattern-a.md](pattern-a.md) "Interactive Forced" and [sub-patterns.md](sub-patterns.md). Exemplar: `bas/_04cd11`. |
| **Continuous location rule** (no Forced/Action label) — e.g. "Characters at this location cannot refuse challenges" | Static helper on the card class + wire into challenge accept args / refuse handler / JS Refuse disable. **Do not** mint a `CHALLENGE_TYPE`. See [sub-patterns.md](sub-patterns.md) "Location-scoped cannot refuse". Exemplar: `bas/_04cd09`. |
| **`<b>City Action:</b>`** — player spends an action | Implement `IHasActions`, `use ActionTrait`, create `actions/Action_03cdNN.php`. State class(es) + JS wiring if it needs interactive steps. See [pattern-b.md](pattern-b.md). |
| **`… Unlimited.`** on a City Action | Card stays in play and may be used repeatedly (any player, any number of times). Call `$this->setUsed($theah, false)` after resolve — **no** `$playersUsed`. See [pattern-b.md](pattern-b.md) Unlimited flavor and [sub-patterns.md](sub-patterns.md). Exemplar: `bas/_04cd09`. |
| **`<b>City Reaction:</b>`** — player chooses to trigger in response to an event while the card is in a city location | Implement `IHasReactions`, `use ReactionTrait`, create `reactions/Reaction_03cdNN.php`. |
| **`<b>Reaction:</b>`** (no "City" prefix) — player chooses to trigger while the card is in their **Home** | Same `IHasReactions` + `ReactionTrait` + `reactions/Reaction_03cdNN.php` plumbing as City Reaction. The only difference is the `handleEvent` location guard: check `$owner->Location == Game::LOCATION_PLAYER_HOME` instead of `cardInCity($owner)`. See `_03cd20` (Early Morning Arrangements) — first CityEventCard precedent for a Home-located reaction. Requires the card to actually be able to *land* in a player's Home, which is its own sub-pattern (below). |

A single card can combine these (e.g. Penya `_03cd01` has both a City Forced and a City Action; `_03cd20` has a Reaction at end of Planning while in Home AND a City Action that puts itself into Home; `_04cd09` has a continuous refuse lock AND an Unlimited City Action; `_04cd11` is interactive Forced only; `_04cd19` is pure dual Forced only).


## Finish (short)

1. Walk each printed Text clause to exactly one pattern (see shape table). Distinguish **pure** Forced vs Forced-with-choice before skipping State/JS.
2. Match constructor fields / Traits / CardNumber to the printed card.
3. Put abilities in the correct subdirectory files; wire states + JS when needed - see companions. Dusk begin pickers register under `DUSK_PHASE_BEGIN_EVENTS`, not High Drama EVENTS.
4. Satisfy pre-commit literals; run `php -l` on touched PHP.
5. CityEventCard: set CityCardNumber; pure Forced often lives on the card class itself.

**Deep checklist:** [checklist.md](checklist.md)
