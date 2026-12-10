<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace customfield_apsolu_category;

/**
 * Base class for custom fields data controllers
 *
 * This class is a wrapper around the persistent data class that allows to define
 * how the element behaves in the instance edit forms.
 *
 * Contrôle le formulaire d'édition des données d'une instance de champ personnalisé.
 * Enregistre un entier représentant des secondes. À l'affichage, la valeur est formatée en HH:MM.
 *
 * @package   customfield_apsolu_category
 * @copyright 2026 Université Rennes 2
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class data_controller extends \core_customfield\data_controller {
    /**
     * Return the name of the field in the db table {customfield_data} where the data is stored
     *
     * Must be one of the following:
     *   intvalue - can store integer values, this field is indexed
     *   decvalue - can store decimal values
     *   shortcharvalue - can store character values up to 255 characters long, this field is indexed
     *   charvalue - can store character values up to 1333 characters long, this field is not indexed but
     *     full text search is faster than on field 'value'
     *   value - can store character values of unlimited length ("text" field in the db)
     *
     * @return string
     */
    public function datafield(): string {
        return 'shortcharvalue';
    }

    /**
     * Add a field to the instance edit form.
     *
     * @param \MoodleQuickForm $mform
     */
    public function instance_form_definition(\MoodleQuickForm $mform) {
        $field = $this->get_field();
        $config = $field->get('configdata');
        $defaultvalue = $config['defaultvalue']['categoryid'];

        $options = $this->get_field()->get_options();

        $elementname = sprintf('%s[categoryid]', $this->get_form_element_name());
        $mform->addElement('select', $elementname, $this->get_field()->get_formatted_name(), $options);

        if (isset($options[$defaultvalue]) === true) {
            $mform->setDefault($elementname, $defaultvalue);
        }

        if ($field->get_configdata_property('required')) {
            $mform->addRule($elementname, null, 'required', null, 'client');
        }

        $elementname = sprintf('%s[additionalstr]', $this->get_form_element_name());
        $mform->addElement('text', $elementname, get_string('additional_label', 'customfield_apsolu_category'), ['size' => '50']);
        $mform->setType($elementname, PARAM_TEXT);
        $mform->setDefault($elementname, $config['defaultvalue']['additionalstr']);
    }

    /**
     * Saves the data coming from form
     *
     * @param \stdClass $datanew data coming from the form
     */
    public function instance_form_save(\stdClass $datanew) {
        $elementname = $this->get_form_element_name();
        if (property_exists($datanew, $elementname) === false) {
            return;
        }

        if (isset($datanew->{$elementname}['categoryid']) === false) {
            return;
        }

        $categoryid = $datanew->{$elementname}['categoryid'];

        $additionalstr = '';
        if (isset($datanew->{$elementname}['additionalstr']) === true) {
            $additionalstr = trim($datanew->{$elementname}['additionalstr']);
        }

        $jsonvalue = json_encode(['categoryid' => $categoryid, 'additionalstr' => $additionalstr]);

        $this->data->set('intvalue', $categoryid);
        $this->data->set('charvalue', $additionalstr);
        $this->data->set($this->datafield(), $jsonvalue);
        $this->data->set('value', $jsonvalue);
        $this->save();
    }

    /**
     * Validates data for this field.
     *
     * Called from instance edit form in validation()
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function instance_form_validation(array $data, array $files): array {
        $errors = parent::instance_form_validation($data, $files);

        if ($this->get_field()->get_configdata_property('required')) {
            // Standard required rule does not work on select element.
            $elementname = sprintf('%s[categoryid]', $this->get_form_element_name());
            if (empty($data[$elementname]) === true) {
                $errors[$elementname] = get_string('err_required', 'form');
            }
        }

        return $errors;
    }

    /**
     * Prepares the custom field data related to the object to pass to mform->set_data() and adds them to it
     *
     * This function must be called before calling $form->set_data($object);
     *
     * @param \stdClass $instance the entity that has custom fields, if 'id' attribute is present the custom
     *    fields for this entity will be added, otherwise the default values will be added.
     */
    public function instance_form_before_set_data(\stdClass $instance) {
        $value = $this->get($this->datafield());
        if ($value === null) {
            $value = $this->get_default_value();
        }

        $data = json_decode($value, $associative = true);
        if (isset($data['categoryid'], $data['additionalstr']) === false) {
            $data = json_decode($this->get_default_value(), $associative = true);
        }

        $instance->{$this->get_form_element_name()} = $data;
    }

    /**
     * Returns the default value as it would be stored in the database (not in human-readable format).
     *
     * @return mixed
     */
    public function get_default_value() {
        $defaultvalue = $this->get_field()->get_configdata_property('defaultvalue');

        $options = $this->get_field()->get_options();
        if (isset($options[$defaultvalue['categoryid']]) === false) {
            $defaultvalue['categoryid'] = '';
        }

        return json_encode($defaultvalue);
    }

    /**
     * Retourne le nom de la catégorie, sans le libellé complémentaire.
     *
     * @return string|null Retourne null si un problème survient.
     */
    public function get_apsolu_category_name(): ?string {
        $value = json_decode($this->get_value(), $associative = true);

        if (isset($value['categoryid'], $value['additionalstr']) === false) {
            return null;
        }

        $options = $this->get_field()->get_options();
        if (array_key_exists($value['categoryid'], $options)) {
            $label = $options[$value['categoryid']];

            return format_string(
                $label,
                true,
                ['context' => $this->get_field()->get_handler()->get_configuration_context()]
            );
        }

        return null;
    }

    /**
     * Retourne le complémentaire de la catégorie, sans le libellé principal.
     *
     * @return string|null Retourne null si un problème survient.
     */
    public function get_apsolu_additional_string(): ?string {
        $value = json_decode($this->get_value(), $associative = true);

        if (isset($value['categoryid'], $value['additionalstr']) === false) {
            return null;
        }

        return format_string(
            $value['additionalstr'],
            true,
            ['context' => $this->get_field()->get_handler()->get_configuration_context()]
        );
    }

    /**
     * Returns the value as it is stored in the database or default value if data record is not present
     *
     * @return mixed
     */
    public function get_value(): string {
        $value = $this->get($this->datafield());
        if ($value === null) {
            return $this->get_default_value();
        }

        $data = json_decode($value);
        if (isset($data->categoryid, $data->additionalstr) === false) {
            return $this->get_default_value();
        }

        return json_encode($data);
    }

    /**
     * Returns value in a human-readable format
     *
     * @return mixed|null value or null if empty
     */
    public function export_value() {
        $value = json_decode($this->get_value(), $associative = true);

        if (isset($value['categoryid'], $value['additionalstr']) === false) {
            return null;
        }

        $options = $this->get_field()->get_options();
        if (array_key_exists($value['categoryid'], $options)) {
            $label = $options[$value['categoryid']];

            if (empty($value['additionalstr']) === false) {
                // Ajoute le libellé complémentaire si il existe.
                $label .= sprintf(' (%s)', $value['additionalstr']);
            }

            return format_string(
                $label,
                true,
                ['context' => $this->get_field()->get_handler()->get_configuration_context()]
            );

        }

        return null;
    }

    /**
     * Compare l'objet courant avec un autre objet.
     *
     * @param \core_customfield\data_controller $otherobject Un objet a comparé avec l'objet courant.
     *
     * @return int Retourne 0 si les 2 objets sont identiques,
     *             un entier négatif si l'objet courant est inférieur à l'autre objet ou
     *             un entier positif si l'objet courant est supérieur à l'autre objet.
     */
    public function compare_with(\core_customfield\data_controller $otherobject): int {
        $value1 = $this->export_value() ?? '';
        $value2 = $otherobject->export_value() ?? '';

        return strcoll($value1, $value2);
    }
}
