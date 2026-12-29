<?php

namespace App\View\Components;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class MovementChart extends Component
{
    /** Distance between gridlines, always a round number. */
    public int $step;

    /** Value at the top gridline. */
    public int $ceiling;

    /**
     * @param  Collection<int, array{date: Carbon, in: int, out: int}>  $days
     */
    public function __construct(public Collection $days)
    {
        $max = max(1, $days->max('in'), $days->max('out'));
        $magnitude = 10 ** (int) floor(log10($max));

        $this->step = 1;
        foreach ([0.2, 0.5, 1, 2, 5] as $factor) {
            $this->step = max(1, (int) ($magnitude * $factor));
            if ($max / $this->step <= 5) {
                break;
            }
        }

        $this->ceiling = (int) ceil($max / $this->step) * $this->step;
    }

    public function render(): View
    {
        return view('components.movement-chart');
    }
}
