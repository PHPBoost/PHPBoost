<?php
/**
 * @package     Ajax
 * @subpackage  Controllers
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Kevin MASSY <reidlos@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 10 21
 * @since       PHPBoost 4.1 - 2012 11 15
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
*/

class AjaxUserAutoCompleteController extends AbstractController
{
	public function execute(HTTPRequestCustom $request): JSONResponse
	{
		$suggestions = [];
        $like_value = str_replace('*', '%', $request->get_value('value', '')) . "%";

		try
        {
			$result = PersistenceContext::get_querier()->select("
                SELECT display_name, level, user_groups
                FROM " . DB_TABLE_MEMBER . "
                WHERE display_name LIKE :value
                ", [
                    'value' => $like_value
                ]
            );

			while($row = $result->fetch())
			{
				$user_group_color = User::get_group_color($row['user_groups'], $row['level']);

				$profile_link = new LinkHTMLElement('', $row['display_name'], ['onclick' => 'return false;', 'style' => (!empty($user_group_color) ? 'color:' . $user_group_color : '')], UserService::get_level_class($row['level']));

				$suggestions[] = $profile_link->display();
			}
			$result->dispose();
		}
        catch (Exception $e) {}

		return new JSONResponse(['suggestions' => $suggestions]);
	}
}
?>
