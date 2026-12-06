<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions;

/**
 * Aurora second equip-discount Reaction — identical to Reaction_05Auroraa.
 * WHY: Separate class so ClassId / setOwnerId Id differ from Auroraa (two printed
 * Reactions on the same scheme). Inheritance keeps the Activate/discount logic DRY.
 */
class Reaction_05Aurorab extends Reaction_05Auroraa
{
}
