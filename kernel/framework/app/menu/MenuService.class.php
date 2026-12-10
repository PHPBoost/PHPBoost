<?php
/**
 * This service manage kernel menus by adding the persistance to menus objects.
 * It also provides all moving and disabling methods to change the website appearance.
 * @package     PHPBoost
 * @subpackage  Menu
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Loic ROUCHON <horn@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 07
 * @since       PHPBoost 2.0 - 2008 11 13
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Arnaud GENET <elenwii@phpboost.com>
 * @author      mipel <mipel@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class MenuService
{
	const MOVE_UP = -1;
	const MOVE_DOWN = 1;

	/**
	 * @var DBQuerier
	 */
	private static DBQuerier $querier;

	/**
	 * @var array the columns needed to instanciate a menu
	 */
	private static array $columns = ['id', 'object', 'class', 'block', 'position', 'enabled'];

	public static function __static(): void
	{
		self::$querier = PersistenceContext::get_querier();
	}

	## Menus ##
	/**
	*
	* @param $block
	* @param $enabled
	* @return Menu[]
	*/
	public static function get_menu_list(string $class = Menu::MENU__CLASS, int $block = Menu::BLOCK_POSITION__ALL, int $enabled = Menu::MENU_ENABLE_OR_NOT): array
	{
		$fragment = self::build_menu_list_query_conditions($class, $block, $enabled);
		$menus = [];
		$results = self::$querier->select_rows(DB_TABLE_MENUS, self::$columns, $fragment->get_query() . ' ORDER BY position ASC', $fragment->get_parameters());

        foreach ($results as $row)
		{
			$menus[$row['id']] = self::initialize($row);
		}
		$results->dispose();

		return $menus;
	}

	public static function get_menus_map(): array
	{
		$menus = self::initialize_menus_map();
		$results = self::$querier->select_rows(DB_TABLE_MENUS, self::$columns, 'ORDER BY position ASC');
		foreach ($results as $row)
		{
			if ($row['enabled'] != Menu::MENU_ENABLED)
			{
				$menus[Menu::BLOCK_POSITION__NOT_ENABLED][] = self::initialize($row);
			}
			else
			{
				$menus[$row['block']][] = self::initialize($row);
			}
		}
		$results->dispose();

		return $menus;
	}

	/**
	 * Retrieve a Menu Object from the database by its id
	 * @param int $id the id of the Menu to retrieve from the database
	 * @return Menu the requested Menu if it exists else, null
	 */
	public static function load(int $id): ?Menu
	{
		try
		{
			$result = self::$querier->select_single_row(DB_TABLE_MENUS, self::$columns, 'WHERE id=:id', ['id' => $id]);
			return self::initialize($result);
		}
        catch (RowNotFoundException $ex)
		{
			return null;
		}
	}

	/**
	 * save a Menu in the database
	 * @param Menu $menu The Menu to save
	 * @return bool true if the save have been correctly done
	 */
	public static function save(Menu $menu): bool
	{
		$block_position = $menu->get_block_position();

		if (($block = $menu->get_block()) != Menu::MENU_NOT_ENABLED && ($block_position = $menu->get_block_position()) == -1)
		{
			$block_position = self::get_next_position($block);
		}

		$id_menu = $menu->get_id();
		$columns = [
			'title' => $menu->get_title(),
			'object' => TextHelper::serialize($menu),
			'class' => get_class($menu),
			'enabled' => (int) $menu->is_enabled(),
			'block' => $block,
			'position' => $menu->get_block_position()
		];

		if ($id_menu > 0)
		{
			self::$querier->update(DB_TABLE_MENUS, $columns, 'WHERE id=:id', ['id' => $id_menu]);
		}
		else
		{
			$result = self::$querier->insert(DB_TABLE_MENUS, $columns);
			$menu->id($result->get_last_inserted_id());
		}

		return true;
	}

	/**
	 * Delete a Menu from the database
	 * @param mixed $menu The (Menu) Menu or its (int) id to delete from the database
	 */
	public static function delete(Menu $menu): void
	{
		if (!is_object($menu))
		{
			$menu = self::load($menu);
		}
		self::disable($menu);
		self::$querier->delete(DB_TABLE_MENUS, 'WHERE id=:id', ['id' => $menu->get_id()]);
	}

	/**
	 * Enable a menu
	 * @param Menu $menu the menu to enable
	 */
	public static function enable(Menu $menu): void
	{
		$block = $menu->get_block();
		if ($menu instanceof ModuleMiniMenu && $block == Menu::BLOCK_POSITION__NOT_ENABLED)
		{
			$block = $menu->get_default_block();
			if ($block == Menu::BLOCK_POSITION__NOT_ENABLED)
			{
				$block = Menu::BLOCK_POSITION__LEFT;
			}
		}

		// Commputes the new Menu position and save it
		self::move($menu, $block);
	}

	/**
	 * Disable a menu
	 * @param Menu $menu the menu to disable
	 */
	public static function disable(Menu $menu): void
	{
		// Commputes menus positions of the previous block and save the current menu
		self::move($menu, Menu::BLOCK_POSITION__NOT_ENABLED);
	}

	/**
	 * Move a menu into a block and save it. Enable or disable it according to the destination block
	 * @param Menu $menu the menu to move
	 * @param int $block the destination block
	 * @param int $position the destination block position
	 * @param bool $save if true, save also the menu
	 */
	public static function move(Menu $menu, int $block, int $position = 0, bool $save = true): void
	{
		if ($menu->get_id() > 0 && $menu->is_enabled())
		{   // Updates the previous block position counter
			// Only for already existing menu that are enabled, not for new ones
			$parameters = ['block' => $menu->get_block(), 'position' => $menu->get_block_position()];
			self::$querier->inject('
                UPDATE ' . DB_TABLE_MENUS . ' SET position=position - 1
				WHERE block=:block AND position > :position', $parameters
            );
		}

		// Disables the menu if the destination block is the NOT_ENABLED block position
		$menu->enabled($block == Menu::BLOCK_POSITION__NOT_ENABLED ? Menu::MENU_NOT_ENABLED : Menu::MENU_ENABLED);

		// If not enabled, we do not move it so we can restore its position by reactivating it
		if ($menu->is_enabled())
		{   // Moves the menu into the destination block
			$menu->set_block($block);

			// Computes the new block position for the menu
			if (empty($position))
			{
				$position_query = self::get_next_position($menu->get_block());
				$menu->set_block_position($position_query);
			}
		}

		if ($save)
		{
			self::save($menu);
		}
	}

	/**
	 * Set the menu position in a block
	 * @param Menu $menu The menu
	 * @param int $block_position the new position.
	 */
	public static function set_position(Menu $menu, int $block_position): void
	{
		if ($block_position != $menu->get_block_position())
		{
			// Updating the current menu
			$menu->set_block_position($block_position);
			self::save($menu);
		}
	}

	/**
	 * Change the menu position in a block
	 * @param Menu $menu The menu to move
	 * @param int $direction the direction to move it. positives integers move down, negatives, up.
	*/
	public static function change_position(Menu $menu, int $direction = self::MOVE_UP): void
	{
		$block_position = $menu->get_block_position();
		$new_block_position = $block_position;
		$update_query = '';

		if ($direction > 0)
		{   // Moving the menu down
			$parameters = ['block' => $menu->get_block()];
			$max_position = PersistenceContext::get_querier()->get_column_value(DB_TABLE_MENUS, 'MAX(position)', 'WHERE block=:block AND enabled=1', $parameters);

			// Getting the max diff
			if (($new_block_position = ($menu->get_block_position() + $direction)) > $max_position)
            {
				$new_block_position = $max_position;
            }

			$update_query = "
				UPDATE " . DB_TABLE_MENUS . " SET position=position - 1
				WHERE
					block='" . $menu->get_block() . "' AND
					position BETWEEN '" . ($block_position + 1) . "' AND '" . $new_block_position . "'
			";
		}
		elseif ($direction < 0)
		{   // Moving the menu up

			// Getting the max diff
			if (($new_block_position = ($menu->get_block_position() + $direction)) < 0)
            {
				$new_block_position = 0;
            }

			// Updating other menus
			$update_query = "
				UPDATE " . DB_TABLE_MENUS . " SET position=position + 1
				WHERE
					block='" . $menu->get_block() . "' AND
					position BETWEEN '" . $new_block_position . "' AND '" . ($block_position - 1) . "'
			";
		}

		if ($block_position != $new_block_position)
		{   // Updating other menus
			PersistenceContext::get_querier()->inject($update_query);

			// Updating the current menu
			$menu->set_block_position($new_block_position);
			self::save($menu);
		}
	}

	/**
	 * Enables or disables all menus
	 * @param bool $enable if true enables all menus otherwise, disables them
	 */
	public static function enable_all(bool $enable = true): void
	{
		$menus = self::get_menu_list();
		foreach($menus as $menu)
		{
			if ($enable === true)
			{
				self::enable($menu);
			}
			else
			{
				self::disable($menu);
			}
		}
	}

	## Cache ##

	/**
	 * Generate the cache
	 */
	public static function generate_cache(): void
	{
		MenusCache::invalidate();
	}

	## Mini Modules ##
	/**
	* Add the module named $module mini modules
	* @param string $module_id the module name
	* @param bool $generate_cache true if the module has been installed, else, false
	*/
	public static function add_mini_module(string $module_id, bool $generate_cache = true): void
	{
		self::update_mini_modules_list($generate_cache);
	}

	/**
	 * delete the mini module $module
	 * @param string $module the mini module name
	 */
	public static function delete_mini_module(string $module): void
	{
		$menus_class = [];

		if (MenusProvidersService::module_containing_extension_point($module))
		{
			foreach (MenusProvidersService::get_menus($module) as $menu)
			{
				if ($menu instanceof ModuleMiniMenu)
				{
					$menus_class[] = get_class($menu);
				}
			}
		}

		if (!empty($menus_class))
		{
			$results = self::$querier->select_rows(DB_TABLE_MENUS, self::$columns, 'WHERE class IN :class', ['class' => $menus_class]);
			foreach ($results as $row)
			{
				self::delete(self::initialize($row));
			}
			$results->dispose();
		}
	}

	/**
	 * Update the mini modules list by adding new ones and delete old ones
	 * @param bool $update_cache if true it will also regenerate the cache
	 */
	public static function update_mini_modules_list(bool $update_cache = true): void
	{
		$installed_menus = $installed_menus_classes = [];
		$results = self::$querier->select_rows(DB_TABLE_MENUS, ['*'], 'WHERE class NOT IN :class_list', ['class_list' => [ContentMenu::CONTENT_MENU__CLASS, FeedMenu::FEED_MENU__CLASS, LinksMenu::LINKS_MENU__CLASS]]);
		foreach ($results as $row)
		{
			$installed_menus[str_replace(' ', '_', $row['title'])] = $row;
			$installed_menus_classes[$row['class']] = $row;
		}
		$results->dispose();

		$new_menus = [];
		foreach (MenusProvidersService::get_extension_point() as $module_id => $extension_point)
		{
			if ($extension_point !== null)
			{
				$menus = $extension_point->get_menus();
				if (count($menus) > 1)
				{
					foreach ($menus as $menu)
					{
						$rewrited_title = $module_id . '/' . str_replace(' ', '_', $menu->get_title());
						if (!array_key_exists($rewrited_title, $installed_menus))
						{
							$new_menus[] = [
								'module_id' => $module_id,
								'title'     => $module_id . '/' . $menu->get_title(),
								'menu'      => $menu
							];
						}
						unset($installed_menus[$rewrited_title]);
					}
				}
				else
				{
					$menu = $menus[0];
					$menu_class = get_class($menu);
					$title = $module_id . '/' . $menu_class;
					if (!array_key_exists($menu_class, $installed_menus_classes))
					{
						$new_menus[] = [
							'module_id' => $module_id,
							'title'     => $title,
							'menu'      => $menu
						];
					}
					unset($installed_menus[$title]);
				}
			}
		}

		// Delete old menus that should not be there anymore
		foreach ($installed_menus as $menu)
		{
			self::delete(self::initialize($menu));
		}

		// Add new menus
		foreach ($new_menus as $menu)
		{
			$mini_module = $menu['menu'];
			$mini_module->set_title($menu['title']);
			$mini_module->set_block($mini_module->get_default_block());
			$mini_module->enabled($mini_module->default_is_enabled());
			self::save($mini_module);
		}

		if ($update_cache)
		{
			self::generate_cache();
		}
	}


	/**
	 * Delete all the feeds menus with the this module id
	 * @param string $module_id the module id
	 */
	public static function delete_module_feeds_menus(string $module_id): void
	{
		$feeds_menus = self::get_menu_list(FeedMenu::FEED_MENU__CLASS);
		foreach($feeds_menus as $feed_menu)
		{
			if ($feed_menu instanceof FeedMenu && $module_id == $feed_menu->get_module_id())
			{
				self::delete($feed_menu);
			}
		}
	}

	/**
	 * Return a menu with links to modules
	 * @param string $menu_type the menu type
	 * @return LinksMenu the menu with links to modules
	 */
	public static function website_modules(string $menu_type = LinksMenu::AUTOMATIC_MENU): LinksMenu
	{
		$modules_menu = new LinksMenu('PHPBoost', '/', '', '', $menu_type);

        $admin_menu = new LinksMenu(LangLoader::get_message('admin.administration', 'admin-lang'), '', '');
        $admin_menu->add(new LinksMenuLink(LangLoader::get_message('menu.menus.management', 'menu-lang'), '/admin/content/menus/menus.php"', 0, '', 'fa fa-fw fa-cubes'));
        $admin_menu->add(new LinksMenuLink(LangLoader::get_message('addon.modules', 'addon-lang'), AdminModulesUrlBuilder::add_module(), 0, '', 'fa fa-fw fa-cubes'));
        $admin_menu->add(new LinksMenuLink(LangLoader::get_message('addon.themes', 'addon-lang'), AdminThemeUrlBuilder::add_theme(), 0, '', 'far fa-fw fa-images'));
        $admin_menu->add(new LinksMenuLink(LangLoader::get_message('user.members.config', 'user-lang'), AdminMembersUrlBuilder::management(), 0, '', 'fa fa-fw fa-users-gear'));
        $modules_menu->add($admin_menu);

        $modules = ModulesManager::get_activated_modules_map_sorted_by_localized_name();
        $module_order = [];
        $order = 1;
        foreach ($modules as $module)
        {
            $module_order[$module->get_id()] = $order;
            $order++;
        }

        $grouped_modules = [];
        foreach ($modules as $module)
        {
            $genre = $module->get_configuration()->get_genre();
            $start_page = $module->get_configuration()->get_home_page();
            if (isset($genre) && !empty($start_page))
            {
                $grouped_modules[$genre][] = $module;
            }
        }

        ksort($grouped_modules);

        $sub_menu = [];
        $sub_index = 1;
        foreach ($grouped_modules as $genre => $modules)
        {
            $sub_menu[$sub_index] = new LinksMenu($genre, '', '');
            foreach ($modules as $module)
            {
                $configuration = $module->get_configuration();
                $start_page = $configuration->get_home_page();
                if (!empty($start_page))
                {
                    $img = '';
                    $img_url = PATH_TO_ROOT . '/modules/' . $module->get_id() . '/' . $module->get_id();

                    foreach (['_mini.png', '_mini.gif', '_mini.jpg', '_mini.webp'] as $extension)
                    {
                        $file = new File($img_url . $extension);
                        if ($file->exists())
                        {
                            $img = '/modules/' . $module->get_id() . '/' . $file->get_name();
                            break;
                        }
                    }

                    if (!empty($img))
                    {
                        $sub_menu[$sub_index]->add(new LinksMenuLink($configuration->get_name(), '/' . $module->get_id() . '/', 0, $img, ''));
                    }
                    elseif (!empty($configuration->get_fa_icon()))
                    {
                        $sub_menu[$sub_index]->add(new LinksMenuLink($configuration->get_name(), '/' . $module->get_id() . '/', 0, '', $configuration->get_fa_icon()));
                    }
                    elseif (!empty($configuration->get_hexa_icon()))
                    {
                        $sub_menu[$sub_index]->add(new LinksMenuLink($configuration->get_name(), '/' . $module->get_id() . '/', 0, '', $configuration->get_hexa_icon()));
                    }
                    else
                    {
                        $sub_menu[$sub_index]->add(new LinksMenuLink($configuration->get_name(), '/' . $module->get_id() . '/', 0, '', ''));
                    }
                }
            }
            $modules_menu->add($sub_menu[$sub_index]);
            $sub_index++;
        }

		return $modules_menu;
	}


	/**
	 * Assigns the positions conditions for different printing modes
	 * @param Template $template the template to use
	 * @param int $position the menu position
	 */
	public static function assign_positions_conditions(Template $template, int $position): void
	{
		$vertical_position = in_array($position, [Menu::BLOCK_POSITION__LEFT, Menu::BLOCK_POSITION__RIGHT]);
		$header_position = in_array($position, [Menu::BLOCK_POSITION__TOP_HEADER, Menu::BLOCK_POSITION__HEADER, Menu::BLOCK_POSITION__SUB_HEADER]);
		$template->put_all([
			'C_FULL_HEADER'    => $header_position,
			'C_TOP_HEADER'     => $position == Menu::BLOCK_POSITION__TOP_HEADER,
			'C_HEADER'         => $position == Menu::BLOCK_POSITION__HEADER,
			'C_SUBHEADER'      => $position == Menu::BLOCK_POSITION__SUB_HEADER,
			'C_TOP_CENTRAL'    => $position == Menu::BLOCK_POSITION__TOP_CENTRAL,
			'C_BOTTOM_CENTRAL' => $position == Menu::BLOCK_POSITION__BOTTOM_CENTRAL,
			'C_TOP_FOOTER'     => $position == Menu::BLOCK_POSITION__TOP_FOOTER,
			'C_FOOTER'         => $position == Menu::BLOCK_POSITION__FOOTER,
			'C_LEFT'           => $position == Menu::BLOCK_POSITION__LEFT,
			'C_RIGHT'          => $position == Menu::BLOCK_POSITION__RIGHT,
			'C_VERTICAL'       => $vertical_position,
			'C_HORIZONTAL'     => !$vertical_position
		]);
	}
	## Tools ##

	/**
	 * Convert the string location the int location
	 * @param string $str_location the location
	 * @return int the corresponding location
	 */
	public static function str_to_location(string $str_location): int
	{
		switch ($str_location)
		{
			case 'topheader':
				return Menu::BLOCK_POSITION__TOP_HEADER;
			case 'header':
				return Menu::BLOCK_POSITION__HEADER;
			case 'subheader':
				return Menu::BLOCK_POSITION__SUB_HEADER;
			case 'topcentral':
				return Menu::BLOCK_POSITION__TOP_CENTRAL;
			case 'left':
				return Menu::BLOCK_POSITION__LEFT;
			case 'right':
				return Menu::BLOCK_POSITION__RIGHT;
			case 'bottomcentral':
				return Menu::BLOCK_POSITION__BOTTOM_CENTRAL;
			case 'topfooter':
				return Menu::BLOCK_POSITION__TOP_FOOTER;
			case 'footer':
				return Menu::BLOCK_POSITION__FOOTER;
			default:
				return Menu::BLOCK_POSITION__NOT_ENABLED;
		}
	}

	/**
	 *
	 * @param string $class
	 * @param int $block
	 * @param int|bool $enabled
	 * @return SQLFragment
	 */
	private static function build_menu_list_query_conditions(string $class, int $block, int|bool $enabled): mixed
	{
		$conditions = [];
		$parameters = [];
		if ($class != Menu::MENU__CLASS)
		{
			$conditions[] = 'class=:class';
			$parameters['class'] = TextHelper::strtolower($class);
		}
		if ($block != Menu::BLOCK_POSITION__ALL)
		{
			$conditions[] = 'block=:block';
			$parameters['block'] = $block;
		}
		if ($enabled !== Menu::MENU_ENABLE_OR_NOT)
		{
			$conditions[] = 'enabled=:enabled';
			$parameters['enabled'] = $enabled;
		}
		$condition = '';
		if (!empty($conditions))
		{
			$condition .= 'WHERE ' . implode(' AND ', $conditions);
		}
		return new SQLFragment($condition, $parameters);
	}

	private static function get_next_position(int $block): int
	{
		$column = 'MAX(position) + 1 AS newPosition';
		$condition = 'WHERE block=:block AND enabled=1';
		$parameters = ['block' => $block];
		return (int) self::$querier->get_column_value(DB_TABLE_MENUS, $column, $condition, $parameters);
	}

	/**
	 * @access private
	 * @return array initialize the menus map structure
	 */
	private static function initialize_menus_map(): array
	{
		return [
            Menu::BLOCK_POSITION__TOP_HEADER => [],
            Menu::BLOCK_POSITION__HEADER => [],
            Menu::BLOCK_POSITION__SUB_HEADER => [],
            Menu::BLOCK_POSITION__TOP_CENTRAL => [],
            Menu::BLOCK_POSITION__BOTTOM_CENTRAL => [],
            Menu::BLOCK_POSITION__TOP_FOOTER => [],
            Menu::BLOCK_POSITION__FOOTER => [],
            Menu::BLOCK_POSITION__LEFT => [],
            Menu::BLOCK_POSITION__RIGHT => [],
            Menu::BLOCK_POSITION__NOT_ENABLED => []
		];
	}

	/**
	 * @access private
	 * Build a Menu object from a database result
	 * @param array $db_result the map from the database with the Menu id and serialized object
	 * @return Menu the menu object from the serialized one
	 */
	public static function initialize(array $db_result): Menu
	{
		if (empty($db_result['class']) || !ClassLoader::is_class_registered_and_valid($db_result['class']))
		{
			$menu = new ContentMenu('Unable to load the menu');
			$menu->set_content('Unable to load the menu with the following class : ' . $db_result['class']);
		}
		else
		{
			$fixed_object = preg_replace_callback( '!s:(\d+):"(.*?)";!u', function($match) {
				return ($match[1] == TextHelper::strlen($match[2])) ? $match[0] : 's:' . TextHelper::strlen($match[2]) . ':"' . $match[2] . '";';
			}, $db_result['object']);

			$menu = TextHelper::unserialize($fixed_object);
		}

		// Synchronize the object and the database
		$menu->id($db_result['id']);
		$menu->enabled($db_result['enabled']);
		$menu->set_block($db_result['block']);
		$menu->set_block_position($db_result['position']);

		if (($menu instanceof LinksMenu) || ($menu instanceof LinksMenuLink))
		{
			$menu->update_uid();
		}

		return $menu;
	}
}
?>
