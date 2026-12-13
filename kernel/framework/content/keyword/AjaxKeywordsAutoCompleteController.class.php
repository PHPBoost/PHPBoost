<?php
/**
 * @package     Content
 * @subpackage  Keyword
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Kevin MASSY <reidlos@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 11 09
 * @since       PHPBoost 4.0 - 2013 08 28
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class AjaxKeywordsAutoCompleteController extends AbstractController
{
	public function execute(HTTPRequestCustom $request): JSONResponse
	{
		$suggestions = [];
        $like_value = $request->get_value('value', '');

		try
        {
			$result = PersistenceContext::get_querier()->select("
                SELECT name, rewrited_name
                FROM " . DB_TABLE_KEYWORDS . "
                WHERE name LIKE :value '%'
                ", [
                    'value' => $like_value
                ]
            );

			while($row = $result->fetch())
			{
				$suggestions[] = $row['name'];
			}
			$result->dispose();
		}
        catch (Exception $e) {}

		return new JSONResponse(['suggestions' => $suggestions]);
	}
}
?>
