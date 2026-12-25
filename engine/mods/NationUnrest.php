<?php
declare(strict_types=1);

/** Percent of what Old Man Harrow would have had from the street of a city that he has (Harrow.php). No query. */
function nation_street(int $city): int
{
    return nation_out($city) ? 50 : 100;
}
