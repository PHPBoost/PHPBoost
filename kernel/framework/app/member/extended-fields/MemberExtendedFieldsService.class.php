<?php
/**
 * This class is responsible for updated, displayed and registed of member extended fields.
 * @package     PHPBoost
 * @subpackage  Member\extended-fields
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Kevin MASSY <reidlos@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 03
 * @since       PHPBoost 3.0 - 2010 12 10
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class MemberExtendedFieldsService
{
	private HTMLForm $form;

	public function __construct(HTMLForm $form)
	{
		$this->form = $form;
	}

	/**
	 * This function displayed fields form
	 */
	public function display_form_fields(?int $user_id = null): void
	{
		$extended_fields_displayed = PersistenceContext::get_querier()->row_exists(DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST, 'WHERE display=1');
        if ($extended_fields_displayed)
		{
			$fieldset = new FormFieldsetHTML('other', LangLoader::get_message('common.other', 'common-lang'));
			$this->form->add_fieldset($fieldset);

			if ($user_id == null)
			{
				$this->display_create_form($fieldset);
			}
			else
			{
				$this->display_update_form($fieldset, $user_id);
			}
		}
	}

	/**
	 * This function displayed fields profile
	 */
	public static function display_profile_fields(int $user_id): array
	{
		$fields = [];
		$extended_fields_displayed = PersistenceContext::get_querier()->row_exists(DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST, 'WHERE display=1');
		if ($extended_fields_displayed)
		{
			$result = PersistenceContext::get_querier()->select("
                SELECT exc.name, exc.description, exc.field_type, exc.required, exc.field_name, exc.possible_values, exc.default_value, exc.auth, exc.regex, ex.*
                FROM " . DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST . " exc
                LEFT JOIN " . DB_TABLE_MEMBER_EXTENDED_FIELDS . " ex ON ex.user_id = :user_id
                WHERE exc.display = 1
                ORDER BY exc.position
                ", [
                    'user_id' => $user_id
                ]
            );
			while ($extended_field = $result->fetch())
			{
				if (AppContext::get_current_user()->check_auth(TextHelper::unserialize($extended_field['auth']), ExtendedField::READ_PROFILE_AUTHORIZATION))
				{
					$value = !empty($extended_field[$extended_field['field_name']]) ? $extended_field[$extended_field['field_name']] : $extended_field['default_value'];
					$extended_field['value'] = self::unset_protection_for_serialized_string($value);

					$member_extended_field = new MemberExtendedField();
					$member_extended_field->set_user_id($user_id);
					$member_extended_field->set_properties($extended_field);

					$display_field_profile = $member_extended_field->get_instance()->display_field_profile($member_extended_field);
					if ($display_field_profile)
                    {
						$fields[] = $display_field_profile;
                    }
				}
			}
			$result->dispose();
		}
		return $fields;
	}

	/**
	 * This function register fields
	 */
	public function get_data(int $user_id): mixed
	{
		$has_error = $error = false;
		$data = [];
		$extended_fields_displayed = PersistenceContext::get_querier()->row_exists(DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST, 'WHERE display=1');
		if ($extended_fields_displayed)
		{
			$extended_fields_cache = ExtendedFieldsCache::load()->get_extended_fields();
			foreach ($extended_fields_cache as $id => $extended_field)
			{
				if ($extended_field['display'] == 1 && AppContext::get_current_user()->check_auth($extended_field['auth'], ExtendedField::READ_EDIT_AND_ADD_AUTHORIZATION))
				{
					$extended_field['value'] = '';
					$member_extended_field = new MemberExtendedField();
					$member_extended_field->set_properties($extended_field);
					$member_extended_field->set_user_id($user_id);

					try {
						$data[$extended_field['field_name']] = self::set_protection_for_serialized_string($member_extended_field->get_instance()->get_data($this->form, $member_extended_field));
					} catch (MemberExtendedFieldErrorsMessageException $e) {
						$has_error = true;
						$error = $e->getMessage();
					}
				}
			}
		}

		if (!$has_error)
        {
			return $data;
        }
		else
        {
			throw new MemberExtendedFieldErrorsMessageException($error);
        }
	}

	/**
	 * This private function display form create
	 */
	private function display_create_form(FormFieldset $fieldset): void
	{
		$extended_fields_cache = ExtendedFieldsCache::load()->get_extended_fields();
		foreach ($extended_fields_cache as $id => $extended_field)
		{
			if ($extended_field['display'] == 1 && AppContext::get_current_user()->check_auth($extended_field['auth'], ExtendedField::READ_EDIT_AND_ADD_AUTHORIZATION))
			{
				$extended_field['value'] = '';
				$member_extended_field = new MemberExtendedField();
				$member_extended_field->set_fieldset($fieldset);
				$member_extended_field->set_properties($extended_field);

				$member_extended_field->get_instance()->display_field_create($member_extended_field);
			}
		}
	}

	/**
	 * This private function display form update
	 */
	private function display_update_form(FormFieldset $fieldset, int $user_id): void
	{
		$result = PersistenceContext::get_querier()->select("
            SELECT exc.name, exc.description, exc.field_type, exc.required, exc.field_name, exc.possible_values, exc.default_value, exc.auth, exc.regex, ex.*
            FROM " . DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST . " exc
            LEFT JOIN " . DB_TABLE_MEMBER_EXTENDED_FIELDS . " ex ON ex.user_id = :user_id
            WHERE exc.display = 1
            ORDER BY exc.position
            ", [
                'user_id' => $user_id
            ]
        );
		while ($extended_field = $result->fetch())
		{
			if (AppContext::get_current_user()->check_auth(TextHelper::unserialize($extended_field['auth']), ExtendedField::READ_EDIT_AND_ADD_AUTHORIZATION))
			{
				$value = !empty($extended_field[$extended_field['field_name']]) ? $extended_field[$extended_field['field_name']] : $extended_field['default_value'];
				$extended_field['value'] = self::unset_protection_for_serialized_string($value);
				$member_extended_field = new MemberExtendedField();
				$member_extended_field->set_user_id($user_id);
				$member_extended_field->set_fieldset($fieldset);
				$member_extended_field->set_properties($extended_field);

				$member_extended_field->get_instance()->display_field_update($member_extended_field);
			}
		}
		$result->dispose();
	}

	/**
	 * This function deletes the extended fields of the user
	 * @param int $user_id id of the user.
	 */
	public static function delete_user_fields(int $user_id): void
	{
		$result = PersistenceContext::get_querier()->select("
            SELECT exc.name, exc.description, exc.field_type, exc.required, exc.field_name, exc.possible_values, exc.default_value, exc.auth, exc.regex, ex.*
            FROM " . DB_TABLE_MEMBER_EXTENDED_FIELDS_LIST . " exc
            LEFT JOIN " . DB_TABLE_MEMBER_EXTENDED_FIELDS . " ex ON ex.user_id = :user_id
            ", [
                'user_id' => $user_id
            ]
        );
		while ($extended_field = $result->fetch())
		{
			$value = !empty($extended_field[$extended_field['field_name']]) ? $extended_field[$extended_field['field_name']] : $extended_field['default_value'];
			$extended_field['value'] = self::unset_protection_for_serialized_string($value);
			$member_extended_field = new MemberExtendedField();
			$member_extended_field->set_user_id($user_id);
			$member_extended_field->set_properties($extended_field);
			$member_extended_field->get_instance()->delete_field($member_extended_field);
		}
	}

	/**
	 * This public function return the data sent by the user depending field_name
	 */
	public static function return_field_member(string $field_name, int $user_id, bool $rewrite = false): mixed
	{
		if ($rewrite)
		{
			$field_name = 'f_' . $field_name;
		}

		try
        {
			return PersistenceContext::get_querier()->get_column_value(DB_TABLE_MEMBER_EXTENDED_FIELDS, $field_name, 'WHERE user_id =:user_id', ['user_id' => $user_id]);
		}
        catch (RowNotFoundException $e)
        {
			return '';
		}
	}

	/**
	 * This protects the string that will be serialized
	 */
	public static function set_protection_for_serialized_string(?string $string): string
	{
		return ($string ? str_replace('";', '"\;', $string) : '');
	}

	/**
	 * This remove the protection on the string that was serialized
	 */
	public static function unset_protection_for_serialized_string(?string $string): string
	{
		return ($string ? str_replace('"\;', '";', $string) : '');
	}
}
?>
