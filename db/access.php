<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = [];
foreach (['view', 'manage', 'managecategories', 'manageshortcuts', 'manageupdates', 'importexport'] as $name) {
    $capabilities["local/quickaccess:$name"] = [
        'captype' => $name === 'view' ? 'read' : 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'riskbitmask' => $name === 'view' ? 0 : RISK_CONFIG,
        'archetypes' => [],
    ];
}
