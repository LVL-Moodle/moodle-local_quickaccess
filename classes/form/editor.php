<?php
namespace local_quickaccess\form;
use local_quickaccess\menu;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

class editor extends \moodleform {
    protected function definition() {
        $m = $this->_form;
        [$fields, $parents, $roles, $revision] = $this->_customdata;
        $m->addElement('hidden', 'revision', $revision);
        $m->setType('revision', PARAM_ALPHANUM);
        foreach ($fields as $key => $value) {
            $label = get_string($key, menu::NAME);
            if ($key === 'open' && !isset($fields['url'])) {
                $label = get_string('expanded', menu::NAME);
            }
            if (in_array($key, ['symbol', 'icon'])) {
                $icons = explode(' ', menu::ICONS);
                $m->addElement('select', $key, $label, array_combine($icons, $icons));
                $m->addElement('html', '<div class="text-center mb-3"><button type="button" id="lqa-icons" class="btn btn-outline-primary">' . $label . '</button></div>');
            } else if ($key === 'roles') {
                $m->addElement('autocomplete', $key, $label, $roles, ['multiple' => true]);
            } else if ($key === 'parent') {
                $m->addElement('select', $key, $label, $parents);
            } else if ($key === 'kind') {
                $options = [];
                foreach (['page', 'plugin', 'internal', 'external'] as $kind) {
                    $options[$kind] = get_string($kind, menu::NAME);
                }
                $m->addElement('select', $key, $label, $options);
            } else if (is_int($value) && !in_array($key, ['size', 'gap', 'position'])) {
                $m->addElement('advcheckbox', $key, $label);
            } else {
                $m->addElement('text', $key, $label, ['size' => 42]);
                $m->setType($key, is_int($value) ? PARAM_INT : PARAM_RAW_TRIMMED);
                if (in_array($key, ['title', 'url'])) {
                    $m->addRule($key, null, 'required', null, 'client');
                }
            }
            $m->setDefault($key, $value);
        }
        if (isset($fields['inherit'])) {
            $m->disabledIf('inherit', 'parent', 'eq', '');
            $m->disabledIf('roles', 'inherit', 'checked');
        }
        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (isset($data['url'])) {
            try {
                $url = menu::url($data['url']);
                if (($data['kind'] === 'external') !== str_starts_with($url, 'https://')) {
                    throw new \InvalidArgumentException();
                }
            } catch (\InvalidArgumentException $e) {
                $errors['url'] = get_string('invalid', menu::NAME);
            }
        }
        return $errors;
    }
}
