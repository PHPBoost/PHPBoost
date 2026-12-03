<?php
/**
 * Implements the query var replacement method
 * @package     IO
 * @subpackage  DB
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Loic ROUCHON <horn@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 03
 * @since       PHPBoost 3.0 - 2009 11 01
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class SQLQueryVars extends StringVars
{
    private MySQLQuerier $querier;

    /**
     * Constructs a new SQLQueryVars.
     * @param MySQLQuerier $querier The SQL querier
     */
    public function __construct(MySQLQuerier $querier)
    {
        $this->querier = $querier;
        $strict = true;
        parent::__construct($strict);
    }

    /**
     * Sets the value for a variable, escaping it if necessary.
     * @param mixed $parameter The value to set
     * @return string The value to use for replacement
     */
    protected function set_var(mixed $parameter): string
    {
        if ($parameter === null)
        {
            return 'NULL';
        }
        elseif (is_bool($parameter))
        {
            return $parameter ? '1' : '0';
        }
        elseif (is_array($parameter))
        {
            $nb_value = count($parameter);
            for ($i = 0; $i < $nb_value; $i++)
            {
                $parameter[$i] = '\'' . $this->querier->escape($parameter[$i]) . '\'';
            }
            return '(' . implode(', ', $parameter) . ')';
        }
        elseif (is_string($parameter))
        {
            return '\'' . $this->querier->escape($parameter) . '\'';
        }
        else
        {
            return (string)$parameter;
        }
    }
}
?>
