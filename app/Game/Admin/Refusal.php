<?php

/**
 * Een beheeractie die niet mag of niet kan; de boodschap is de melding.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

final class Refusal extends \RuntimeException
{
}
