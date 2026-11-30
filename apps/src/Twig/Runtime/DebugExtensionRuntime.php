<?php

namespace Labstag\Twig\Runtime;

use Twig\Extension\RuntimeExtensionInterface;

class DebugExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct()
    {
        // Inject dependencies if needed
    }

    /**
     * @param mixed[] $data
     */
    public function begin(array $data): string
    {
        $templates = $data['templates'];
        $count     = is_countable($templates) ? count($templates) : 0;
        if (is_null($templates) || 0 === $count) {
            return '';
        }

        $html = "<!--\nTHEME DEBUG\n";
        $html .= "THEME HOOK : '" . $templates['hook'] . "'\n";
        $fileCount = is_countable($templates['files'] ?? null) ? count($templates['files']) : 0;
        if (0 !== $fileCount) {
            $html .= "FILE NAME SUGGESTIONS: \n";
            foreach ($templates['files'] as $file) {
                $checked = ($templates['view'] == $file) ? 'X' : '*';
                $html .= ' ' . $checked . ' ' . $file . "\n";
            }
        }

        return $html . ("BEGIN OUTPUT from '" . $templates['view'] . "' -->\n");
    }

    /**
     * @param mixed[] $data
     */
    public function end(array $data): string
    {
        $templates = $data['templates'];
        $count     = is_countable($templates) ? count($templates) : 0;
        if (is_null($templates) || 0 === $count) {
            return '';
        }

        return "\n<!-- END OUTPUT from '" . $templates['view'] . "' -->\n";
    }
}
