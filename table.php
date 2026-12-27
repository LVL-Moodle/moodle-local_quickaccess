<?php
defined('MOODLE_INTERNAL') || die();
echo html_writer::link(new moodle_url($base, ['edit' => 'new']), get_string('add'), ['class' => 'btn btn-primary my-3']);
echo '<div class="d-flex flex-wrap mb-3" id="lqa-filter"><input class="form-control w-auto" type="search" placeholder="' . get_string('search') . '">';
foreach (['parent' => $parents, 'active' => [1 => $t('active'), 0 => $t('inactive')], 'roles' => $roles] as $name => $options) {
    if ($iscat && $name === 'parent') {
        continue;
    }
    echo html_writer::select($options, $name, '*', ['*' => $t($name)], ['class' => 'form-control w-auto']);
}
echo '</div>' . $start . '<input type="hidden" name="confirmed" value="0">';
foreach (['active', 'inactive', 'clone', 'delete'] as $op) {
    echo $button($op, $op === 'delete' ? get_string('delete') : $t($op));
}
if (!$iscat) {
    echo html_writer::select($parents, 'destination', '', false) . $button('move', $t('move'));
}
echo '<div class="table-responsive"><table class="table table-hover" id="lqa-list"><thead><tr><th><input type="checkbox" aria-label="' . get_string('selectall') . '"></th>';
foreach (['position', 'icon', 'title', 'parent', 'roles', 'active'] as $key) {
    echo '<th><button type="button" class="btn btn-link">' . $t($key) . '</button></th>';
}
echo '<th>' . get_string('actions') . '</th></tr></thead><tbody>';
$i = 0;
foreach ($subset as $row) {
    $id = $row['id'];
    echo html_writer::start_tag('tr', ['draggable' => 'true', 'data-id' => $id, 'data-parent' => $row['parent'],
        'data-active' => $row['active'], 'data-roles' => json_encode($row['roles'])]);
    echo '<td><input type="checkbox" name="ids[]" value="' . $id . '" aria-label="' . s($row['title']) . '"></td>';
    echo '<td class="text-nowrap"><span>' . ++$i . '</span>';
    foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow) {
        echo '<button type="button" class="btn btn-link" data-dir="' . $dir . '" aria-label="' . get_string('move' . $dir) . '">' . $arrow . '</button>';
    }
    echo '</td><td><i class="fa fa-' . s($row['icon']) . '" style="color:' . s($row['color']) . '"></i></td>';
    echo '<td title="' . s($row['hint']) . '">' . s($row['title']) . '</td><td>' . s($parents[$row['parent']]) . '</td>';
    echo '<td>' . s(implode(', ', array_intersect_key($roles, array_flip($row['roles']))) ?: '—') . '</td>';
    echo '<td>' . $t($row['active'] ? 'active' : 'inactive') . '</td><td>';
    echo html_writer::link(new moodle_url($base, ['edit' => $id]), get_string('edit'), ['class' => 'btn btn-link']);
    if (!$iscat) {
        $href = str_starts_with($row['url'], '/') ? $CFG->wwwroot . $row['url'] : $row['url'];
        echo html_writer::tag('a', $t('test'), ['href' => $href, 'target' => '_blank', 'rel' => 'noopener noreferrer']);
    }
    echo '</td></tr>';
}
echo '</tbody></table></div></form>';
