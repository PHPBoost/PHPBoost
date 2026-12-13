<?php
/**
 * @package     PHPBoost
 * @subpackage  Environment
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Benoit SAUTEL <ben.popeye@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 13
 * @since       PHPBoost 3.0 - 2009 10 01
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Arnaud GENET <elenwii@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
 */

class AdminDisplayGraphicalEnvironment extends AbstractDisplayGraphicalEnvironment
{
	private static array $lang;

	public function __construct()
	{
		parent::__construct();

		$this->load_lang();
	}

	private function load_lang(): void
	{
		self::$lang = LangLoader::get_all_langs();
	}

	public function display(string $content): void
	{
		$view = new FileTemplate('admin/body.tpl');
		$view->add_lang(self::$lang);
        $config = GraphicalEnvironmentConfig::load();

		$header_logo_path = '';
		$theme = ThemesManager::get_theme(AppContext::get_current_user()->get_theme());

		if ($theme) {
			$customize_interface = $theme->get_customize_interface();
			$header_logo_path = $customize_interface->get_header_logo_path();
		}

		$view->put_all([
			'C_HEADER_LOGO' 	=> !empty($header_logo_path),
			'SITE_NAME' 		=> GeneralConfig::load()->get_site_name(),
			'SITE_SLOGAN'		=> GeneralConfig::load()->get_site_slogan(),
			'PHPBOOST_VERSION' 	=> GeneralConfig::load()->get_phpboost_major_version(),
			'CONTENT' 			=> $content,
			'U_HEADER_LOGO' 	=> Url::to_rel($header_logo_path),
		]);

		if ($config->is_page_bench_enabled())
        {
			$view->put_all([
				'C_DISPLAY_BENCH' => true,
				'BENCH'			  => AppContext::get_bench()->to_string(), //Fin du benchmark
				'REQ' 			  => PersistenceContext::get_querier()->get_executed_requests_count(),
				'MEMORY_USED' 	  => AppContext::get_bench()->get_memory_php_used(),
			]);
		}

		if ($config->get_display_copyright())
		{
            $now = new Date();
            $year = date('Y', $now->get_timestamp());
            $install = GeneralConfig::load()->get_site_install_date();
            $install_year = date('Y', $install->get_timestamp());
			$view->put_all([
				'C_DISPLAY_COPYRIGHT' => true,
                'COPYRIGHT'           => $year == $install_year ? $install_year : $year . '-' . $install_year,
                'COPYRIGHT_NAME'      => $config->get_copyright_name() ? $config->get_copyright_name() : GeneralConfig::load()->get_site_name(),
                'C_COPYRIGHT_LINK'    => $config->get_copyright_name() && $config->get_copyright_url(),
                'U_COPYRIGHT'         => $config->get_copyright_url()
			]);
		}

		if ($config->get_display_theme_author() && $theme) {
			$theme_configuration = $theme->get_configuration();
			$view->put_all([
				'C_DISPLAY_AUTHOR_THEME' => true,
				'L_THEME_NAME' 			 => $theme_configuration->get_name(),
				'L_THEME_AUTHOR' 		 => $theme_configuration->get_author_name(),
				'U_THEME_AUTHOR_LINK' 	 => $theme_configuration->get_author_link(),
			]);
		}

		$view->put('SUBHEADER_MENU', self::get_subheader_tpl());

		$this->display_page($view);
	}

	private function display_page(View $body_template): void
	{
		$view = new FileTemplate('admin/frame.tpl');
		$view->add_lang(self::$lang);

		$customization_config = CustomizationConfig::load();

		$js_top_tpl = new FileTemplate('js_top_vars.tpl');
		$js_top_tpl->add_lang(self::$lang);
		$js_top_tpl->put_all([
			'C_COOKIEBAR_ENABLED' => false,
			'JS_TOP' 			  => $this->get_top_js_files_html_code()
		]);

		$js_bottom_tpl = new FileTemplate('js_bottom_vars.tpl');
		$js_bottom_tpl->add_lang(self::$lang);
		$js_bottom_tpl->put('JS_BOTTOM',$this->get_bottom_js_files_html_code());

		$view->put_all([
			'C_FAVICON'    => $customization_config->favicon_exists(),
			'FAVICON' 	   => Url::to_rel($customization_config->get_favicon_path()),
			'FAVICON_TYPE' => $customization_config->favicon_type(),
			'TITLE' 	   => $this->get_seo_meta_data()->get_full_title(),
			'MODULES_CSS'  => $this->get_modules_css_files_html_code(),
			'JS_TOP' 	   => $js_top_tpl,
			'JS_BOTTOM'    => $js_bottom_tpl,
			'BODY' 		   => $body_template->render(),
		]);

		$view->display();
	}

	private static function get_subheader_tpl(): mixed
	{
		$subheader_tpl = new FileTemplate('admin/subheader_menu.tpl');
		$subheader_tpl->add_lang(self::$lang);

		$modules = ModulesManager::get_activated_modules_map_sorted_by_localized_name();

		$modules_number = 0;
		foreach ($modules as $module)
        {
			if ($module->get_configuration()->get_admin_menu() == 'modules')
            {
				$modules_number++;
			}
		}

		$array_pos = [0, 4, 4, 3, 3, 1];
		$menus_numbers = [
			'admin'   => 1,
			'addons'  => 2,
			'tools'   => 3,
			'users'   => 4,
			'content' => 5,
			'modules' => 6
		];

		foreach ($modules as $module)
        {
			$module_id = $module->get_id();
			$configuration = $module->get_configuration();
			$menu_pos_name = $configuration->get_admin_menu();
			$menu_pos = 0;

			if (!empty($menu_pos_name) && !empty($menus_numbers[$menu_pos_name]))
            {
				$menu_pos = $menus_numbers[$menu_pos_name];
			}

			if ($menu_pos > 0)
            {
				$array_pos[$menu_pos - 1]++;
				$idmenu = $array_pos[$menu_pos - 1];
				$subheader_tpl->put('C_ADMIN_LINKS_' . $menu_pos, true);

				$subheader_tpl->assign_block_vars('admin_links_' . $menu_pos, [
					'MODULE_MENU' => ModuleTreeLinksService::display_admin_actions_menu($module)
				]);
			}
		}

		return $subheader_tpl;
	}
}