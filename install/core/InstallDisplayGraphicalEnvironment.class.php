<?php
/**
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Loic ROUCHON <horn@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 06
 * @since       PHPBoost 3.0 - 2010 06 13
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class InstallDisplayGraphicalEnvironment extends AbstractDisplayGraphicalEnvironment
{
	public function __construct()
	{
		parent::__construct();
	}

	public function display(string $content): void
	{
		echo $content;
	}
}
?>
