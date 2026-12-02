<?php
/**
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 05 19
 * @since       PHPBoost 4.0 - 2014 05 09
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class QaptchaItem
{
	private string $label;
	private array $answers;

	public function set_label(string $value): void
	{
		$this->label = $value;
	}

	public function get_label(): string
	{
		return $this->label;
	}

	public function set_answers(array $array): void
	{
		$this->answers = $array;
	}

	public function get_answers(): array
	{
		return $this->answers;
	}

	public function get_formated_answers(): array
	{
		$answers = [];

		foreach ($this->answers as $answer)
		{
			if (!empty($answer))
				$answers[] = trim(TextHelper::strtolower($answer));
		}

		return $answers;
	}

	public function get_properties(): array
	{
		return [
			'label' => $this->label,
			'answers' => implode(';', $this->answers)
		];
	}

	public function set_properties(array $properties): void
	{
		$this->label = $properties['label'];
		$this->answers = explode(';', $properties['answers']);
	}
}
?>
