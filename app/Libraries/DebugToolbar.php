<?php

declare(strict_types=1);

namespace App\Libraries;

final class DebugToolbar extends \CodeIgniter\Debug\Toolbar
{
    protected function format(string $data, string $format = 'html'): string
    {
        $output = parent::format($data, $format);
        if ($format !== 'html') {
            return $output;
        }

        // CI can evict the selected request or another tab can change its stored timestamp.
        // Guard just the history highlight in the framework script until CI handles a missing row.
        $highlight = 'ciDebugBar.addClass(btn.parentNode.parentNode, "current");';
        $position = strpos($output, $highlight);
        if ($position === false || $position >= strpos($output, '</script>')) {
            return $output;
        }

        return substr_replace($output, 'if (btn) { ' . $highlight . ' }', $position, strlen($highlight));
    }
}
