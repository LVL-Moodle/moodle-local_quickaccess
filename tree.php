<?php
define('AJAX_SCRIPT', true);
require_once('../../config.php');
use local_quickaccess\menu;
use local_quickaccess\sidebar;

require_login();
require_sesskey();
$PAGE->set_context(context_system::instance());
if (!data_submitted() || !sidebar::editable()) {
    throw new moodle_exception('nopermissions', 'error', '', 'Quick Access');
}
header('Content-Type: application/json');
try {
    $data = menu::read();
    $items = array_column($data['items'], null, 'id');
    $request = json_decode(required_param('payload', PARAM_RAW), true, 8, JSON_THROW_ON_ERROR);
    $op = $request['op'];
    $id = $request['id'] ?? '';
    if ($id !== '' && !isset($items[$id])) {
        throw new InvalidArgumentException();
    }
    $change = $op . ' / ' . ($items[$id]['title'] ?? '');
    if ($op === 'box' || $op === 'removebox') {
        $boxes = array_column($data['boxes'], null, 'id');
        $key = $request['box'];
        if (!is_string($key) || ($key !== 'new' && !isset($boxes[$key]))) {
            throw new InvalidArgumentException();
        }
        if ($op === 'removebox') {
            if (!$key || $key === 'new' || in_array($key, array_column($items, 'parent'), true)) {
                throw new InvalidArgumentException();
            }
            $change .= $boxes[$key]['title'];
            unset($boxes[$key]);
        } else {
            $key = $key === 'new' ? 'box' . bin2hex(random_bytes(8)) : $key;
            $boxes[$key] = ['id' => $key, 'title' => trim($request['title']),
                'icon' => $request['icon'], 'roles' => $request['roles'],
                'showadmin' => $request['showadmin'] ?? $boxes[$key]['showadmin'] ?? 0];
            $change .= $boxes[$key]['title'] . ' / ' . implode(',', $request['roles']);
        }
        $data['boxes'] = array_values($boxes);
    } else if ($op === 'delete' && $id !== '' && !empty($request['confirmed'])) {
        unset($items[$id]);
    } else if ($op === 'move' && $id !== '') {
        $parent = $request['parent'];
        $before = $request['before'];
        $item = $items[$id];
        unset($items[$id]);
        if ($before !== '' && (!isset($items[$before]) || $items[$before]['parent'] !== $parent)) {
            throw new InvalidArgumentException();
        }
        $item['parent'] = $parent;

        $index = $before === '' ? count($items) : array_search($before, array_keys($items));
        array_splice($items, $index, 0, [$item]);
        $change .= ' / ' . $parent;
    } else if ($op === 'save') {
        $item = $request['item'];
        $item['id'] = $id ?: bin2hex(random_bytes(8));
        if ($id && ($items[$id]['kind'] === 'category') !== ($item['kind'] === 'category')) {
            throw new InvalidArgumentException();
        }

        if ($item['inherit']) {
            $item['roles'] = [];
        }
        $items[$item['id']] = $item;
        $change .= ' / ' . $item['title'] . ' / ' . ($item['inherit'] ? 'inherit' : implode(',', $item['roles']));
    } else {
        throw new InvalidArgumentException();
    }
    $data['items'] = array_values($items);
    menu::save($data, $change, required_param('revision', PARAM_ALPHANUM));
    $saved = menu::read();
    echo json_encode(['items' => sidebar::boxes($saved, true), 'visible' => sidebar::boxes($saved),
        'revision' => sha1(get_config(menu::NAME, 'document')),
        'heading' => $data['options']['heading'] ?: get_string('quick', menu::NAME)], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(409);
    echo json_encode(['error' => get_string('invalid', menu::NAME)]);
}
