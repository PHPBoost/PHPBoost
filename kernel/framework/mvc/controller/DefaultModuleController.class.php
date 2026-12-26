<?php
/**
 * This class defines the minimalist controler pattern to initialize common variables
 * @package     MVC
 * @subpackage  Controller
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 26
 * @since       PHPBoost 6.0 - 2021 11 29
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

abstract class DefaultModuleController extends ModuleController
{
	protected ?HTTPRequestCustom $request;
	protected mixed $config = null;
	protected ?array $lang = null;
	protected ?Template $view = null;
	protected mixed $item = null;
	protected bool $is_new_item = false;
	protected bool $is_duplication = false;
	protected ?HTMLForm $form = null;
	protected ?FormButtonDefaultSubmit $submit_button = null;

	public function __construct(string $module_id = '')
	{
		parent::__construct($module_id);

		if (!ModulesManager::is_module_installed(self::$module_id))
        {
			DispatchManager::redirect(PHPBoostErrors::module_not_installed());
        }

		$this->init_parameters();
		$this->init_view();
	}

	protected function init_parameters(): void
	{
		$this->request        = AppContext::get_request();
		$this->config         = self::get_module_configuration()->get_configuration_parameters();
        $this->is_duplication = TextHelper::strstr($this->request->get_current_url(), '/duplicate/');
		$this->init_lang();
	}

	protected function init_view(): void
	{
		$this->view = $this->get_template_to_use();

		$this->view->add_lang($this->lang);

		$this->view->put_all([
			'MODULE_ID'   => self::get_module()->get_id(),
			'MODULE_NAME' => self::get_module_configuration()->get_name()
		]);
	}

	protected function init_lang(): void
	{
		$this->lang = LangLoader::get_all_langs(self::$module_id);
	}

	protected function get_template_to_use(): Template
	{
		return new StringTemplate($this->get_template_string_content());
	}

	protected function get_template_string_content(): string
	{
		return '# INCLUDE MESSAGE_HELPER # # INCLUDE CONTENT #';
	}
}
?>
